<?php

namespace App\Modules\ServiceRequests;

use App\Modules\Companies\CompanyAccess;
use App\Modules\Companies\CompanyData;
use App\Modules\GuestPublications\GuestOwner;
use App\Modules\Notifications\Notify;
use App\Modules\Users\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

final class RequestOffers
{
    public const STATES = ['draft' => 'Szkic', 'sent' => 'Złożona', 'viewed' => 'Wyświetlona', 'waiting' => 'Oczekuje na odpowiedź',
        'negotiating' => 'Negocjacje', 'revised' => 'Zaktualizowana', 'withdrawn' => 'Wycofana', 'rejected' => 'Niewybrana',
        'chosen' => 'Wybrana', 'expired' => 'Wygasła'];

    public const OPEN = ['sent', 'viewed', 'waiting', 'negotiating', 'revised'];

    public function __construct(private RequestEstimate $estimate, private LeadAccess $leads, private Notify $notify) {}

    public static function forCompany(stdClass $job, stdClass $site): Builder
    {
        return DB::table('request_offers')->where(['request_id' => $job->id, 'company_id' => $site->id, 'authority_id' => $site->owner_id]);
    }

    public static function publicForCompany(stdClass $job, stdClass $site): bool
    {
        return self::visibleTerms($job, $site) || self::forCompany($job, $site)->where('version', '>', 0)->exists();
    }

    public static function visibleTerms(stdClass $job, stdClass $site): bool
    {
        return in_array($job->state, RequestData::PUBLIC_STATES, true) && ($job->state !== 'active' || RequestData::accepts($job))
            && ($job->public_listing || DB::table('request_matches')->where(['request_id' => $job->id, 'company_id' => $site->id,
                'authority_id' => $site->owner_id])->whereNotNull('invited_at')->exists());

    }

    public static function eligible(stdClass $job, stdClass $site): bool
    {
        $rules = RequestData::decode($job->public_data);

        $customer = RequestData::customerUserId($job);

        return RequestData::accepts($job) && CompanyData::publicQuery()->where('c.id', $site->id)->exists()
            && ($customer === null || ! CompanyAccess::conflict($site->id, $customer)) && self::visibleTerms($job, $site)
            && (empty($rules['verified_only']) || $site->verified_until > now()->toDateTimeString());
    }

    public static function customerQuery(stdClass $job): Builder
    {
        return DB::table('request_offers as o')->join('request_offer_versions as v', static function ($join): void {
            $join->on('v.offer_id', '=', 'o.id')->on('v.version', '=', 'o.version');
        })->join('company_sites as c', 'c.id', '=', 'o.company_id')->leftJoin('request_offer_notes as n', 'n.offer_id', '=', 'o.id')
            ->where('o.request_id', $job->id)
            ->select(['o.*', 'v.snapshot', 'c.name as company_name', 'c.public_id as company_public_id', 'c.slug as company_slug',
                'c.rating_count', 'c.rating_rank', 'c.verified_until', 'n.shortlisted', 'n.note', 'c.public_data as company_data'])
            ->addSelect(['logo' => DB::table('company_assets as a')->select('a.public_id')->whereColumn('a.company_id', 'c.id')
                ->where('c.state', 'published')->where('a.kind', 'logo')->whereNotNull('a.published_at')->limit(1),
                'thread' => DB::table('message_threads as t')->select('t.public_id')
                    ->whereColumn('t.request_offer_id', 'o.id')->whereNull('t.retiring_at')->limit(1)]);
    }

    public static function customerOffer(stdClass $job, string $offer): stdClass
    {
        $row = self::customerQuery($job)->where('o.public_id', $offer)->first();
        abort_unless($row !== null, 404);

        return $row;
    }

    public function save(Request $request, stdClass $job, stdClass $site, bool $send): void
    {
        $actor = $request->user();
        abort_unless(self::eligible($job, $site), 409, 'Firma nie może teraz odpowiedzieć na to zlecenie.');
        $formVersion = (int) $request->validate(['version' => 'required|integer|min:0'])['version'];
        $key = self::forCompany($job, $site);
        $offer = (clone $key)->lockForUpdate()->first();
        $data = $this->estimate->parse($request, $site, $send);
        abort_if($offer && in_array($offer->state, ['chosen', 'withdrawn', 'rejected'], true), 409);
        if ($offer && (int) $offer->draft_version !== $formVersion && RequestData::decode($offer->draft_data) == $data
            && (! $send || $offer->version > 0)) {
            return;
        }
        abort_unless((int) ($offer->draft_version ?? 0) === $formVersion, 409, 'Formularz został zmieniony. Wczytaj aktualną wersję.');
        $draft = RequestData::json($data);
        $now = now();
        if ($offer === null) {
            DB::table('request_offers')->insert(['public_id' => (string) Str::ulid(), 'request_id' => $job->id,
                'company_id' => $site->id, 'authority_id' => $site->owner_id, 'actor_id' => $actor->id, 'draft_version' => 1,
                'draft_data' => $draft, 'created_at' => $now, 'updated_at' => $now]);
            $offer = (clone $key)->first();
        } else {
            $key->update(['draft_version' => $formVersion + 1, 'draft_data' => $draft, 'actor_id' => $actor->id, 'updated_at' => $now]);
        }
        if (! $send) {
            return;
        }
        $first = $offer->version === 0;
        if ($first) {
            abort_if($job->offer_count >= (int) RequestData::options()['max_offers'], 409, 'Zlecenie ma już maksymalną liczbę ofert.');
            $this->leads->consume($job, $site, $actor, 'answer');
        }
        $version = $offer->version + 1;
        $expires = CarbonImmutable::parse($data['valid_until'], config('portal.display_timezone'))->addDay()->startOfDay()->utc();
        $state = $first ? 'sent' : 'revised';
        DB::table('request_offer_versions')->insert(['offer_id' => $offer->id, 'version' => $version, 'request_version' => $job->published_version,
            'snapshot' => $draft, 'actor_id' => $actor->id, 'created_at' => $now]);
        $key->update(['state' => $state, 'version' => $version, 'amount_grosze' => $data['amount_grosze'], 'start_on' => $data['start_on'] ?? null,
            'valid_until' => $expires, 'first_sent_at' => $offer->first_sent_at ?? $now]);
        if ($first) {
            RequestData::update($job->id, ['offer_count' => DB::raw('offer_count + 1'), 'first_offer_at' => $job->first_offer_at ?? $now]);
        }
        RequestData::event($job, $actor, 'offer.'.$state, details: ['offer' => $offer->public_id, 'version' => $version]);
        RequestData::notice($this->notify, $job, "offer:{$offer->id}:$version",
            $first ? 'Otrzymałeś nową ofertę' : 'Wykonawca zaktualizował ofertę');
    }

    public function mark(stdClass $job, stdClass $offer, User|GuestOwner $actor, string $action): void
    {
        abort_unless(in_array($offer->state, self::OPEN, true), 409);
        $changed = DB::table('request_offers')->where(['id' => $offer->id, 'state' => $offer->state])->update(['state' => $action, 'updated_at' => now()]);
        if ($changed) {
            RequestData::event($job, $actor, 'offer.'.$action, details: ['offer' => $offer->public_id, 'version' => $offer->version]);
        }
    }

    public function shortlist(stdClass $offer, bool $shortlisted, ?string $note): void
    {
        DB::table('request_offer_notes')->updateOrInsert(['offer_id' => $offer->id], ['shortlisted' => $shortlisted, 'note' => $note, 'updated_at' => now()]);
    }
}

<?php

namespace App\Modules\Companies;

use App\Modules\Notifications\NotificationType;
use App\Modules\Notifications\Notify;
use App\Modules\Search\SearchText;
use App\Modules\Users\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

final class CompanyReviews
{
    public const SCORES = ['quality' => 'Jakość', 'communication' => 'Komunikacja', 'timing' => 'Terminowość', 'value' => 'Jakość do ceny'];

    public const BASIS = ['account' => 'Użytkownik portalu', 'portal_contact' => 'Kontakt przez portal', 'offer_received' => 'Oferta złożona w portalu', 'contractor_chosen' => 'Wykonawca wybrany w portalu',
        'service_reported' => 'Wykonawca zgłosił realizację', 'confirmed_service' => 'Realizacja potwierdzona przez klienta'];

    public const STATES = ['pending' => 'W moderacji', 'published' => 'Opublikowana', 'rejected' => 'Odrzucona', 'hidden' => 'Ukryta'];

    /** @param array<string,mixed> $input */
    public function save(stdClass $site, User $actor, array $input): string
    {
        return DB::transaction(function () use ($site, $actor, $input): string {
            DB::table('company_sites')->where('id', $site->id)->lockForUpdate()->first();
            $site = CompanyData::published($site->public_id);
            abort_if(CompanyAccess::conflict($site->id, $actor->id), 403, 'Zespół i właściciel nie oceniają własnej firmy.');
            $existing = DB::table('company_reviews')->where(['company_id' => $site->id, 'user_id' => $actor->id])->first();
            $contacts = DB::table('message_threads')->where(['company_site_id' => $site->id, 'initiator_id' => $actor->id])
                ->where('last_position', '>', 0)->exists();
            $awards = DB::table('request_awards')->where(['company_id' => $site->id, 'customer_id' => $actor->id,
                'authority_id' => $site->owner_id])->whereNull('cancelled_at');
            $basis = match (true) {
                ($existing->basis ?? null) === 'confirmed_service', (clone $awards)->whereNotNull('completed_at')->exists() => 'confirmed_service',
                (clone $awards)->whereNotNull('reported_at')->exists() => 'service_reported',
                $awards->exists() => 'contractor_chosen',
                DB::table('request_offers as o')->join('service_requests as j', 'j.id', '=', 'o.request_id')
                    ->where(['o.company_id' => $site->id, 'j.owner_id' => $actor->id, 'o.authority_id' => $site->owner_id])
                    ->where('o.version', '>', 0)->exists() => 'offer_received',
                $contacts => 'portal_contact',
                default => 'account',
            };
            $print = hash('sha256', SearchText::fold($input['body']));
            $copied = DB::table('company_reviews')->where('fingerprint', $print)->where('created_at', '>=', now()->subDays(90))
                ->when($existing !== null, static fn ($scan) => $scan->where('id', '<>', $existing->id))->exists();
            $burst = DB::table('company_reviews')->where('user_id', $actor->id)->where('created_at', '>=', now()->subDay())->offset(3)->limit(1)->exists();
            $flag = $copied ? 'Powtarzana treść' : ($burst ? 'Seria ocen w krótkim czasie' : null);
            $patch = ['rating' => $input['rating'], 'body' => $input['body'], 'scores' => CompanyData::json(array_filter($input['scores'] ?? [])),
                'basis' => $basis,
                'fingerprint' => $print, 'flag' => $flag, 'state' => 'pending', 'updated_at' => now()];
            if ($existing) {
                $id = $existing->id;
                $publicId = $existing->public_id;
                self::history($id, $actor, 'edit', ['body' => $existing->body, 'rating' => $existing->rating, 'scores' => CompanyData::decode($existing->scores),
                    'state' => $existing->state]);
                DB::table('company_reviews')->where('id', $id)->update($patch);
                DB::table('company_assets')->where('review_id', $id)->update(['published_at' => null]);
            } else {
                $publicId = (string) Str::ulid();
                $id = DB::table('company_reviews')->insertGetId($patch + ['public_id' => $publicId, 'user_id' => $actor->id, 'company_id' => $site->id, 'created_at' => now()]);
                self::history($id, $actor, 'create');
            }
            if ($existing && $existing->state === 'published') {
                self::rebuild($site->id);
            }
            CompanyData::audit($site->id, $actor, 'review_submitted', ['review' => $publicId]);

            return $publicId;
        }, 3);
    }

    public function answer(stdClass $site, User $actor, string $publicId, string $text): void
    {
        $item = DB::table('company_reviews')->where(['company_id' => $site->id, 'public_id' => $publicId, 'state' => 'published'])->first(['id', 'answer_pending']);
        abort_unless($item !== null, 404);
        DB::table('company_reviews')->where('id', $item->id)->update(['answer_pending' => $text, 'updated_at' => now()]);
        self::history($item->id, $actor, 'answer_submitted', ['previous' => $item->answer_pending]);
        CompanyData::audit($site->id, $actor, 'review_answer', ['review' => $publicId]);
    }

    public function moderate(stdClass $site, User $actor, stdClass $review, string $action, string $reason): void
    {
        $patch = match ($action) {
            'publish' => ['state' => 'published', 'published_at' => $review->published_at ?? now()],
            'reject' => ['state' => 'rejected'],
            'hide' => ['state' => 'hidden'],
            'accept_answer' => ['answer' => $review->answer_pending, 'answer_pending' => null],
            'reject_answer' => ['answer_pending' => null],
            default => throw new \InvalidArgumentException('Unsupported review decision'),
        };
        if ($action === 'publish') {
            abort_if(CompanyAccess::conflict($site->id, $review->user_id), 409, 'Wykryto konflikt interesów.');
        }
        DB::table('company_reviews')->where('id', $review->id)->update($patch + ['updated_at' => now()]);
        if (isset($patch['state'])) {
            DB::table('company_assets')->where('review_id', $review->id)->whereNull('removed_at')->update(['published_at' => $action === 'publish' ? now() : null,
                'public_position' => DB::raw('position'), 'public_label' => DB::raw('label')]);
        }
        self::history($review->id, $actor, $action, ['reason' => $reason, 'answer' => $review->answer_pending, 'previous_state' => $review->state]);
        CompanyData::audit($site->id, $actor, 'review_'.$action, ['review' => $review->public_id, 'reason' => $reason]);
        self::rebuild($site->id);
        if (isset($patch['state'])) {
            app(Notify::class)->record($review->user_id, NotificationType::CompanyReview,
                'review:'.$review->id.':'.$action.':'.now()->format('Uu'), $site->public_id, 'Rozpatrzono opinię');
            if ($action === 'publish') {
                app(Notify::class)->record($site->owner_id, NotificationType::CompanyProfile, 'review-published:'.$review->id,
                    $site->public_id, 'Nowa opublikowana opinia');
            }
        }
    }

    public static function rebuild(int $company): void
    {
        $query = DB::table('company_reviews')->where(['company_id' => $company, 'state' => 'published']);
        $distribution = (clone $query)->groupBy('rating')->selectRaw('rating,COUNT(*) AS total')->pluck('total', 'rating')->all();
        $row = $query->selectRaw("COUNT(*) AS count,COALESCE(SUM(rating),0) AS total,COUNT(answer) AS answered,
            MAX(published_at) AS recent,AVG(JSON_EXTRACT(scores,'$.quality')) AS quality,AVG(JSON_EXTRACT(scores,'$.communication')) AS communication,
            AVG(JSON_EXTRACT(scores,'$.timing')) AS timing,AVG(JSON_EXTRACT(scores,'$.value')) AS value")->first();
        $summary = ['distribution' => $distribution, 'answered' => (int) $row->answered, 'recent' => $row->recent, 'scores' => []];
        foreach (array_keys(self::SCORES) as $key) {
            if ($row->{$key} !== null) {
                $summary['scores'][$key] = round((float) $row->{$key}, 2);
            }
        }
        $rank = $row->count > 0 ? ($row->total + 19) / ($row->count + 5) : 0;
        DB::table('company_sites')->where('id', $company)->update(['rating_count' => $row->count, 'rating_total' => $row->total,
            'rating_rank' => round($rank, 3), 'rating_summary' => CompanyData::json($summary)]);
    }

    /** @param array<string,mixed> $data */
    private static function history(int $review, User $actor, string $action, array $data = []): void
    {
        DB::table('company_review_history')->insert(['review_id' => $review, 'actor_id' => $actor->id, 'action' => $action,
            'details' => CompanyData::json($data), 'created_at' => now()]);
    }
}

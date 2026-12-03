<?php

namespace App\Modules\ServiceRequests;

use App\Modules\Companies\CompanyData;
use App\Modules\Notifications\NotificationType;
use App\Modules\Notifications\Notify;
use App\Modules\Users\User;
use Illuminate\Support\Facades\DB;
use stdClass;

final class RequestAwards
{
    public function __construct(private Notify $notify) {}

    public function choose(stdClass $job, stdClass $offer, User $actor, int $version): void
    {
        if ($job->active_award_id !== null) {
            $award = DB::table('request_awards')->where('id', $job->active_award_id)->first();
            abort_unless($award?->offer_id === $offer->id && $award->offer_version === $version, 409);

            return;
        }
        abort_unless(in_array($job->state, ['active', 'closed'], true) && $offer->version === $version
            && in_array($offer->state, RequestOffers::OPEN, true) && $offer->valid_until > now()->toDateTimeString(), 409, 'Ta wersja oferty nie jest już dostępna.');
        $site = DB::table('company_sites')->where('id', $offer->company_id)->lockForUpdate()->first();
        abort_unless($site && $site->owner_id === $offer->authority_id && CompanyData::publicQuery()->where('c.id', $site->id)->exists(), 409);
        $awardId = DB::table('request_awards')->insertGetId(['request_id' => $job->id, 'offer_id' => $offer->id, 'offer_version' => $version,
            'company_id' => $site->id, 'authority_id' => $site->owner_id, 'customer_id' => $actor->id, 'terms' => $offer->snapshot,
            'agreed_start' => $offer->start_on, 'confirm_by' => now()->addDays(3), 'created_at' => now()]);
        DB::table('request_offers')->where('id', $offer->id)->update(['state' => 'chosen', 'updated_at' => now()]);
        RequestData::update($job->id, ['state' => 'selected', 'active_award_id' => $awardId]);
        DB::table('request_match_work')->where('request_id', $job->id)->delete();
        RequestData::event($job, $actor, 'contractor.chosen', 'selected', ['offer' => $offer->public_id, 'version' => $version, 'award' => $awardId]);
        $this->notify->record($site->owner_id, NotificationType::RequestCompany, "award:$awardId:chosen", $site->public_id, 'Klient wybrał Twoją ofertę');
        $others = DB::table('request_offers as o')->join('company_sites as c', 'c.id', '=', 'o.company_id')
            ->whereColumn('c.owner_id', 'o.authority_id')->where('o.request_id', $job->id)->whereIn('o.state', RequestOffers::OPEN)
            ->limit(100)->get(['o.authority_id', 'c.public_id', 'o.id']);
        DB::table('request_offers')->where('request_id', $job->id)->whereIn('state', RequestOffers::OPEN)
            ->update(['state_before_selection' => DB::raw('CAST(state AS CHAR)'), 'state' => 'rejected', 'updated_at' => now()]);
        foreach ($others as $other) {
            $this->notify->record($other->authority_id, NotificationType::RequestCompany, "award:$awardId:other:{$other->id}", $other->public_id,
                'Klient wybrał inną ofertę');
        }
    }

    public function action(stdClass $job, User $actor, ?stdClass $site, string $action, ?string $date = null): void
    {
        $award = $this->active($job);
        $party = $site === null ? 'customer' : 'company';
        abort_if($site !== null && ($site->id !== $award->company_id || $site->owner_id !== $award->authority_id), 404);
        $changes = [];
        $next = $job->state;
        switch ($action) {
            case 'acknowledge':
                abort_unless($party === 'company' && $job->state === 'selected' && $award->confirm_by > now()->toDateTimeString(), 409);
                $changes['acknowledged_at'] = now();
                $next = 'in_progress';
                break;
            case 'report':
                abort_unless($party === 'company' && $job->state === 'in_progress', 409);
                $changes['reported_at'] = now();
                $next = 'submitted';
                break;
            case 'finish':
                abort_unless($party === 'customer' && $job->state === 'submitted', 409);
                $changes['completed_at'] = now();
                $next = 'completed';
                break;
            case 'withdraw':
                abort_unless(in_array($job->state, ['selected', 'in_progress', 'submitted'], true), 409);
                $this->reopen($job, $award, $actor, 'withdrawn');

                return;
            case 'propose':
                abort_unless(in_array($job->state, ['selected', 'in_progress'], true) && $date !== null, 409);
                $changes = ['requested_start' => $date, 'requested_by' => $party];
                break;
            case 'agree':
                abort_unless(in_array($job->state, ['selected', 'in_progress'], true) && $award->requested_by !== null
                    && $award->requested_by !== $party && $award->requested_start === $date, 409);
                $changes = ['agreed_start' => $date, 'requested_start' => null, 'requested_by' => null];
                break;
            default:
                abort(404);
        }
        DB::table('request_awards')->where('id', $award->id)->update($changes);
        RequestData::update($job->id, ['state' => $next]);
        RequestData::event($job, $actor, 'contractor.'.$action, $next, ['award' => $award->id, 'date' => $date]);
        $key = "award:{$award->id}:$action:".($date ?? '');
        if ($site === null) {
            $company = DB::table('company_sites')->where(['id' => $award->company_id, 'owner_id' => $award->authority_id])->value('public_id');
            if ($company !== null) {
                $this->notify->record($award->authority_id, NotificationType::RequestCompany, $key, $company);
            }
        } else {
            $this->notify->record($job->owner_id, NotificationType::RequestCustomer, $key, $job->public_id);
        }
    }

    public function active(stdClass $job): stdClass
    {
        $award = DB::table('request_awards')->where('request_id', $job->id)->whereNull('cancelled_at')->where('id', $job->active_award_id)->first();
        abort_unless($award !== null, 404);

        return $award;
    }

    public function reopen(stdClass $job, stdClass $award, ?User $actor, string $reason): void
    {
        DB::table('request_awards')->where('id', $award->id)->update(['cancelled_at' => now()]);
        DB::table('request_offers')->where('id', $award->offer_id)->update(['state' => 'withdrawn', 'updated_at' => now()]);
        DB::table('request_contact_permissions')->where(['request_id' => $job->id, 'company_id' => $award->company_id])->update(['revoked_at' => now()]);
        DB::table('request_offers')->where(['request_id' => $job->id, 'state' => 'rejected'])->whereNotNull('state_before_selection')
            ->update(['state' => DB::raw("IF(valid_until>UTC_TIMESTAMP(6),CAST(state_before_selection AS CHAR),'expired')"),
                'state_before_selection' => null, 'updated_at' => now()]);
        RequestData::update($job->id, ['state' => 'active', 'active_award_id' => null,
            'closes_at' => now()->addDays((int) RequestData::options()['request_days'])]);
        RequestWorkflow::queueMatches($job->id, $job->published_version);
        RequestData::event($job, $actor, 'contractor.'.$reason, 'active', ['award' => $award->id]);
        $company = DB::table('company_sites')->where(['id' => $award->company_id, 'owner_id' => $award->authority_id])->value('public_id');
        if ($company !== null) {
            $this->notify->record($award->authority_id, NotificationType::RequestCompany, "award:{$award->id}:reopened", $company, 'Zlecenie ponownie przyjmuje oferty');
        }
        $this->notify->record($job->owner_id, NotificationType::RequestCustomer, "award:{$award->id}:reopened", $job->public_id, 'Zlecenie ponownie przyjmuje oferty');
    }
}

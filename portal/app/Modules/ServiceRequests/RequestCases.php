<?php

namespace App\Modules\ServiceRequests;

use App\Modules\GuestPublications\GuestOwner;
use App\Modules\Identity\AccountAudit;
use App\Modules\Notifications\NotificationType;
use App\Modules\Notifications\Notify;
use App\Modules\Users\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

final class RequestCases
{
    public const KINDS = ['spam' => 'Spam', 'duplicate' => 'Duplikat', 'category' => 'Niewłaściwa kategoria', 'privacy' => 'Prywatność',
        'fraud' => 'Podejrzenie naruszenia', 'contact' => 'Reklamacja dostępu do kontaktu', 'dispute' => 'Problem z realizacją', 'appeal' => 'Odwołanie'];

    public const STATES = ['open' => 'Do rozpatrzenia', 'details' => 'Potrzebne informacje', 'upheld' => 'Uwzględnione', 'dismissed' => 'Zamknięte'];

    public function __construct(private LeadAccess $leads, private Notify $notify) {}

    public function create(stdClass $job, User|GuestOwner $actor, string $kind, string $reason, ?stdClass $site = null): void
    {
        $entry = null;
        if ($kind === 'contact') {
            abort_unless($site !== null, 404);
            $entry = DB::table('lead_access as a')->join('lead_ledger as l', 'l.access_id', '=', 'a.id')
                ->where(['a.request_id' => $job->id, 'a.company_id' => $site->id, 'a.authority_id' => $site->owner_id,
                    'a.kind' => 'contact', 'a.state' => 'consumed', 'l.kind' => 'consume'])->latest('l.id')->value('l.id');
            abort_unless($entry !== null, 404);
        } elseif ($kind === 'appeal') {
            abort_unless(($actor instanceof GuestOwner ? $job->guest_owner_id : $job->owner_id) === $actor->id && in_array($job->review_state, ['changes', 'rejected'], true), 409);
        } elseif ($kind === 'dispute') {
            abort_unless(in_array($job->state, ['selected', 'in_progress', 'submitted', 'completed'], true), 409);
        }
        $scope = GuestOwner::key($actor, 'reporter_id') + ['request_id' => $job->id, 'kind' => $kind, 'company_id' => $site?->id];
        $found = DB::table('request_reports')->where($scope)->where('access_entry_id', $entry)
            ->whereIn('state', ['open', 'details'])->orderByDesc('id')->first();
        if ($found) {
            if ($found->state === 'details') {
                $note = mb_substr($found->reason."\n\nUzupełnienie\n".$reason, 0, 900);
                DB::table('request_reports')->where('id', $found->id)->update(['reason' => $note, 'state' => 'open', 'updated_at' => now()]);
            }

            return;
        }
        $id = (string) Str::ulid();
        DB::table('request_reports')->insert($scope + ['public_id' => $id, 'reason' => $reason, 'company_authority_id' => $site?->owner_id, 'access_entry_id' => $entry,
            'created_at' => now(), 'updated_at' => now()]);
        RequestData::event($job, $actor, 'case.opened', details: ['kind' => $kind, 'case' => $id]);
    }

    public function resolve(stdClass $job, stdClass $report, User $actor, string $state, string $reason, bool $refund): void
    {
        abort_unless(in_array($report->state, ['open', 'details'], true), 409);
        if ($refund) {
            abort_unless($actor->can('requests.credits') && $state === 'upheld', 403);
            $this->leads->refund($report, $actor, $reason);
        }
        DB::table('request_reports')->where('id', $report->id)->update(['state' => $state, 'decision' => $reason,
            'reviewer_id' => $actor->id, 'updated_at' => now()]);
        AccountAudit::record('admin.request.case', null, $actor, ['case' => $report->public_id, 'state' => $state, 'refund' => $refund]);
        if ($report->company_id === null && ($job->owner_id !== null ? $report->reporter_id === $job->owner_id : $report->guest_owner_id === $job->guest_owner_id)) {
            RequestData::notice($this->notify, $job, "case:{$report->id}:$state", 'Decyzja w sprawie zlecenia');
        }
        if ($report->company_id !== null) {
            $company = DB::table('company_sites')->where(['id' => $report->company_id, 'owner_id' => $report->company_authority_id])->value('public_id');
            if ($company !== null) {
                $this->notify->record($report->reporter_id, NotificationType::RequestCompany, "case:{$report->id}:$state", $company, 'Decyzja w sprawie zlecenia');
            }
        }
    }
}

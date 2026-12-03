<?php

namespace App\Modules\Companies;

use App\Modules\Notifications\NotificationType;
use App\Modules\Notifications\Notify;
use App\Modules\Users\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

final class CompanyCases
{
    public const KINDS = ['verify' => 'Weryfikacja firmy', 'ownership' => 'Prawo do zarządzania', 'profile_report' => 'Zgłoszenie wizytówki',
        'review_report' => 'Zgłoszenie opinii', 'review_appeal' => 'Odwołanie od decyzji'];

    public const STATES = ['pending' => 'Oczekuje', 'details' => 'Uzupełnij informacje', 'approved' => 'Zatwierdzono', 'rejected' => 'Odrzucono',
        'revoked' => 'Cofnięto', 'expired' => 'Wygasło'];

    public const CHECKS = ['registry' => 'Potwierdzone dane rejestrowe', 'authorization' => 'Prawo do zarządzania', 'identity' => 'Tożsamość przedsiębiorstwa',
        'phone' => 'Potwierdzony telefon'];

    public function open(stdClass $site, User $actor, string $kind, string $note, ?int $review = null): string
    {
        $base = ['company_id' => $site->id, 'requester_id' => $actor->id, 'kind' => $kind, 'review_id' => $review];
        $found = DB::table('company_cases')->where($base)->whereIn('state', ['pending', 'details'])->orderByDesc('id')->first(['id', 'public_id', 'state']);
        if ($found) {
            if ($found->state === 'details') {
                DB::table('company_cases')->where('id', $found->id)->update(['state' => 'pending', 'note' => $note, 'updated_at' => now()]);
                CompanyData::audit($site->id, $actor, 'case_updated', ['case' => $found->public_id]);
            }

            return $found->public_id;
        }

        $id = (string) Str::ulid();
        DB::table('company_cases')->insert($base + ['public_id' => $id, 'note' => $note, 'created_at' => now(), 'updated_at' => now()]);
        CompanyData::audit($site->id, $actor, 'case_opened', ['case' => $id, 'kind' => $kind]);
        if ($kind === 'ownership' && $site->owner_id !== $actor->id) {
            app(Notify::class)->record($site->owner_id, NotificationType::CompanyProfile, 'ownership-open:'.$id,
                $site->public_id, 'Wpłynął wniosek dotyczący praw do firmy');
        }

        return $id;
    }

    /** @param list<string> $checks */
    public function decide(stdClass $site, stdClass $case, User $actor, string $action, string $reason, array $checks, int $days): void
    {
        if ($action === 'revoked') {
            abort_unless($case->kind === 'verify' && $case->state === 'approved', 409);
        } else {
            abort_unless(in_array($case->state, ['pending', 'details'], true), 409);
        }
        $expires = $action === 'approved' && $case->kind === 'verify' ? now()->addDays($days) : null;
        if ($case->kind === 'verify' && $action === 'approved') {
            abort_unless($checks !== [], 422, 'Wybierz sprawdzone elementy i uzasadnij decyzję.');
            abort_if(in_array('phone', $checks, true) && empty(CompanyData::decode($site->public_data)['phone']), 422,
                'Numer telefonu musi znajdować się w opublikowanej wizytówce.');
            DB::table('company_cases')->where(['company_id' => $site->id, 'kind' => 'verify', 'state' => 'approved'])
                ->update(['state' => 'revoked', 'updated_at' => now()]);
            $complete = array_diff(['registry', 'authorization', 'identity'], $checks) === [];
            DB::table('company_sites')->where('id', $site->id)->update(['verified_until' => $complete ? $expires : null]);
        } elseif ($case->kind === 'verify' && $action === 'revoked') {
            DB::table('company_sites')->where('id', $site->id)->update(['verified_until' => null]);
        }

        if ($case->kind === 'ownership' && $action === 'approved') {
            abort_unless(in_array('authorization', $checks, true) && in_array('registry', $checks, true), 422, 'Potwierdź dane rejestrowe i prawo do zarządzania.');
            $this->transfer($site, $case, $actor);
        }
        if ($case->review_id !== null && $action === 'approved' && in_array($case->kind, ['review_report', 'review_appeal'], true)) {
            $review = DB::table('company_reviews')->where(['id' => $case->review_id, 'company_id' => $site->id])->lockForUpdate()->first();
            abort_unless($review !== null, 404);
            app(CompanyReviews::class)->moderate($site, $actor, $review, $case->kind === 'review_report' ? 'hide' : 'publish', $reason);
        }

        DB::table('company_cases')->where('id', $case->id)->update(['state' => $action, 'moderator_id' => $actor->id, 'decision' => $reason,
            'checks' => CompanyData::json($checks), 'expires_at' => $expires, 'updated_at' => now()]);
        CompanyData::audit($site->id, $actor, 'case_'.$action, ['case' => $case->public_id, 'kind' => $case->kind, 'checks' => $checks]);
        app(Notify::class)->record($case->requester_id, NotificationType::CompanyReview, 'company-case:'.$case->id.':'.$action,
            $site->public_id, 'Rozpatrzono zgłoszenie dotyczące firmy');
    }

    private function transfer(stdClass $site, stdClass $case, User $moderator): void
    {
        $candidate = User::query()->lockForUpdate()->findOrFail($case->requester_id);
        abort_unless($candidate->email_verified_at !== null && $candidate->isAvailable() && $candidate->id !== $site->owner_id, 409);
        DB::table('company_sites')->where('id', $site->id)->update(['owner_id' => $candidate->id, 'verified_until' => null, 'updated_at' => now()]);
        DB::table('company_cases')->where(['company_id' => $site->id, 'kind' => 'verify', 'state' => 'approved'])->update(['state' => 'revoked', 'updated_at' => now()]);
        DB::table('company_members')->where('company_id', $site->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
        DB::table('company_invites')->where('company_id', $site->id)->whereNull('used_at')->whereNull('revoked_at')->update(['revoked_at' => now()]);
        DB::table('message_threads')->where('company_site_id', $site->id)->update(['company_assignee_id' => null, 'company_state' => 'closed']);
        $candidate->forceFill(['account_type' => 'company'])->save();
        foreach ([$site->owner_id, $candidate->id] as $user) {
            app(Notify::class)->record($user, NotificationType::CompanyProfile, 'company-owner:'.$case->id, $site->public_id, 'Zmieniono właściciela wizytówki');
        }
        CompanyData::audit($site->id, $moderator, 'owner_transferred', ['old_owner' => $site->owner_id, 'new_owner' => $candidate->id]);
    }
}

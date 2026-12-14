<?php

namespace App\Modules\ServiceRequests;

use App\Modules\Companies\CompanyData;
use App\Modules\Companies\CompanyPlans;
use App\Modules\GuestPublications\GuestOwner;
use App\Modules\Notifications\NotificationType;
use App\Modules\Notifications\Notify;
use App\Modules\Users\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use stdClass;

final class LeadAccess
{
    public const MODES = ['free' => 'Bezpłatnie', 'quota' => 'Limit miesięczny', 'paid_answer' => 'Przydział odpowiedzi',
        'paid_contact' => 'Przydział kontaktów', 'subscription' => 'Aktywny pakiet firmy', 'credits' => 'Pakiet kredytów'];

    /** Must be called under the locked request and company rows. */
    public function consume(stdClass $job, stdClass $site, User $actor, string $kind): void
    {
        $scope = ['request_id' => $job->id, 'company_id' => $site->id, 'authority_id' => $site->owner_id, 'kind' => $kind];
        $key = DB::table('lead_access')->where($scope);
        $previous = (clone $key)->lockForUpdate()->first();
        if ($previous?->state === 'consumed') {
            return;
        }
        if ($previous?->state === 'reserved') {
            if ($previous->expires_at > now()->toDateTimeString()) {
                $this->commitUse($previous->id, $site->id, $previous->grant_id, $actor->id, 'resume:'.Str::ulid());

                return;
            }
            $this->release($previous);
        }
        $options = RequestData::options();
        $policy = $options[$kind.'_mode'];
        $grant = null;
        if ($policy === 'quota') {
            $start = now()->setTimezone(config('portal.display_timezone'))->startOfMonth()->utc();
            $used = DB::table('lead_access')->where(Arr::except($scope, ['request_id']))
                ->whereIn('state', ['reserved', 'consumed'])->where('created_at', '>=', $start)->count();
            $this->requireLimit($used < (int) $options['free_quota']);
        } elseif ($policy === 'subscription') {
            $this->requireLimit(CompanyPlans::active($site->id)['code'] !== 'free');
        } elseif ($policy !== 'free') {
            $grant = DB::table('lead_grants')->where(Arr::except($scope, ['request_id']))->where('available', '>', 0)
                ->where('starts_at', '<=', now())->where('expires_at', '>', now())->orderBy('expires_at')->orderBy('id')->lockForUpdate()->first();
            $this->requireLimit($grant !== null);
        }
        $time = now();
        $reservation = ['grant_id' => $grant?->id, 'state' => 'reserved', 'policy' => $policy, 'expires_at' => $time->copy()->addMinutes(15),
            'created_at' => $time, 'updated_at' => $time];
        if ($previous) {
            $key->update($reservation);
            $access = $previous->id;
        } else {
            $access = DB::table('lead_access')->insertGetId($scope + $reservation);
        }
        $entry = "{$access}:".Str::ulid();
        if ($grant) {
            DB::table('lead_grants')->where('id', $grant->id)->update(['available' => DB::raw('available - 1'), 'reserved' => DB::raw('reserved + 1')]);
        }
        self::ledger($site->id, $grant?->id, $access, $actor->id, "$entry:reserve", 'reserve', -1);
        $this->commitUse($access, $site->id, $grant?->id, $actor->id, $entry);
        if ($grant && $grant->source === 'purchase' && $grant->available <= 3) {
            $label = $kind === 'answer' ? 'odpowiedzi' : 'kontaktów';
            app(Notify::class)->record($site->owner_id, NotificationType::MonetizationCredits, 'mon-low-leads:'.$grant->id,
                $site->public_id, 'W zakupionym pakiecie '.$label.' pozostało niewiele jednostek.');
        }
    }

    private function commitUse(int $access, int $company, ?int $grant, int $actor, string $entry): void
    {
        DB::table('lead_access')->where('id', $access)->update(['state' => 'consumed', 'expires_at' => null, 'updated_at' => now()]);
        if ($grant !== null) {
            DB::table('lead_grants')->where('id', $grant)->decrement('reserved');
        }
        self::ledger($company, $grant, $access, $actor, "$entry:consume", 'consume', 0);
    }

    private function requireLimit(bool $condition): void
    {
        if (! $condition) {
            throw ValidationException::withMessages(['lead' => 'Brak dostępnego przydziału lub limitu dla tej operacji.']);
        }
    }

    public function consent(stdClass $job, stdClass $site, User|GuestOwner $actor, array $fields): void
    {
        abort_unless(! in_array($job->state, ['cancelled', 'expired', 'archived', 'rejected'], true), 409);
        abort_unless(DB::table('request_offers')->where(['request_id' => $job->id, 'company_id' => $site->id, 'authority_id' => $site->owner_id])
            ->where('version', '>', 0)->whereNotIn('state', ['withdrawn', 'expired', 'rejected'])->exists(), 404);
        $allowed = array_keys(RequestData::privateContact($job->id));
        if (DB::table('request_images')->where(['request_id' => $job->id, 'private' => true])->whereNull('removed_at')->exists()) {
            $allowed[] = 'photos';
        }
        abort_if(array_diff($fields, $allowed) !== [], 422, 'Wybrano nieuzupełnione dane.');
        $scope = ['request_id' => $job->id, 'company_id' => $site->id];
        $now = now();
        if ($fields === []) {
            DB::table('request_contact_permissions')->where($scope)->update(['revoked_at' => $now]);
        } else {
            $version = (int) DB::table('request_private_details')->where('request_id', $job->id)->value('contact_version');
            DB::table('request_contact_permissions')->updateOrInsert($scope, ['authority_id' => $site->owner_id, 'contact_version' => $version,
                'fields' => RequestData::json(array_values(array_unique($fields))), 'granted_at' => $now,
                'expires_at' => $now->copy()->addDays((int) RequestData::options()['contact_days']), 'revoked_at' => null]);
        }
        RequestData::event($job, $actor, $fields === [] ? 'consent.revoked' : 'consent.granted', details: ['company' => $site->id, 'fields' => $fields]);
    }

    /** @return list<string> */
    public function permission(stdClass $job, stdClass $site, bool $used = false): array
    {
        abort_if(in_array($job->state, ['cancelled', 'expired', 'archived', 'rejected'], true), 404);
        $scope = ['request_id' => $job->id, 'company_id' => $site->id, 'authority_id' => $site->owner_id];
        $permission = DB::table('request_contact_permissions')->where($scope)->whereNull('revoked_at')->where('expires_at', '>', now())->first();
        abort_unless($permission && (int) $permission->contact_version === (int) DB::table('request_private_details')
            ->where('request_id', $job->id)->value('contact_version'), 404);
        if ($used) {
            abort_unless(DB::table('lead_access')->where($scope + ['kind' => 'contact', 'state' => 'consumed'])->exists(), 404);
        }

        return array_values(array_intersect(array_keys(RequestData::CONTACT), RequestData::decode($permission->fields)));
    }

    public function grant(stdClass $site, User $actor, array $data): void
    {
        $now = now();
        $id = DB::table('lead_grants')->insertOrIgnore(['grant_key' => $data['key'], 'company_id' => $site->id, 'authority_id' => $site->owner_id,
            'actor_id' => $actor->id, 'source' => $data['source'], 'kind' => $data['kind'], 'total' => $data['units'], 'available' => $data['units'],
            'starts_at' => $now, 'expires_at' => $now->copy()->addDays((int) $data['days'])]);
        if ($id === 0) {
            return;
        }
        $grant = DB::table('lead_grants')->where('grant_key', $data['key'])->first();
        self::ledger($site->id, $grant->id, null, $actor->id, 'grant:'.$data['key'], 'grant', (int) $data['units'], $data['reason']);
        CompanyData::audit($site->id, $actor, 'lead.granted', ['grant' => $grant->id, 'reason' => $data['reason']]);
    }

    public function refund(stdClass $report, User $actor, string $reason): void
    {
        abort_unless($report->kind === 'contact' && $report->company_id, 422);
        $site = DB::table('company_sites')->where('id', $report->company_id)->lockForUpdate()->first();
        abort_unless($site && $report->company_authority_id === $site->owner_id, 409);
        $key = DB::table('lead_access')->where(['request_id' => $report->request_id, 'company_id' => $site->id,
            'authority_id' => $site->owner_id, 'kind' => 'contact']);
        $access = (clone $key)->lockForUpdate()->first();
        abort_unless($access?->state === 'consumed' && $report->access_entry_id !== null
            && $report->access_entry_id === DB::table('lead_ledger')->where(['access_id' => $access->id, 'kind' => 'consume'])->latest('id')->value('id'), 409);
        if ($access->grant_id) {
            DB::table('lead_grants')->where('id', $access->grant_id)->increment('available');
        }
        $key->update(['state' => 'returned', 'updated_at' => now()]);
        DB::table('request_contact_permissions')->where(['request_id' => $report->request_id, 'company_id' => $site->id])->update(['revoked_at' => now()]);
        self::ledger($site->id, $access->grant_id, $access->id, $actor->id, 'report:'.$report->id, 'return', 1, $reason);
    }

    public function adjust(stdClass $site, User $actor, int $grantId, int $difference, string $key, string $reason): void
    {
        if (DB::table('lead_ledger')->where('entry_key', 'adjust:'.$key)->exists()) {
            return;
        }
        $query = DB::table('lead_grants')->where(['id' => $grantId, 'company_id' => $site->id, 'authority_id' => $site->owner_id]);
        $grant = (clone $query)->lockForUpdate()->first();
        abort_unless($grant && $grant->available + $difference >= 0 && $grant->total + $difference <= 10000, 422);
        $query->update(['available' => $grant->available + $difference, 'total' => $grant->total + $difference]);
        self::ledger($site->id, $grantId, null, $actor->id, 'adjust:'.$key, 'correction', $difference, $reason);
    }

    public function release(stdClass $access): void
    {
        if ($access->grant_id) {
            DB::table('lead_grants')->where('id', $access->grant_id)
                ->update(['available' => DB::raw('available + 1'), 'reserved' => DB::raw('reserved - 1')]);
        }
        DB::table('lead_access')->where('id', $access->id)->update(['state' => 'released', 'updated_at' => now()]);
        self::ledger($access->company_id, $access->grant_id, $access->id, null,
            'release:'.$access->id.':'.$access->created_at, 'release', 1);
    }

    private static function ledger(int $site, ?int $grant, ?int $access, ?int $actor, string $key, string $kind, int $units, ?string $reason = null): void
    {
        DB::table('lead_ledger')->insert(['company_id' => $site, 'grant_id' => $grant, 'access_id' => $access,
            'actor_id' => $actor, 'entry_key' => $key, 'kind' => $kind, 'units' => $units, 'reason' => $reason, 'created_at' => now()]);
    }
}

<?php

namespace App\Modules\Companies;

use App\Modules\Identity\AccountMail;
use App\Modules\Identity\Registration;
use App\Modules\Users\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use stdClass;

final class CompanyTeams
{
    /** @param list<string>|null $capabilities */
    public function invite(stdClass $site, User $actor, string $kind, string $email, ?string $role = null, ?array $capabilities = null): void
    {
        $recipient = User::query()->where('email', Registration::email($email))->where('status', 'active')->whereNotNull('email_verified_at')->first();
        abort_unless($recipient && $recipient->id !== $actor->id && $recipient->id !== $site->owner_id, 422, 'Podaj inne aktywne konto z potwierdzonym adresem.');
        if ($kind === 'review') {
            abort_if(CompanyAccess::conflict($site->id, $recipient->id), 422, 'Zespół firmy nie może otrzymać zaproszenia do oceny.');
            abort_unless(DB::table('message_threads')->where(['company_site_id' => $site->id, 'initiator_id' => $recipient->id])
                ->where('last_position', '>', 0)->exists(), 422, 'Zaproszenie dotyczy klienta, który kontaktował się z firmą w portalu.');
        } elseif ($kind === 'team') {
            self::room($site->id);
            abort_if(DB::table('company_members')->where(['company_id' => $site->id, 'user_id' => $recipient->id])->whereNull('revoked_at')->exists(),
                409, 'Ta osoba już należy do zespołu.');
        }
        $query = DB::table('company_invites')->where(['company_id' => $site->id, 'kind' => $kind]);
        $now = now();
        abort_if((clone $query)->where('created_at', '>=', $now->copy()->subDay())->count() >= CompanyData::options()['invite_per_day'], 429,
            'Osiągnięto dzienny limit zaproszeń.');
        abort_if((clone $query)->where('recipient_id', $recipient->id)->where('created_at', '>=', $now->copy()->subDays($kind === 'review' ? 45 : 1))
            ->whereNull('revoked_at')->exists(), 409, 'Do tego konta wysłano już zaproszenie.');
        $token = Str::random(48);
        $id = (string) Str::ulid();
        DB::table('company_invites')->insert(['public_id' => $id, 'company_id' => $site->id, 'kind' => $kind, 'actor_id' => $actor->id,
            'recipient_id' => $recipient->id, 'token_hash' => hash('sha256', $token),
            'data' => CompanyData::json(['role' => $role, 'capabilities' => $capabilities]), 'created_at' => $now, 'expires_at' => $now->copy()->addDays(7)]);
        CompanyData::audit($site->id, $actor, 'invite_sent', ['kind' => $kind, 'invite' => $id]);
        $title = match ($kind) {
            'team' => 'Zaproszenie do zespołu firmy', 'review' => 'Zaproszenie do wystawienia opinii', 'transfer' => 'Zaproszenie do przekazania wizytówki',
            default => throw new \InvalidArgumentException('Unsupported company invitation'),
        };
        $description = $title.' · '.$site->name.'. Zaproszenie jest ważne przez siedem dni.';
        Mail::to($recipient->email)->queue((new AccountMail($title, $description, route('companies.invite', $id).'#'.$token))->beforeCommit());
    }

    /** @return array{kind:string,site:stdClass} */
    public function accept(string $publicId, string $token, User $actor): array
    {
        return DB::transaction(function () use ($publicId, $token, $actor): array {
            $search = DB::table('company_invites')->where(['public_id' => $publicId, 'recipient_id' => $actor->id]);
            $known = (clone $search)->first(['company_id']);
            abort_unless($known !== null, 404);
            $site = DB::table('company_sites')->where('id', $known->company_id)->lockForUpdate()->first();
            $invite = $search->where('expires_at', '>', now())->whereNull('used_at')->whereNull('revoked_at')->lockForUpdate()->first();
            abort_unless($site && $invite && hash_equals($invite->token_hash, hash('sha256', $token)), 404, 'Zaproszenie jest niedostępne.');
            if ($invite->kind === 'team') {
                self::room($site->id);
                $data = CompanyData::decode($invite->data);
                DB::table('company_members')->updateOrInsert(['company_id' => $site->id, 'user_id' => $actor->id],
                    ['role' => $data['role'], 'capabilities' => $data['capabilities'] === null ? null : CompanyData::json($data['capabilities']),
                        'joined_at' => now(), 'revoked_at' => null]);
            } elseif ($invite->kind === 'transfer') {
                abort_unless($invite->actor_id === $site->owner_id, 409);
                app(CompanyCases::class)->open($site, $actor, 'ownership', 'Potwierdzono zaproszenie aktualnego właściciela. Wniosek wymaga sprawdzenia prawa do zarządzania.');
            } else {
                CompanyData::published($site->public_id);
                abort_if(CompanyAccess::conflict($site->id, $actor->id), 403);
            }
            DB::table('company_invites')->where('id', $invite->id)->update(['used_at' => now()]);
            CompanyData::audit($site->id, $actor, 'invite_accepted', ['kind' => $invite->kind, 'invite' => $publicId]);

            return ['kind' => $invite->kind, 'site' => $site];
        }, 3);
    }

    /** @param list<string>|null $capabilities */
    public function update(stdClass $site, User $actor, string $memberId, string $action, ?string $role, ?array $capabilities): void
    {
        $target = DB::table('users')->where('public_id', $memberId)->value('id');
        $member = DB::table('company_members')->where(['company_id' => $site->id, 'user_id' => $target])->whereNull('revoked_at');
        abort_unless($target && $target !== $site->owner_id && (clone $member)->exists(), 404);
        if ($action === 'remove') {
            $member->update(['revoked_at' => now()]);
            DB::table('message_threads')->where(['company_site_id' => $site->id, 'company_assignee_id' => $target])->update(['company_assignee_id' => null]);
            DB::table('company_invites')->where(['company_id' => $site->id, 'kind' => 'team', 'recipient_id' => $target])
                ->whereNull('used_at')->whereNull('revoked_at')->update(['revoked_at' => now()]);
        } else {
            $member->update(['role' => $role, 'capabilities' => $capabilities === null ? null : CompanyData::json($capabilities)]);
        }
        CompanyData::audit($site->id, $actor, 'membership_'.$action, ['member' => $memberId, 'role' => $role]);
    }

    private static function room(int $site): void
    {
        $max = CompanyPlans::limit($site, 'members');
        abort_if(DB::table('company_members')->where('company_id', $site)->whereNull('revoked_at')->count() >= $max, 422,
            'Aktualny pakiet nie ma wolnego miejsca w zespole.');
    }
}

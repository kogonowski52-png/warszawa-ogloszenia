<?php

namespace App\Modules\Identity;

use App\Modules\ServiceRequests\RequestData;
use App\Modules\Users\ProfileImages;
use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\LazyCollection;
use Illuminate\Validation\ValidationException;
use stdClass;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class AccountSecurityController
{
    public function __construct(private AccountSessions $sessions, private AccountTokens $tokens) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('account.security', [
            'user' => $user,
            'sessions' => DB::table('sessions')->where('user_id', $user->id)
                ->where('last_activity', '>=', now()->subMinutes((int) config('session.lifetime'))->timestamp)
                ->orderByDesc('last_activity')->simplePaginate(15),
            'currentSession' => $request->session()->getId(),
            'googleLinked' => $this->googleLinked($user),
        ]);
    }

    public function confirmForm(Request $request): View
    {
        return view('identity.confirm', ['googleLinked' => $this->googleLinked($request->user())]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $password = $request->validate(['password' => ['required', 'string', 'max:128']])['password'];
        $user = $request->user();
        if (! $user->password || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages(['password' => 'Podaj aktualne hasło.']);
        }
        $request->session()->put('identity.confirmed', now()->timestamp);

        return to_route($request->session()->pull('security.return', 'security.index'))->with('notice', 'Tożsamość potwierdzona. Możesz wykonać operację.');
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate(['password' => Registration::passwordRules()]);
        $user = DB::transaction(function () use ($request, $data): User {
            $user = $this->lockedOwner($request);
            $user->password = $data['password'];
            $this->sessions->revoke($user, $request->session()->getId());
            DB::table('account_tokens')->where('user_id', $user->id)->where('purpose', 'odzyskanie')->delete();
            AccountAudit::record('password.changed', $user, $user);
            AccountTokens::notify($user->email, 'Hasło zostało zmienione', 'Pozostałe sesje zakończono. Jeżeli to nie Ty, skontaktuj się z administracją.');

            return $user;
        });
        $this->refreshSession($request, $user);

        return to_route('security.index')->with('notice', 'Zmieniono hasło i zakończono pozostałe sesje.');
    }

    public function email(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'string', 'email:rfc', 'max:254']]);
        $address = Registration::email($data['email']);
        $user = $request->user();
        if ($address !== $user->email && ! User::query()->where('email', $address)->exists()) {
            $this->tokens->issue($user, 'zmiana-email', $address);
            AccountTokens::notify($user->email, 'Rozpoczęto zmianę adresu e-mail', 'Jeżeli to nie Ty, sprawdź aktywne sesje i skontaktuj się z administracją.');
            AccountAudit::record('email.change_requested', $user, $user);
        }

        return to_route('security.index')->with('notice', 'Jeśli adres jest dostępny, wysłaliśmy na niego link potwierdzający.');
    }

    public function revokeOthers(Request $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request): User {
            $user = $this->lockedOwner($request);
            $this->sessions->revoke($user, $request->session()->getId());
            AccountAudit::record('sessions.revoked', $user, $user);
            AccountTokens::notify($user->email, 'Zakończono pozostałe sesje', 'Jeżeli to nie Ty, sprawdź ustawienia bezpieczeństwa.');

            return $user;
        });
        $this->refreshSession($request, $user);

        return to_route('security.index')->with('notice', 'Wylogowano pozostałe urządzenia.');
    }

    public function export(Request $request): StreamedResponse
    {
        $user = $request->user()->load(['profile', 'company']);
        AccountAudit::record('account.exported', $user, $user);
        $data = [
            'konto' => $user->only(['public_id', 'name', 'email', 'account_type', 'status', 'created_at', 'email_verified_at']),
            'profil' => $user->profile?->only(['phone', 'location_id', 'bio', 'is_public', 'show_location', 'email_activity', 'email_messages']),
            'firma' => $user->company?->only(['name', 'nip', 'regon', 'address', 'postal_code', 'city', 'contact_name', 'contact_email', 'contact_phone', 'verification_status']),
            'zgody' => DB::table('user_consents')->where('user_id', $user->id)->orderBy('id')->select('kind', 'granted', 'document_version', 'occurred_at'),
            'oferty' => DB::table('listings')->where('owner_id', $user->id)->orderBy('id')->select('public_id', 'title', 'description', 'status', 'price_grosze', 'published_at'),
            'wiadomosci_wyslane' => $this->exportPage(DB::table('messages as m')->join('message_threads as t', 't.id', '=', 'm.thread_id')
                ->where('m.sender_id', $user->id)->whereNull('t.retiring_at')
                ->select('t.public_id as rozmowa', 'm.position', 'm.body', 'm.created_at', 'm.reply_position'), 'm.id'),
            'rozmowy' => $this->exportPage(DB::table('message_members as m')->join('message_threads as t', 't.id', '=', 'm.thread_id')
                ->where('m.user_id', $user->id)->whereNull('t.retiring_at')
                ->select('t.public_id', 't.created_at', 'm.archived_at', 'm.muted', 'm.important', 'm.read_position'), 'm.thread_id'),
            'powiadomienia' => $this->exportPage(DB::table('notifications')->where('user_id', $user->id)->select('type', 'label', 'created_at', 'read_at'), 'id'),
            'firmy' => $this->exportPage(DB::table('company_sites')->where('owner_id', $user->id)
                ->select('public_id', 'name', 'nip', 'registry', 'draft_data', 'state'), 'id'),
            'opinie_firm' => $this->exportPage(DB::table('company_reviews as r')->join('company_sites as c', 'c.id', '=', 'r.company_id')
                ->where('r.user_id', $user->id)->select('r.public_id', 'c.public_id as firma', 'r.rating', 'r.body', 'r.scores', 'r.basis', 'r.state', 'r.created_at'), 'r.id'),
            'zapytania_firm' => $this->exportPage(DB::table('company_inquiries as i')->join('company_sites as c', 'c.id', '=', 'i.company_id')
                ->where('i.customer_id', $user->id)->select('c.public_id as firma', 'i.location_id', 'i.budget_grosze', 'i.requested_on', 'i.created_at'), 'i.id'),
            'zlecenia_uslug' => $this->exportPage(DB::table('service_requests as j')->leftJoin('request_private_details as p', 'p.request_id', '=', 'j.id')
                ->where('j.owner_id', $user->id)->select('j.public_id', 'j.state', 'j.draft_data', 'j.created_at', 'p.cipher'), 'j.id')
                ->map(static function (stdClass $row): stdClass {
                    $row->kontakt_prywatny = $row->cipher === null ? [] : RequestData::decode(
                        Crypt::decryptString($row->cipher));
                    unset($row->cipher);

                    return $row;
                }),
            'oferty_wykonawcy' => $this->exportPage(DB::table('request_offers as o')->join('service_requests as j', 'j.id', '=', 'o.request_id')
                ->where('o.authority_id', $user->id)->select('o.public_id', 'j.public_id as zlecenie', 'o.state', 'o.draft_data', 'o.version'), 'o.id'),
            'preferencje_powiadomien' => DB::table('notification_preferences')->where('user_id', $user->id)->orderBy('topic')->select('topic', 'in_app', 'email'),
        ];

        return response()->streamDownload(static function () use ($data): void {
            echo '{';
            $separator = '';
            foreach ($data as $name => $section) {
                echo $separator.json_encode($name, JSON_THROW_ON_ERROR).':';
                if ($section instanceof Builder || $section instanceof LazyCollection) {
                    echo '[';
                    $joiner = '';
                    $rows = $section instanceof Builder ? $section->cursor() : $section;
                    foreach ($rows as $row) {
                        echo $joiner.json_encode($row, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                        $joiner = ',';
                    }
                    echo ']';
                } else {
                    echo json_encode($section, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                }
                $separator = ',';
            }
            echo '}';
        }, 'warszawa-uslugi-moje-dane.json', ['Content-Type' => 'application/json; charset=UTF-8']);
    }

    /** @return LazyCollection<int,stdClass> */
    private function exportPage(Builder $query, string $key): LazyCollection
    {
        return $query->addSelect($key.' as export_cursor')->lazyById(250, $key, 'export_cursor')
            ->map(static function (stdClass $row): stdClass {
                $fields = clone $row;
                unset($fields->export_cursor);

                return $fields;
            });
    }

    public function close(Request $request, ProfileImages $images): RedirectResponse
    {
        $request->validate(['confirm_close' => ['accepted']]);
        $keys = DB::transaction(function () use ($request): array {
            $user = $this->lockedOwner($request);
            abort_if($user->hasPermission('portal-admin') || $user->isSuperadmin(), 403);
            abort_if(DB::table('company_sites')->where('owner_id', $user->id)->exists(), 409,
                'Przekaż prawo do zarządzania wizytówką przed zamknięciem konta.');
            DB::table('company_members')->where('user_id', $user->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
            DB::table('company_invites')->where(static fn ($q) => $q->where('recipient_id', $user->id)->orWhere('actor_id', $user->id))
                ->whereNull('used_at')->whereNull('revoked_at')->update(['revoked_at' => now()]);
            DB::table('company_favorites')->where('user_id', $user->id)->delete();
            $previousEmail = $user->email;
            $keys = [$user->profile?->avatar_key, $user->company?->logo_key];
            foreach (['user_profiles', 'company_profiles', 'oauth_identities', 'account_tokens', 'recovery_codes', 'role_user', 'permission_user', 'saved_searches', 'notification_preferences', 'message_templates', 'message_blocks'] as $table) {
                DB::table($table)->where('user_id', $user->id)->delete();
            }
            DB::table('notifications')->where('user_id', $user->id)->whereNotNull('mail_due_at')->update(['mail_due_at' => null]);
            $listings = DB::table('listings')->where('owner_id', $user->id);
            $toArchive = (clone $listings)->whereNotIn('status', ['archived', 'deleted']);
            DB::table('listing_events')->insertUsing(
                ['listing_id', 'actor_id', 'old_status', 'action', 'new_status', 'reason', 'created_at'],
                (clone $toArchive)->select('id', 'owner_id', 'status')->selectRaw('?, ?, ?, ?', [
                    'account.close', 'archived', 'Zamknięcie konta właściciela', now(),
                ]),
            );
            $toArchive->update(['status' => 'archived', 'archive_reason' => 'Zamknięcie konta właściciela', 'updated_at' => now()]);
            $listings->update(['phone_cipher' => null, 'draft_data' => null]);
            $requests = DB::table('service_requests')->where('owner_id', $user->id);
            $ids = (clone $requests)->select('id');
            DB::table('request_contact_permissions')->whereIn('request_id', clone $ids)->whereNull('revoked_at')->update(['revoked_at' => now()]);
            DB::table('request_private_details')->whereIn('request_id', clone $ids)->delete();
            DB::table('request_match_work')->whereIn('request_id', clone $ids)->delete();
            DB::table('request_images')->whereIn('request_id', clone $ids)->update(['removed_at' => now(), 'public_position' => null]);
            DB::table('message_threads')->whereIn('service_request_id', clone $ids)->update(['company_state' => 'closed']);
            DB::table('request_bookmarks')->where('user_id', $user->id)->delete();
            $requests->update(['state' => 'archived', 'draft_data' => '{}', 'public_listing' => false, 'public_cover' => null, 'updated_at' => now()]);
            $user->forceFill([
                'name' => 'Konto zamknięte', 'email' => strtolower($user->public_id).'@closed.invalid',
                'email_verified_at' => null, 'password' => null, 'two_factor_secret' => null,
                'two_factor_last_step' => 0, 'status' => 'closed', 'anonymized_at' => now(),
            ]);
            $this->sessions->revoke($user);
            DB::table('account_closures')->insert(['user_id' => $user->id, 'requested_at' => now(), 'anonymized_at' => now()]);
            AccountAudit::record('account.closed', $user, $user);
            AccountTokens::notify($previousEmail, 'Konto zostało zamknięte', 'Dane profilu zanonimizowano. Jeżeli to nie Ty, skontaktuj się z administracją.');

            return $keys;
        });
        foreach ($keys as $key) {
            $images->remove($key);
        }
        $this->sessions->end($request);

        return to_route('login')->with('notice', 'Konto zostało zamknięte.');
    }

    private function lockedOwner(Request $request): User
    {
        $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
        abort_unless($user->isAvailable() && $user->auth_version === $request->user()->auth_version, 403);

        return $user;
    }

    private function refreshSession(Request $request, User $user): void
    {
        $this->sessions->stamp($request, $user, $request->session()->get('identity.factor') === true);
        $request->session()->regenerate(true);
    }

    private function googleLinked(User $user): bool
    {
        return DB::table('oauth_identities')->where(['user_id' => $user->id, 'provider' => 'google'])->exists();
    }
}

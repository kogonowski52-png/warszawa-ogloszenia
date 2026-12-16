<?php

namespace App\Modules\Identity;

use App\Modules\Cms\CmsLegal;
use App\Modules\Users\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class Registration
{
    public static function available(): bool
    {
        if (! config('portal.features.registration')) {
            return false;
        }
        foreach (CmsLegal::account() as $document) {
            if (! is_string($document['version']) || ! preg_match('/\A[\w.-]{1,100}\z/', $document['version'])
                || ! is_string($document['url']) || ! filter_var($document['url'], FILTER_VALIDATE_URL) || ! str_starts_with($document['url'], 'https://')) {
                return false;
            }
        }

        return true;
    }

    public static function email(string $value): string
    {
        return Str::lower(trim($value));
    }

    /** @return array<int, string|\Closure> */
    public static function passwordRules(): array
    {
        return ['bail', 'required', 'string', 'min:12', 'confirmed', static function (string $attribute, string $value, \Closure $fail): void {
            if (str_contains($value, "\0")) {
                $fail('Hasło zawiera niedozwolony znak.');
            }
            if (strlen($value) > 72) {
                $fail('Hasło może zawierać najwyżej 72 bajty. Niektóre znaki zajmują więcej niż jeden bajt.');
            }
        }];
    }

    /** @return array<string, mixed> */
    public function validate(Request $request, bool $google): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'account_type' => ['required', Rule::in(['private', 'company'])],
            'email' => $google ? ['prohibited'] : ['required', 'string', 'email:rfc', 'max:254'],
            'password' => $google ? ['prohibited'] : self::passwordRules(),
            'phone' => ['nullable', 'regex:/\A\+?[0-9]{9,15}\z/D'],
            'terms' => ['accepted'],
            'privacy' => ['accepted'],
            'marketing_email' => ['sometimes', 'accepted'],
            'marketing_phone' => ['sometimes', 'accepted', 'required_with:phone'],
            'website' => ['nullable', 'max:0'],
            'document_proof' => ['nullable', 'string', 'size:64'],
        ]);
        $documents = CmsLegal::account();
        $managed = collect($documents)->contains(fn (array $document): bool => ! empty($document['managed']));
        if ($managed && ! hash_equals(CmsLegal::proof($documents), (string) ($data['document_proof'] ?? ''))) {
            throw ValidationException::withMessages(['terms' => 'Dokumenty uległy zmianie. Otwórz aktualny formularz i potwierdź wersje.']);
        }
        $data['documents'] = $documents;

        return $data;
    }

    /** @param array<string, mixed> $data */
    public function create(array $data, ?array $google): ?User
    {
        $email = self::email($google['email'] ?? $data['email']);
        $password = $google === null ? Hash::make($data['password']) : null;

        try {
            return DB::transaction(function () use ($data, $email, $password, $google): User {
                $user = User::forceCreate([
                    'name' => $data['name'], 'email' => $email, 'password' => $password, 'account_type' => $data['account_type'],
                    'email_verified_at' => $google === null ? null : now(),
                ]);
                $user->roles()->attach(Role::query()->where('slug', $data['account_type'] === 'company' ? 'firma' : 'prywatny')->value('id'));
                DB::table('user_profiles')->insert(['user_id' => $user->id, 'phone' => $data['phone'] ?? null]);
                foreach (['terms', 'privacy', 'marketing_email', 'marketing_phone'] as $kind) {
                    if ($kind === 'marketing_phone' && empty($data['phone'])) {
                        continue;
                    }
                    self::consent($user, $kind, in_array($kind, ['terms', 'privacy'], true) || isset($data[$kind]),
                        $data['documents'][$kind]['version'] ?? $data['documents']['privacy']['version'] ?? null);
                }
                if ($google !== null) {
                    DB::table('oauth_identities')->insert(['user_id' => $user->id, 'provider' => 'google', 'subject' => $google['subject'], 'connected_at' => now()]);
                }
                AccountAudit::record('registration', $user, $user);

                return $user;
            });
        } catch (UniqueConstraintViolationException) {
            return null;
        }
    }

    public static function consent(User $user, string $kind, bool $granted, ?string $version = null): void
    {
        DB::table('user_consents')->insert([
            'user_id' => $user->id, 'kind' => $kind, 'granted' => $granted, 'occurred_at' => now(),
            'document_version' => $version ?? (string) config("accounts.legal.$kind.version", config('accounts.legal.privacy.version') ?: 'history'),
        ]);
    }
}

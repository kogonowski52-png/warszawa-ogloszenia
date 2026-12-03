<?php

namespace App\Modules\Companies;

use App\Modules\Notifications\NotificationType;
use App\Modules\Notifications\Notify;
use App\Modules\Search\SearchText;
use App\Modules\Users\CompanyRegistration;
use App\Modules\Users\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use stdClass;

final class CompanyProfiles
{
    public const STEPS = [1 => 'Dane podstawowe', 'Dane rejestrowe', 'Kategorie działalności', 'Lokalizacja i dojazd', 'Kontakt',
        'Logo i zdjęcie w tle', 'Opis', 'Usługi', 'Godziny otwarcia', 'Podgląd i publikacja'];

    public const FORMS = ['sole' => 'Jednoosobowa działalność', 'company' => 'Spółka', 'other' => 'Inna forma działalności'];

    /** @param array<string,mixed> $fields */
    public function start(User $actor, array $fields): string
    {
        abort_unless($actor->account_type === 'company', 403);
        try {
            return DB::transaction(static function () use ($actor, $fields): string {
                $user = DB::table('users')->where('id', $actor->id)->lockForUpdate()->first(['id', 'status', 'email_verified_at']);
                abort_unless($user && $user->status === 'active' && $user->email_verified_at, 403);
                $profile = DB::table('company_profiles')->where('user_id', $actor->id)->first();
                if ($profile === null) {
                    $fields['nip'] = CompanyRegistration::nip($fields['nip']);
                    DB::table('company_profiles')->insert(['user_id' => $actor->id] + $fields);
                    $profile = (object) $fields;
                }
                $site = DB::table('company_sites')->where('nip', $profile->nip)->first(['public_id', 'owner_id']);
                if ($site) {
                    abort_unless((int) $site->owner_id === $actor->id, 409, 'Ta firma ma już profil. Skorzystaj z procedury zgłoszenia praw.');

                    return $site->public_id;
                }
                $publicId = (string) Str::ulid();
                $now = now();
                $id = DB::table('company_sites')->insertGetId(['public_id' => $publicId, 'owner_id' => $actor->id, 'profile_user_id' => $actor->id,
                    'nip' => $profile->nip, 'name' => $profile->name, 'slug' => self::safeSlug($profile->name), 'search_text' => '',
                    'registry' => CompanyData::json(['name' => $profile->name, 'regon' => $profile->regon ?? null]),
                    'draft_data' => CompanyData::json(['name' => $profile->name]), 'created_at' => $now, 'updated_at' => $now]);
                CompanyData::audit($id, $actor, 'created');

                return $publicId;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['nip' => 'Firma jest już zarejestrowana. Skorzystaj z procedury zgłoszenia praw.']);
        }
    }

    /** @param array<string,mixed> $input */
    public function update(stdClass $site, User $actor, int $step, array $input): void
    {
        if ($step === 2) {
            $registry = CompanyData::decode($site->registry);
            $fresh = array_replace($registry, $input);
            $patch = ['registry' => CompanyData::json($fresh)];
            if ($fresh !== $registry) {
                $patch['verified_until'] = null;
                DB::table('company_cases')->where(['company_id' => $site->id, 'kind' => 'verify', 'state' => 'approved'])
                    ->update(['state' => 'revoked', 'updated_at' => now()]);
            }
            self::touch($site->id, $patch);
        } else {
            if ($step === 4) {
                $input['show_address'] = (bool) ($input['show_address'] ?? false);
                $input['areas'] ??= [];
            }
            if ($step === 3) {
                $input['categories'] ??= [];
            }
            if ($step === 5) {
                $input += array_fill_keys(['phone', 'email', 'website', 'social'], null);
                $this->checkLinks($input);
            }
            if ($step === 9) {
                $input['weekly'] = CompanyHours::intervals($input['weekly'] ?? []);
                $overrides = [];
                foreach ($input['holidays'] ?? [] as $override) {
                    if ($override['day'] ?? false) {
                        $overrides[$override['day']] = $override['hours'] ?? null;
                    }
                }
                $input['holidays'] = CompanyHours::intervals($overrides);
            }
            $data = array_replace(CompanyData::decode($site->draft_data), $input);
            self::touch($site->id, ['draft_data' => CompanyData::json($data)]);
        }
        CompanyData::audit($site->id, $actor, 'edited', ['step' => $step]);
    }

    public function submit(stdClass $site, User $actor): void
    {
        $data = CompanyData::decode($site->draft_data);
        if (! isset($data['name'], $data['description'], $data['category_id'], $data['location_id'])
            || ! isset(CompanyData::categories()[$data['category_id']])) {
            throw ValidationException::withMessages(['profile' => 'Uzupełnij nazwę, opis, kategorię i lokalizację.']);
        }
        DB::table('company_sites')->where('id', $site->id)->update(['submission' => 'pending', 'updated_at' => now()]);
        CompanyData::audit($site->id, $actor, 'submitted', ['version' => $site->draft_version]);
    }

    public function moderate(stdClass $site, User $actor, string $action, int $version, string $reason): void
    {
        if ($action === 'approve') {
            abort_unless($site->submission === 'pending' && (int) $site->draft_version === $version, 409, 'Zgłoszenie ma nowszą wersję.');
            $this->publish($site);
        } else {
            $patch = match ($action) {
                'changes' => ['submission' => 'changes'],
                'suspend' => ['state' => 'suspended'],
                'restore' => ['state' => $site->public_data === null ? 'draft' : 'published'],
                default => throw new \InvalidArgumentException('Unsupported moderation action'),
            };
            DB::table('company_sites')->where('id', $site->id)->update($patch + ['updated_at' => now()]);
        }
        CompanyData::audit($site->id, $actor, 'profile_'.$action, ['version' => $version, 'reason' => $reason]);
        app(Notify::class)->record($site->owner_id, NotificationType::CompanyProfile, 'company:'.$site->id.':'.$action.':'.$version,
            $site->public_id, 'Rozpatrzono wizytówkę firmy');
    }

    private function publish(stdClass $site): void
    {
        $draft = CompanyData::decode($site->draft_data);
        $entryQuery = DB::table('company_entries')->where('company_id', $site->id);
        (clone $entryQuery)->whereNull('removed_at')->update(['public_position' => DB::raw('position'), 'public_data' => DB::raw("CASE WHEN kind='branch' AND COALESCE(JSON_UNQUOTE(JSON_EXTRACT(draft_data, '$.show_address')), 'false') NOT IN ('1', 'true') THEN JSON_REMOVE(draft_data, '$.address', '$.lat', '$.lng') ELSE draft_data END")]);
        (clone $entryQuery)->whereNotNull('removed_at')->update(['public_data' => null]);
        DB::table('company_assets')->where('company_id', $site->id)->whereNull('review_id')->whereNull('removed_at')
            ->update(['published_at' => now(), 'public_label' => DB::raw('label'), 'public_position' => DB::raw('position')]);
        DB::table('company_assets')->where('company_id', $site->id)->whereNull('review_id')->whereNotNull('removed_at')->update(['published_at' => null]);

        $topics = array_values(array_unique([(int) $draft['category_id'], ...array_map('intval', $draft['categories'] ?? [])]));
        $allowed = array_keys(CompanyData::categories());
        if (array_diff($topics, $allowed)) {
            throw ValidationException::withMessages(['profile' => 'Zgłoszenie zawiera kategorię wyłączoną w katalogu.']);
        }
        self::projectLinks($site->id, 'company_topics', 'category_id', $topics);
        self::projectLinks($site->id, 'company_areas', 'location_id', $draft['areas'] ?? []);
        CompanyHours::project($site->id, $draft);
        $location = DB::table('locations')->where('id', $draft['location_id'])->where('is_active', true)->first();
        abort_unless($location !== null, 409, 'Zgłoszenie wskazuje wyłączoną lokalizację.');
        $showAddress = $draft['show_address'] ?? false;
        $lat = $showAddress ? ($draft['lat'] ?? $location->reference_latitude) : $location->reference_latitude;
        $lng = $showAddress ? ($draft['lng'] ?? $location->reference_longitude) : $location->reference_longitude;
        if (! $showAddress) {
            unset($draft['address'], $draft['lat'], $draft['lng']);
        }
        $serviceNames = (clone $entryQuery)->where('kind', 'service')->whereNull('removed_at')->limit(80)->pluck('title')->implode(' ');
        $previousPhone = CompanyData::decode($site->public_data)['phone'] ?? null;
        if ($previousPhone !== ($draft['phone'] ?? null)) {
            DB::table('company_cases')->where(['company_id' => $site->id, 'kind' => 'verify', 'state' => 'approved'])
                ->whereJsonContains('checks', 'phone')->update(['checks' => DB::raw("JSON_REMOVE(checks, JSON_UNQUOTE(JSON_SEARCH(checks, 'one', 'phone')))")]);
        }
        $now = now();
        DB::table('company_sites')->where('id', $site->id)->update(['name' => $draft['name'], 'slug' => self::safeSlug($draft['name']),
            'category_id' => $draft['category_id'], 'location_id' => $draft['location_id'], 'search_text' => SearchText::fold(
                implode(' ', [$draft['description'], $draft['tagline'] ?? '', $draft['specialties'] ?? '', $serviceNames])),
            'lat' => $lat, 'lng' => $lng, 'public_data' => CompanyData::json($draft), 'radius_km' => $draft['radius_km'] ?? null,
            'has_phone' => ! empty($draft['phone']), 'has_website' => ! empty($draft['website']),
            'has_portfolio' => (clone $entryQuery)->where('kind', 'project')->whereNotNull('public_data')->exists(),
            'state' => 'published', 'submission' => 'editing', 'published_at' => $site->published_at ?? $now,
            'published_version' => $site->draft_version, 'updated_at' => $now]);
        if ($site->published_at !== null && $site->published_version !== $site->draft_version) {
            DB::table('company_favorite_updates')->updateOrInsert(['company_id' => $site->id],
                ['revision' => $site->draft_version, 'last_user_id' => 0, 'published_at' => $now]);
        }
    }

    /** @param list<int|string> $ids */
    private static function projectLinks(int $site, string $table, string $field, array $ids): void
    {
        DB::table($table)->where('company_id', $site)->delete();
        if ($ids !== []) {
            DB::table($table)->insert(array_map(static fn ($id) => ['company_id' => $site, $field => $id], $ids));
        }
    }

    /** @param array<string,mixed> $patch */
    public static function touch(int $site, array $patch = []): void
    {
        DB::table('company_sites')->where('id', $site)->increment('draft_version', 1,
            $patch + ['submission' => 'editing', 'updated_at' => now()]);
    }

    /** @param array<string,mixed> $fields */
    private function checkLinks(array $fields): void
    {
        foreach (['website', 'social'] as $name) {
            if (empty($fields[$name])) {
                continue;
            }
            $parts = parse_url($fields[$name]);
            $host = strtolower($parts['host'] ?? '');
            if (isset($parts['user']) || isset($parts['pass']) || $host === ''
                || ($name === 'social' && ! in_array(preg_replace('/^www\./', '', $host), ['facebook.com', 'instagram.com', 'linkedin.com', 'youtube.com', 'tiktok.com'], true))) {
                throw ValidationException::withMessages([$name => 'Podaj publiczny adres strony lub dozwolonego profilu społecznościowego.']);
            }
        }
    }

    private static function safeSlug(string $name): string
    {
        return substr(Str::slug($name) ?: 'firma', 0, 90);
    }
}

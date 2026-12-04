<?php

namespace App\Modules\Companies;

use App\Modules\Users\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use stdClass;

final class CompanyAccess
{
    public const CAPABILITIES = ['profile' => 'Edycja wizytówki', 'listings' => 'Dodawanie ogłoszeń', 'services' => 'Usługi i cenniki',
        'portfolio' => 'Portfolio i zdjęcia', 'inquiries' => 'Zapytania klientów', 'messages' => 'Wiadomości firmowe',
        'reviews' => 'Odpowiedzi na opinie', 'statistics' => 'Statystyki', 'team' => 'Zarządzanie zespołem', 'ownership' => 'Własność i weryfikacja',
        'job_offers' => 'Zlecenia i oferty wykonawcy', 'lead_access' => 'Uprawnienia do kontaktów',
        'ads_read' => 'Odczyt kampanii reklamowych', 'ads_manage' => 'Zarządzanie kampaniami reklamowymi',
        'billing_read' => 'Odczyt rozliczeń', 'billing_purchase' => 'Składanie płatnych zamówień'];

    public const ROLES = [
        'manager' => ['Menedżer', ['profile', 'listings', 'services', 'portfolio', 'inquiries', 'messages', 'reviews', 'statistics', 'job_offers', 'lead_access', 'ads_read', 'ads_manage']],
        'employee' => ['Pracownik', ['listings', 'services', 'job_offers', 'messages']],
        'support' => ['Obsługa klienta', ['inquiries', 'messages', 'reviews']],
        'editor' => ['Redaktor profilu', ['profile', 'services', 'portfolio']],
        'billing' => ['Rozliczenia', ['statistics', 'billing_read', 'billing_purchase', 'ads_read']],
    ];

    /** @return list<string> */
    public static function capabilities(stdClass $site, User $user): array
    {
        if ((int) $site->owner_id === $user->id) {
            return array_keys(self::CAPABILITIES);
        }
        $limit = CompanyPlans::limit($site->id, 'members');
        if ($limit === 0) {
            return [];
        }
        $eligible = DB::table('company_members')->where('company_id', $site->id)->whereNull('revoked_at')
            ->orderBy('joined_at')->orderBy('user_id')->limit($limit)->select('role', 'capabilities', 'user_id');
        $member = DB::query()->fromSub($eligible, 'eligible')->where('user_id', $user->id)->first();
        if (! $member) {
            return [];
        }

        return array_values(array_intersect(self::ROLES[$member->role][1], $member->capabilities === null
            ? array_diff(self::ROLES[$member->role][1], ['job_offers', 'lead_access', 'billing_read', 'billing_purchase', 'ads_read', 'ads_manage', ...($member->role === 'employee' ? ['messages'] : [])])
            : CompanyData::decode($member->capabilities)));
    }

    public static function permitted(stdClass $site, User $user, string $ability): bool
    {
        $capabilities = self::capabilities($site, $user);

        return $ability === 'access' ? $capabilities !== [] : in_array($ability, $capabilities, true);
    }

    public static function site(string $publicId, User $actor, string $ability = 'access', bool $lock = false): stdClass
    {
        $query = DB::table('company_sites')->where('public_id', $publicId);
        $site = ($lock ? $query->lockForUpdate() : $query)->first();
        abort_unless($site && Gate::forUser($actor)->allows('company.resource', [$site, $ability]), 404);

        return $site;
    }

    public static function conflict(int $company, int $user): bool
    {
        return DB::table('company_sites')->where(['id' => $company, 'owner_id' => $user])->exists()
            || DB::table('company_members')->where(['company_id' => $company, 'user_id' => $user])->exists();
    }
}

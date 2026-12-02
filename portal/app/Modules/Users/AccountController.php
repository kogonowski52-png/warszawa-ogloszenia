<?php

namespace App\Modules\Users;

use App\Modules\Identity\Registration;
use App\Modules\Listings\Listing;
use App\Modules\Locations\Location;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class AccountController
{
    public function __construct(private ProfileImages $images) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('account.index', ['user' => $user, 'listingCount' => Listing::publicCatalog()->where('owner_id', $user->id)->count(),
            'sessionsCount' => DB::table('sessions')->where('user_id', $user->id)->where('last_activity', '>=', now()->subMinutes((int) config('session.lifetime'))->timestamp)->count()]);
    }

    public function profile(Request $request): View
    {
        return view('account.profile', ['user' => $request->user()->load('profile'), 'locations' => Location::query()->where('is_active', true)->orderBy('name')->get()]);
    }

    public function saveProfile(Request $request): RedirectResponse
    {
        $fields = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'regex:/\A\+?[0-9]{9,15}\z/D'],
            'location_id' => ['nullable', 'integer', Rule::exists('locations', 'id')->where('is_active', true)],
            'bio' => ['nullable', 'string', 'max:800'],
        ]);
        DB::transaction(function () use ($request, $fields): void {
            $user = $this->lockedOwner($request);
            $user->name = $fields['name'];
            $user->save();
            DB::table('user_profiles')->updateOrInsert(['user_id' => $user->id], [
                'phone' => $fields['phone'] ?? null, 'location_id' => $fields['location_id'] ?? null, 'bio' => $fields['bio'] ?? null,
            ]);
            if (empty($fields['phone']) && self::marketing($user, 'marketing_phone')) {
                Registration::consent($user, 'marketing_phone', false);
            }
        });

        return to_route('account.profile')->with('notice', 'Zapisano profil.');
    }

    public function settings(Request $request): View
    {
        $user = $request->user()->load('profile');

        return view('account.preferences', ['user' => $user,
            'marketingEmail' => self::marketing($user, 'marketing_email'), 'marketingPhone' => self::marketing($user, 'marketing_phone'),
            'history' => DB::table('user_consents')->where('user_id', $user->id)->orderByDesc('id')->simplePaginate(12),
        ]);
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $user = $this->lockedOwner($request);
            DB::table('user_profiles')->updateOrInsert(['user_id' => $user->id], [
                'is_public' => $request->boolean('is_public'), 'show_location' => $request->boolean('show_location'),
                'email_activity' => $request->boolean('email_activity'), 'email_messages' => $request->boolean('email_messages'),
            ]);
            foreach (['marketing_email', 'marketing_phone'] as $kind) {
                $desired = $request->boolean($kind) && ($kind !== 'marketing_phone' || filled($user->profile?->phone));
                if ($desired !== self::marketing($user, $kind)) {
                    Registration::consent($user, $kind, $desired);
                }
            }
        });

        return to_route('account.preferences')->with('notice', 'Zapisano prywatność, powiadomienia i zgody.');
    }

    public function company(Request $request): View
    {
        abort_unless($request->user()->account_type === 'company', 403);

        return view('account.company', ['company' => $request->user()->company]);
    }

    public function saveCompany(Request $request): RedirectResponse
    {
        abort_unless($request->user()->account_type === 'company', 403);
        $fields = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'nip' => ['required', 'string', 'max:18'],
            'regon' => ['nullable', 'regex:/\A([0-9]{9}|[0-9]{14})\z/D'],
            'address' => ['required', 'string', 'max:160'],
            'postal_code' => ['required', 'regex:/\A[0-9]{2}-[0-9]{3}\z/D'],
            'city' => ['required', 'string', 'max:100'],
            'contact_name' => ['required', 'string', 'max:120'],
            'contact_email' => ['required', 'email:rfc', 'max:254'],
            'contact_phone' => ['nullable', 'regex:/\A\+?[0-9]{9,15}\z/D'],
        ]);
        $nip = str_replace([' ', '-'], '', $fields['nip']);
        $weights = [6, 5, 7, 2, 3, 4, 5, 6, 7];
        if (! preg_match('/\A[0-9]{10}\z/D', $nip)
            || count(array_unique(str_split($nip))) === 1
            || array_sum(array_map(static fn (int $digit, int $weight): int => (int) $nip[$digit] * $weight, array_keys($weights), $weights)) % 11 !== (int) $nip[9]) {
            throw ValidationException::withMessages(['nip' => 'Podaj poprawny polski NIP.']);
        }
        $fields['nip'] = $nip;
        try {
            DB::transaction(function () use ($request, $fields): void {
                $user = $this->lockedOwner($request);
                abort_unless($user->account_type === 'company', 403);
                $old = $user->company;
                $fields['verification_status'] = $old && $old->nip === $fields['nip'] && $old->name === $fields['name']
                    && $old->address === $fields['address'] && $old->postal_code === $fields['postal_code'] && $old->city === $fields['city']
                    ? $old->verification_status : 'unverified';
                DB::table('company_profiles')->updateOrInsert(['user_id' => $user->id], $fields);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['nip' => 'Tego NIP nie można przypisać do firmy.']);
        }

        return to_route('account.company')->with('notice', 'Zapisano dane przedsiębiorstwa.');
    }

    public function uploadAvatar(Request $request): RedirectResponse
    {
        return $this->saveImage($request, false);
    }

    public function uploadLogo(Request $request): RedirectResponse
    {
        abort_unless($request->user()->account_type === 'company' && $request->user()->company, 404);

        return $this->saveImage($request, true);
    }

    public function avatar(Request $request): BinaryFileResponse
    {
        return $this->images->display($request->user()->profile?->avatar_key);
    }

    public function logo(Request $request): BinaryFileResponse
    {
        return $this->images->display($request->user()->company?->logo_key);
    }

    public function deleteAvatar(Request $request): RedirectResponse
    {
        $old = DB::transaction(function () use ($request): ?string {
            $user = $this->lockedOwner($request);
            $old = $user->profile?->avatar_key;
            DB::table('user_profiles')->where('user_id', $user->id)->update(['avatar_key' => null]);

            return $old;
        });
        $this->images->remove($old);

        return to_route('account.profile')->with('notice', 'Zdjęcie profilowe zostało usunięte.');
    }

    private function saveImage(Request $request, bool $company): RedirectResponse
    {
        $request->validate(['image' => ['required', 'file', 'max:2048']]);
        $upload = $request->file('image');
        abort_unless($upload instanceof UploadedFile, 422);
        $key = $this->images->store($upload);
        try {
            $old = DB::transaction(function () use ($request, $company, $key): ?string {
                $user = $this->lockedOwner($request);
                if ($company) {
                    abort_unless($user->company !== null, 404);
                    DB::table('company_profiles')->where('user_id', $user->id)->update(['logo_key' => $key]);

                    return $user->company->logo_key;
                }
                $old = $user->profile?->avatar_key;
                DB::table('user_profiles')->updateOrInsert(['user_id' => $user->id], ['avatar_key' => $key]);

                return $old;
            });
        } catch (\Throwable $error) {
            $this->images->remove($key);
            throw $error;
        }
        $this->images->remove($old);

        return to_route($company ? 'account.company' : 'account.profile')->with('notice', 'Zdjęcie zostało zapisane w WebP.');
    }

    private function lockedOwner(Request $request): User
    {
        $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
        abort_unless($user->isAvailable() && $user->auth_version === $request->user()->auth_version, 403);

        return $user;
    }

    private static function marketing(User $user, string $kind): bool
    {
        return (bool) DB::table('user_consents')->where(['user_id' => $user->id, 'kind' => $kind])->orderByDesc('id')->value('granted');
    }
}

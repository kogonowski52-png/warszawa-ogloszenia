<?php

namespace App\Modules\Companies;

use App\Modules\Listings\ListingPrice;
use App\Modules\Users\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use stdClass;

final class CompanyEntries
{
    public const KINDS = ['service' => ['Usługi', 'services', 'services'], 'price' => ['Cennik', 'services', 'prices'],
        'project' => ['Portfolio', 'portfolio', 'portfolio'], 'branch' => ['Oddziały', 'profile', 'branches'],
        'certificate' => ['Certyfikaty', 'profile', null]];

    public const PRICE_MODES = ['quote' => 'Wycena indywidualna', 'fixed' => 'Cena stała', 'from' => 'Od kwoty', 'range' => 'Przedział cenowy',
        'hour' => 'Za godzinę', 'day' => 'Za dzień', 'm2' => 'Za m²', 'piece' => 'Za sztukę'];

    /** @return array<string,mixed> */
    public function fields(Request $request, stdClass $site, string $kind): array
    {
        $base = ['title' => ['required', 'string', 'max:140'], 'description' => ['nullable', 'string', 'max:3500'],
            'position' => ['nullable', 'integer', 'between:0,1000']];
        $category = ['nullable', 'integer', Rule::in(array_keys(CompanyData::categories()))];
        $location = ['nullable', 'integer', Rule::exists('locations', 'id')->where('is_active', true)];
        $services = ['services' => ['nullable', 'list', 'max:12'], 'services.*' => ['ulid', 'distinct', Rule::exists('company_entries', 'public_id')
            ->where('company_id', $site->id)->where('kind', 'service')->whereNull('removed_at')]];
        $price = ['price_mode' => ['nullable', Rule::in(array_keys(self::PRICE_MODES))], 'from' => ['nullable', 'string', 'max:16'], 'to' => ['nullable', 'string', 'max:16'],
            'vat' => ['nullable', 'in:gross,net'], 'surcharge' => ['nullable', 'string', 'max:250']];
        $data = $request->validate($base + match ($kind) {
            'service' => $price + ['category_id' => $category, 'location_id' => $location, 'range' => ['nullable', 'string', 'max:280'],
                'duration' => ['nullable', 'string', 'max:80'], 'availability' => ['nullable', 'string', 'max:160'], 'travel' => ['nullable', 'boolean']],
            'price' => $price + ['group' => ['nullable', 'string', 'max:80'], 'unit' => ['nullable', 'string', 'max:40']],
            'project' => $services + ['category_id' => $category, 'location_id' => $location, 'completed_on' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
                'range' => ['nullable', 'string', 'max:280'], 'duration' => ['nullable', 'string', 'max:80'], 'from' => ['nullable', 'string', 'max:16']],
            'branch' => $services + ['location_id' => ['required', ...array_slice($location, 1)], 'address' => ['nullable', 'string', 'max:160'],
                'show_address' => ['nullable', 'boolean'], 'phone' => ['nullable', 'regex:/\A\+?[0-9]{9,15}\z/'], 'contact' => ['nullable', 'string', 'max:120'],
                'hours_mode' => ['nullable', Rule::in(array_keys(CompanyHours::MODES))],
                'weekly' => ['nullable', 'array:1,2,3,4,5,6,7'], 'weekly.*' => ['nullable', 'string', 'max:55'],
                'lat' => ['nullable', 'required_with:lng', 'numeric', 'between:-90,90'], 'lng' => ['nullable', 'required_with:lat', 'numeric', 'between:-180,180']],
            default => throw new \InvalidArgumentException('Unsupported company entry'),
            'certificate' => ['issuer' => ['nullable', 'string', 'max:180'], 'valid_until' => ['nullable', 'date_format:Y-m-d']],
        });
        if (in_array($kind, ['service', 'price', 'project'], true)) {
            $data = $this->money($data, $kind);
        }
        if ($kind === 'branch') {
            $data['weekly'] = CompanyHours::intervals($data['weekly'] ?? []);
        }

        return $data;
    }

    /** @param array<string,mixed> $fields */
    public function save(stdClass $site, User $actor, string $kind, ?string $publicId, array $fields): void
    {
        $owned = DB::table('company_entries')->where(['company_id' => $site->id, 'kind' => $kind])->whereNull('removed_at');
        $now = now();
        if ($publicId === null) {
            $limitKey = self::KINDS[$kind][2];
            $max = $limitKey ? CompanyPlans::limit($site->id, $limitKey) : 12;
            abort_if((clone $owned)->count() >= $max, 422, 'Limit pozycji w aktualnym pakiecie został osiągnięty.');
            $id = (string) Str::ulid();
        } else {
            abort_unless((clone $owned)->where('public_id', $publicId)->exists(), 404);
            $id = $publicId;
        }
        $record = ['title' => $fields['title'], 'category_id' => $fields['category_id'] ?? null, 'location_id' => $fields['location_id'] ?? null,
            'position' => $fields['position'] ?? 0, 'draft_data' => CompanyData::json($fields), 'updated_at' => $now];
        if ($publicId === null) {
            DB::table('company_entries')->insert(['public_id' => $id, 'company_id' => $site->id, 'kind' => $kind, 'created_at' => $now] + $record);
        } else {
            $owned->where('public_id', $publicId)->update($record);
        }
        CompanyProfiles::touch($site->id);
        CompanyData::audit($site->id, $actor, 'entry_saved', ['kind' => $kind, 'entry' => $id]);
    }

    public function remove(stdClass $site, User $actor, string $kind, string $entry): void
    {
        $record = DB::table('company_entries')->where(['company_id' => $site->id, 'kind' => $kind, 'public_id' => $entry])
            ->whereNull('removed_at')->first(['id']);
        abort_unless($record !== null, 404);
        DB::table('company_entries')->where('id', $record->id)->update(['removed_at' => now(), 'updated_at' => now()]);
        DB::table('company_assets')->where('entry_id', $record->id)->whereNull('removed_at')->update(['removed_at' => now()]);
        CompanyProfiles::touch($site->id);
        CompanyData::audit($site->id, $actor, 'entry_removed', ['kind' => $kind, 'entry' => $entry]);
    }

    /** @param array<string,mixed> $data */
    public static function price(array $data): string
    {
        return ListingPrice::label($data['price_mode'] ?? 'quote', $data['price_grosze'] ?? null, $data['price_to_grosze'] ?? null);
    }

    /** @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    private function money(array $data, string $kind): array
    {
        $from = isset($data['from']) ? ListingPrice::parse($data['from']) : null;
        $to = isset($data['to']) ? ListingPrice::parse($data['to']) : null;
        $mode = $data['price_mode'] ?? 'quote';
        if ((isset($data['from']) && $from === null) || (isset($data['to']) && $to === null) || ($mode !== 'quote' && $from === null)
            || ($mode === 'range' && ($to === null || $to < $from))) {
            throw ValidationException::withMessages(['from' => 'Podaj poprawną kwotę lub rosnący przedział w PLN.']);
        }
        unset($data['from'], $data['to']);
        $data['price_grosze'] = $kind === 'project' || $mode !== 'quote' ? $from : null;
        $data['price_to_grosze'] = $mode === 'range' ? $to : null;

        return $data;
    }
}

<?php

namespace App\Modules\Listings;

use App\Modules\Catalog\CatalogAttributes;
use App\Modules\Catalog\CatalogTree;
use App\Modules\GuestPublications\GuestOwner;
use App\Modules\GuestPublications\GuestSettings;
use App\Modules\Users\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class ListingInput
{
    public const STEPS = [
        1 => 'Rodzaj i kategoria', 2 => 'Dane ogłoszenia', 3 => 'Parametry', 4 => 'Zdjęcia',
        5 => 'Cena', 6 => 'Lokalizacja i kontakt', 7 => 'Podgląd', 8 => 'Wariant publikacji', 9 => 'Wyślij',
    ];

    public function __construct(private CategoryRules $categories) {}

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function rules(int $step, array $data, User|GuestOwner $owner, bool $fresh = false): array
    {
        $category = (int) ($data['category_id'] ?? 0);
        $kind = (string) ($data['kind'] ?? 'other');

        return match ($step) {
            1 => [
                'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
                'kind' => ['required', 'string', Rule::in(array_keys(config('listings.types')))],
            ],
            2 => [
                'title' => ['required', 'string', 'min:8', 'max:160'],
                'description' => ['required', 'string', 'min:40', 'max:10000'],
                'product_condition' => ['nullable', Rule::in(array_keys(config('listings.conditions')))],
            ],
            3 => $this->parameterRules($this->categories->definitions($category, fresh: $fresh)),
            4, 7 => [],
            5 => [
                'price_mode' => ['required', 'string', Rule::in(self::priceModes($kind))],
                'price' => ['nullable', 'string', 'max:32'],
                'price_to' => ['nullable', 'string', 'max:32'],
            ],
            6 => [
                'location_id' => ['required', 'integer', Rule::exists('locations', 'id')->where('is_active', true)->whereIn('kind', CatalogTree::PLACES)],
                'postal_code' => ['nullable', 'regex:/\A[0-9]{2}-[0-9]{3}\z/D'],
                'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
                'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
                'visibility' => ['required', Rule::in(['public', 'unlisted'])],
                'phone_public' => ['nullable', 'boolean'],
                'phone' => ['nullable', 'required_if:phone_public,1', 'regex:/\A\+?[0-9]{9,15}\z/D'],
                'company' => ['nullable', 'boolean', Rule::prohibitedIf(GuestOwner::accountType($owner) !== 'company')],
                ...($owner instanceof GuestOwner ? ['guest_contact_name' => ['required', 'string', 'max:80', 'not_regex:/[@\r\n]/']] : []),
            ],
            8 => ['variant' => ['required', Rule::in(['standard'])]],
            default => throw ValidationException::withMessages(['step' => 'Wybierz dostępny etap kreatora.']),
        };
    }

    /** @return list<string> */
    public static function priceModes(string $kind): array
    {
        return match ($kind) {
            'give' => ['free'],
            'swap' => ['swap'],
            'rent', 'rent_wanted' => ['fixed', 'negotiable', 'from', 'range', 'day', 'month', 'm2', 'quote'],
            'service', 'service_wanted' => ['fixed', 'negotiable', 'from', 'range', 'hour', 'day', 'service', 'quote', 'free'],
            'job', 'job_wanted' => ['fixed', 'negotiable', 'from', 'range', 'hour', 'month', 'quote'],
            default => ['fixed', 'negotiable', 'from', 'range', 'piece', 'quote', 'free'],
        };
    }

    /** @param array<string, mixed> $validated
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function normalize(int $step, array $validated, array $data, User|GuestOwner $owner, bool $fresh = false): array
    {
        if ($step === 1) {
            $id = (int) $validated['category_id'];
            $kind = $validated['kind'];
            $policy = $this->categories->policy($id, $kind, GuestOwner::accountType($owner), $fresh);
            if (! in_array($kind, $policy['allowed'], true)) {
                throw ValidationException::withMessages(['kind' => 'Ten rodzaj ogłoszenia jest niedostępny w wybranej kategorii.']);
            }

            if ($owner instanceof GuestOwner && ! GuestSettings::categoryAllowed($id, 'listings', $fresh)) {
                throw ValidationException::withMessages(['category_id' => 'W tej kategorii publikacja wymaga konta.']);
            }

            return ['category_id' => $id, 'kind' => $kind];
        }
        if ($step === 2) {
            $policy = $this->categories->policy((int) $data['category_id'], $data['kind'], GuestOwner::accountType($owner), $fresh);

            return [
                'title' => trim($validated['title']), 'description' => trim($validated['description']),
                'product_condition' => $policy['condition'] ? ($validated['product_condition'] ?? null) : null,
            ];
        }
        if ($step === 3) {
            $definitions = $this->categories->definitions((int) $data['category_id'], fresh: $fresh);
            $parameters = array_intersect_key(array_diff_key($data['parameters'] ?? [], $definitions),
                $this->categories->definitions((int) $data['category_id'], historical: true, fresh: $fresh));
            $supplied = $validated['parameters'] ?? [];
            foreach ($definitions as $key => $field) {
                $value = $supplied[$key] ?? null;
                $provided = $value !== null && $value !== [] && $value !== '';
                $available = CatalogAttributes::available($field, $supplied);
                $parent = $field['depends_on'] ?? null;
                if ($parent && (($available && $field['required'] && ! $provided) || (! $available && $provided)
                    || ($provided && isset($field['option_parents']) && is_scalar($value)
                        && ($field['option_parents'][$value] ?? null) !== (string) ($supplied[$parent] ?? '')))) {
                    throw ValidationException::withMessages(['parameters.'.$key => 'Sprawdź zależność parametru „'.$field['name'].'”.']);
                }
                if ($available && $provided) {
                    $parameters[$key] = $this->normalizeParameter($key, $field, $value);
                }
            }

            return ['parameters' => $parameters];
        }
        if ($step === 5) {
            $mode = $validated['price_mode'];
            $low = ListingPrice::parse((string) ($validated['price'] ?? ''));
            $high = ListingPrice::parse((string) ($validated['price_to'] ?? ''));
            if (in_array($mode, ['quote', 'free', 'swap'], true)) {
                if (filled($validated['price'] ?? null) || filled($validated['price_to'] ?? null)) {
                    throw ValidationException::withMessages(['price' => 'Wyczyść pola kwoty dla wybranego rodzaju ceny.']);
                }
                $low = $mode === 'free' ? 0 : null;
            } elseif ($low === null || $low <= 0) {
                throw ValidationException::withMessages(['price' => 'Podaj dodatnią kwotę w PLN z najwyżej dwoma miejscami po przecinku.']);
            }
            if ($mode === 'range' ? ($high === null || $high < $low) : filled($validated['price_to'] ?? null)) {
                throw ValidationException::withMessages(['price_to' => 'Druga kwota jest wymagana tylko w zakresie i musi być co najmniej równa pierwszej.']);
            }

            return ['price_mode' => $mode, 'price_grosze' => $low, 'price_to_grosze' => $mode === 'range' ? $high : null];
        }
        if ($step === 6) {
            $company = ! empty($validated['company']);
            if ($company && (! $owner instanceof User || ! $owner->company()->exists())) {
                throw ValidationException::withMessages(['company' => 'Najpierw uzupełnij dane przedsiębiorstwa.']);
            }

            return [
                'location_id' => (int) $validated['location_id'], 'postal_code' => $validated['postal_code'] ?? null,
                'latitude' => isset($validated['latitude']) ? number_format((float) $validated['latitude'], 2, '.', '') : null,
                'longitude' => isset($validated['longitude']) ? number_format((float) $validated['longitude'], 2, '.', '') : null,
                'visibility' => $validated['visibility'], 'company_id' => $company ? $owner->id : null,
                'phone_cipher' => ! empty($validated['phone_public']) ? Crypt::encryptString($validated['phone']) : null,
                ...($owner instanceof GuestOwner ? ['guest_contact_name' => trim($validated['guest_contact_name'])] : []),
            ];
        }

        return $validated;
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function toForm(array $data, bool $fresh = false): array
    {
        $data['phone'] = ! empty($data['phone_cipher']) ? Crypt::decryptString($data['phone_cipher']) : '';
        $data['phone_public'] = $data['phone'] !== '' ? '1' : null;
        $data['company'] = ! empty($data['company_id']) ? '1' : null;
        $data['price'] = in_array($data['price_mode'] ?? '', ['free', 'swap', 'quote'], true)
            ? '' : ListingPrice::input($data['price_grosze'] ?? null);
        $data['price_to'] = ListingPrice::input($data['price_to_grosze'] ?? null);
        foreach ($this->categories->definitions((int) ($data['category_id'] ?? 0)) as $key => $field) {
            if ($field['type'] === 'money' && isset($data['parameters'][$key])) {
                $data['parameters'][$key] = ListingPrice::input((int) $data['parameters'][$key]);
            } elseif ($field['type'] === 'range' && $field['unit'] === 'PLN' && isset($data['parameters'][$key])) {
                $values = $data['parameters'][$key];
                $data['parameters'][$key] = ['from' => ListingPrice::input($values['from']), 'to' => ListingPrice::input($values['to'])];
            }
        }

        return $data;
    }

    /** @param array<string, mixed> $input
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function validate(int $step, array $input, array $data, User|GuestOwner $owner, bool $fresh = false): array
    {
        $validated = Validator::make($input, $this->rules($step, $data, $owner, $fresh))->validate();

        return $this->normalize($step, $validated, $data, $owner, $fresh);
    }

    /** @param array<string, array<string, mixed>> $fields
     * @return array<string, mixed>
     */
    private function parameterRules(array $fields): array
    {
        if ($fields === []) {
            return ['parameters' => ['prohibited']];
        }
        $result = ['parameters' => ['nullable', 'array:'.implode(',', array_keys($fields))]];
        foreach ($fields as $key => $field) {
            $path = 'parameters.'.$key;
            $required = $field['required'] && empty($field['depends_on']) ? 'required' : 'nullable';
            $min = $field['rules']['min'] ?? -1000000;
            $max = $field['rules']['max'] ?? 1000000;
            $options = array_keys($field['options']);
            $specific = match ($field['type']) {
                'text' => ['string', 'max:'.($field['rules']['max'] ?? 160)],
                'integer' => ['integer', 'between:'.$min.','.$max],
                'decimal', 'money' => ['string', 'max:24'],
                'date' => ['date_format:Y-m-d'],
                'boolean' => ['boolean'],
                'select' => [Rule::in($options)],
                'multiple' => ['array', 'max:'.count($options)],
                'range' => ['array:from,to'],
                'unit' => ['array:value,unit'],
                default => ['prohibited'],
            };
            $result[$path] = [$required, ...$specific];
            if ($field['type'] === 'multiple') {
                $result[$path.'.*'] = ['required', 'distinct', Rule::in($options)];
            } elseif ($field['type'] === 'range') {
                $result[$path.'.from'] = ['nullable', 'string', 'max:24'];
                $result[$path.'.to'] = ['nullable', 'string', 'max:24'];
            } elseif ($field['type'] === 'unit') {
                $result[$path.'.value'] = ['nullable', 'string', 'max:24'];
                $result[$path.'.unit'] = ['nullable', Rule::in($options)];
            }
        }

        return $result;
    }

    /** @param array<string, mixed> $field */
    private function normalizeParameter(string $key, array $field, mixed $value): mixed
    {
        $error = static fn () => ValidationException::withMessages(['parameters.'.$key => 'Sprawdź wartość parametru „'.$field['name'].'”.']);
        if ($field['type'] === 'range') {
            if (! filled($value['from'] ?? null) && ! filled($value['to'] ?? null) && ! $field['required']) {
                return null;
            }
            $parse = $field['unit'] === 'PLN' ? ListingPrice::parse(...) : self::decimal(...);
            $from = $parse((string) ($value['from'] ?? ''));
            $to = $parse((string) ($value['to'] ?? ''));
            if ($from === null || $to === null || $from > $to
                || ($field['unit'] === 'PLN' && ($from < ($field['rules']['min'] ?? 0) * 100 || $to > ($field['rules']['max'] ?? 9999999) * 100))) {
                throw $error();
            }

            return ['from' => $from, 'to' => $to];
        }
        if ($field['type'] === 'unit') {
            if (! filled($value['value'] ?? null) && ! filled($value['unit'] ?? null) && ! $field['required']) {
                return null;
            }
            $number = self::decimal((string) ($value['value'] ?? ''));
            if ($number === null || ! isset($field['options'][$value['unit'] ?? ''])) {
                throw $error();
            }

            return ['value' => $number, 'unit' => $value['unit']];
        }
        if ($field['type'] === 'decimal' || $field['type'] === 'money') {
            $number = $field['type'] === 'money' ? ListingPrice::parse($value) : self::decimal($value);
            if ($number === null || $number < ($field['rules']['min'] ?? -1000000000) || $number > ($field['rules']['max'] ?? 1000000000)) {
                throw $error();
            }

            return $number;
        }

        return match ($field['type']) {
            'integer' => (int) $value,
            'boolean' => (bool) $value,
            default => $value,
        };
    }

    private static function decimal(string $value): ?string
    {
        $number = str_replace(',', '.', $value);

        return preg_match('/\A-?[0-9]{1,8}(?:\.[0-9]{1,4})?\z/D', $number) ? $number : null;
    }
}

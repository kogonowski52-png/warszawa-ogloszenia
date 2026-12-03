<?php

namespace App\Modules\Companies;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CompanyProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        $location = Rule::exists('locations', 'id')->where('is_active', true);

        return match ((int) $this->route('step')) {
            1 => ['name' => ['required', 'string', 'max:160'], 'tagline' => ['nullable', 'string', 'max:130']],
            2 => ['legal_form' => ['required', 'in:sole,company,other'], 'krs' => ['nullable', 'regex:/\A[0-9]{10}\z/'], 'regon' => ['nullable', 'regex:/\A(?:[0-9]{9}|[0-9]{14})\z/']],
            3 => ['category_id' => ['required', 'integer', Rule::in(array_keys(CompanyData::categories()))],
                'categories' => ['nullable', 'list', 'max:5'], 'categories.*' => ['integer', 'distinct', Rule::in(array_keys(CompanyData::categories()))],
                'specialties' => ['nullable', 'string', 'max:300']],
            4 => ['location_id' => ['required', 'integer', $location], 'areas' => ['nullable', 'list', 'max:20'], 'areas.*' => ['integer', 'distinct', $location],
                'radius_km' => ['nullable', 'integer', 'min:1', 'max:100'], 'coverage' => ['nullable', 'string', 'max:250'],
                'address' => ['nullable', 'string', 'max:160'], 'show_address' => ['nullable', 'boolean'],
                'lat' => ['nullable', 'required_with:lng', 'numeric', 'between:-90,90'], 'lng' => ['nullable', 'required_with:lat', 'numeric', 'between:-180,180']],
            5 => ['phone' => ['nullable', 'regex:/\A\+?[0-9]{9,15}\z/'], 'email' => ['nullable', 'email:rfc', 'max:254'],
                'website' => ['nullable', 'url:https,http', 'max:350'],
                'social' => ['bail', 'nullable', 'url:https', 'max:350', static function (string $attribute, string $url, \Closure $fail): void {
                    $host = strtolower((string) parse_url($url, PHP_URL_HOST));
                    $host = preg_replace('/\A(?:www\.|m\.)/', '', $host);
                    if (! in_array($host, ['facebook.com', 'instagram.com', 'linkedin.com', 'youtube.com', 'tiktok.com', 'x.com'], true)) {
                        $fail('Podaj link do profilu w obsługiwanym serwisie społecznościowym.');
                    }
                }]],
            7 => ['description' => ['required', 'string', 'min:30', 'max:7000']],
            9 => ['hours_mode' => ['nullable', Rule::in(array_keys(CompanyHours::MODES))], 'weekly' => ['nullable', 'array:1,2,3,4,5,6,7'],
                'weekly.*' => ['nullable', 'string', 'max:55'], 'holidays' => ['nullable', 'list', 'max:12'],
                'holidays.*' => ['array:day,hours'], 'holidays.*.day' => ['nullable', 'required_with:holidays.*.hours', 'date_format:Y-m-d', 'distinct'],
                'holidays.*.hours' => ['nullable', 'string', 'max:55']],
            default => [],
        };
    }
}

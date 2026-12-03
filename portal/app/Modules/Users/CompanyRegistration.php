<?php

namespace App\Modules\Users;

use Illuminate\Validation\ValidationException;

final class CompanyRegistration
{
    /** @return array<string,list<string>> */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'nip' => ['required', 'string', 'max:18'],
            'regon' => ['nullable', 'regex:/\A([0-9]{9}|[0-9]{14})\z/D'],
            'address' => ['required', 'string', 'max:160'],
            'postal_code' => ['required', 'regex:/\A[0-9]{2}-[0-9]{3}\z/D'],
            'city' => ['required', 'string', 'max:100'],
            'contact_name' => ['required', 'string', 'max:120'],
            'contact_email' => ['required', 'email:rfc', 'max:254'],
            'contact_phone' => ['nullable', 'regex:/\A\+?[0-9]{9,15}\z/D'],
        ];
    }

    public static function nip(string $number): string
    {
        $nip = str_replace([' ', '-'], '', $number);
        $weights = [6, 5, 7, 2, 3, 4, 5, 6, 7];
        if (! preg_match('/\A[0-9]{10}\z/D', $nip)
            || count(array_unique(str_split($nip))) === 1
            || array_sum(array_map(static fn (int $digit, int $weight): int => (int) $nip[$digit] * $weight, array_keys($weights), $weights)) % 11 !== (int) $nip[9]) {
            throw ValidationException::withMessages(['nip' => 'Podaj poprawny polski NIP.']);
        }

        return $nip;
    }
}

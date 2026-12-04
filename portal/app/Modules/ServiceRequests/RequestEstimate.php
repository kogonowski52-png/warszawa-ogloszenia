<?php

namespace App\Modules\ServiceRequests;

use App\Modules\Listings\ListingPrice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use stdClass;

final class RequestEstimate
{
    public const GROUPS = ['labor' => 'Robocizna', 'materials' => 'Materiały', 'transport' => 'Transport', 'other' => 'Pozostałe koszty', 'discount' => 'Rabaty'];

    /** @return array<string,mixed> */
    public function parse(Request $request, stdClass $site, bool $submit): array
    {
        $required = $submit ? 'required' : 'nullable';
        $today = now()->setTimezone(config('portal.display_timezone'))->toDateString();
        $data = $request->validate([
            'price_mode' => ['required', Rule::in(array_keys(RequestData::PRICES))],
            'rate' => 'required|in:gross,net', 'amount' => 'nullable|string|max:18', 'amount_to' => 'nullable|string|max:18',
            'scope' => "$required|string|min:12|max:3300", 'materials' => 'nullable|string|max:1200', 'extras' => 'nullable|string|max:1200',
            'terms' => 'nullable|string|max:1200', 'warranty' => 'nullable|string|max:700', 'message' => 'nullable|string|max:1100',
            'duration' => 'nullable|string|max:110', 'start_on' => 'nullable|date_format:Y-m-d|after_or_equal:'.$today,
            'valid_until' => "$required|date_format:Y-m-d|after_or_equal:$today|before_or_equal:".now()->addDays(90)->toDateString(),
            'entries' => 'nullable|array|max:8', 'entries.*' => 'string|size:26|distinct',
            'items' => 'nullable|array|max:24', 'items.*' => 'array:name,description,group,unit,quantity,price,vat',
            'items.*.name' => 'nullable|string|max:100', 'items.*.description' => 'nullable|string|max:280',
            'items.*.group' => ['nullable', Rule::in(array_keys(self::GROUPS))], 'items.*.unit' => 'nullable|string|max:24',
            'items.*.quantity' => ['nullable', 'regex:/\A[0-9]{1,5}(?:[.,][0-9]{1,3})?\z/D'],
            'items.*.price' => 'nullable|string|max:18', 'items.*.vat' => 'nullable|in:23,8,5,0,zw,np',
        ]);
        $items = [];
        $totals = array_fill_keys(array_keys(self::GROUPS), 0);
        foreach ($data['items'] ?? [] as $index => $item) {
            if (empty($item['name']) && empty($item['quantity']) && empty($item['price'])) {
                continue;
            }
            $price = isset($item['price']) ? ListingPrice::parse($item['price']) : null;
            $quantity = self::quantity($item['quantity'] ?? '');
            if (empty($item['name']) || empty($item['unit']) || $price === null || $quantity < 1) {
                throw ValidationException::withMessages(["items.$index.name" => 'Uzupełnij nazwę, jednostkę, dodatnią ilość i prawidłową cenę pozycji.']);
            }
            $group = $item['group'] ?? 'other';
            $value = intdiv($quantity * $price + 500, 1000);
            $totals[$group] += $value;
            $items[] = array_merge($item, ['group' => $group, 'unit_grosze' => $price, 'value' => $value]);
        }
        $total = array_sum($totals) - 2 * $totals['discount'];
        $amount = isset($data['amount']) ? ListingPrice::parse($data['amount']) : null;
        $maximum = isset($data['amount_to']) ? ListingPrice::parse($data['amount_to']) : null;
        if ((isset($data['amount']) && $amount === null) || (isset($data['amount_to']) && $maximum === null)
            || $total < 0 || $total > 999999999 || ($submit && $data['price_mode'] === 'range' && ($maximum === null || $amount === null || $maximum < $amount))) {
            throw ValidationException::withMessages(['amount' => 'Sprawdź kwoty, rabaty lub przedział cenowy.']);
        }
        if ($data['price_mode'] === 'fixed' && $items !== []) {
            if ($amount !== null && $amount !== $total) {
                throw ValidationException::withMessages(['amount' => 'Kwota stała musi odpowiadać sumie kosztorysu.']);
            }
            $amount = $total;
        }
        if ($amount === null && $data['price_mode'] === 'max') {
            $amount = $maximum;
        }
        if ($submit && $amount === null && $data['price_mode'] !== 'quote') {
            throw ValidationException::withMessages(['amount' => 'Wpisz cenę oferty.']);
        }
        if ($data['price_mode'] === 'quote') {
            $amount = null;
        }
        $entryIds = $data['entries'] ?? [];
        $entries = $entryIds === [] ? [] : DB::table('company_entries')->where('company_id', $site->id)->whereIn('public_id', $entryIds)
            ->whereIn('kind', ['project', 'service'])->whereNotNull('public_data')->get(['public_id', 'title', 'kind'])->all();
        abort_unless(count($entries) === count($entryIds), 422);
        unset($data['amount'], $data['amount_to']);
        $data['entries'] = $entries;
        $data['items'] = $items;

        return $data + ['amount_grosze' => $amount, 'maximum_grosze' => $data['price_mode'] === 'range' ? $maximum : $amount,
            'total' => $total, 'totals' => $totals];
    }

    private static function quantity(string $value): int
    {
        [$whole, $fraction] = array_pad(explode('.', str_replace(',', '.', $value), 2), 2, '');

        return ((int) $whole * 1000) + (int) str_pad($fraction, 3, '0', STR_PAD_RIGHT);
    }
}

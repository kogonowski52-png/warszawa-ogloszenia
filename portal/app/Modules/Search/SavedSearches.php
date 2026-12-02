<?php

namespace App\Modules\Search;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class SavedSearches
{
    public const FREQUENCIES = ['off' => 'Wyłączone', 'daily' => 'Codziennie', 'weekly' => 'Co tydzień'];

    public function index(Request $request): View
    {
        /** @var Paginator $items */
        $items = DB::table('saved_searches')->where('user_id', $request->user()->id)->orderByDesc('id')->simplePaginate(12);
        $items->through(static function ($item) {
            $item->filters = json_decode($item->criteria, true, flags: JSON_THROW_ON_ERROR)['values'] ?? [];

            return $item;
        });

        return view('search.saved', ['items' => $items, 'frequencies' => self::FREQUENCIES]);
    }

    public function create(Request $request): RedirectResponse
    {
        [$name,$frequency,$criteria] = $this->input($request);
        DB::transaction(static function () use ($request, $name, $frequency, $criteria): void {
            $owner = $request->user()->id;
            DB::table('users')->where('id', $owner)->lockForUpdate()->first();
            if (DB::table('saved_searches')->where('user_id', $owner)->count() >= 30) {
                throw ValidationException::withMessages(['name' => 'Osiągnięto limit 30 zapisanych wyszukiwań.']);
            }
            DB::table('saved_searches')->insert([
                'user_id' => $owner, 'public_id' => (string) Str::ulid(), 'name' => $name, 'frequency' => $frequency,
                'criteria' => self::serialize($criteria),
                'publication_cursor' => (int) DB::table('listing_publications')->max('id'),
                'next_check_at' => self::next($frequency),
            ]);
        });

        return to_route('search.saved')->with('notice', 'Wyszukiwanie zapisane.');
    }

    public function update(Request $request, string $searchId): RedirectResponse
    {
        [$name,$frequency,$criteria] = $this->input($request, optionalCriteria: true);
        DB::transaction(static function () use ($request, $searchId, $name, $frequency, $criteria): void {
            $query = DB::table('saved_searches')->where(['user_id' => $request->user()->id, 'public_id' => $searchId]);
            $previous = (clone $query)->lockForUpdate()->first();
            abort_unless($previous !== null, 404);
            $changes = ['name' => $name, 'frequency' => $frequency, 'updated_at' => now()];
            if ($criteria !== null || $previous->frequency !== $frequency) {
                $changes['next_check_at'] = self::next($frequency);
                $changes['publication_cursor'] = (int) DB::table('listing_publications')->max('id');
            }
            if ($criteria !== null) {
                $changes['criteria'] = self::serialize($criteria);
            }
            $query->update($changes);
        });

        return to_route('search.saved')->with('notice', 'Ustawienia wyszukiwania zapisane.');
    }

    public function remove(Request $request, string $searchId): RedirectResponse
    {
        abort_unless(DB::table('saved_searches')->where(['public_id' => $searchId, 'user_id' => $request->user()->id])->delete() > 0, 404);

        return to_route('search.saved')->with('notice', 'Wyszukiwanie usunięte.');
    }

    public static function next(string $frequency): ?Carbon
    {
        return match ($frequency) {
            'daily' => now()->addDay(), 'weekly' => now()->addWeek(), default => null,
        };
    }

    /** @param array<string,mixed> $values */
    private static function serialize(array $values): string
    {
        return json_encode(['version' => 1, 'values' => $values], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /** @return array{string,string,array<string,mixed>|null} */
    private function input(Request $request, bool $optionalCriteria = false): array
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'frequency' => ['required', 'in:off,daily,weekly'],
            'criteria' => [$optionalCriteria ? 'nullable' : 'required', 'string', 'max:4096', 'json']]);
        if (empty($data['criteria'])) {
            return [$data['name'], $data['frequency'], null];
        }
        $input = json_decode($data['criteria'], true, flags: JSON_THROW_ON_ERROR);
        if (! is_array($input) || isset($input['lat']) || isset($input['lon'])) {
            throw ValidationException::withMessages(['criteria' => 'Aby zapisać wyszukiwanie w pobliżu, wybierz miejscowość jako punkt odniesienia.']);
        }

        return [$data['name'], $data['frequency'], SearchCriteria::parse($input)->persistent()];
    }
}

<?php

namespace App\Modules\Listings;

use App\Modules\Categories\Category;
use App\Modules\Locations\Location;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ListingTransfer
{
    private const REQUIRED = ['kind', 'category', 'title', 'description', 'price_mode', 'location'];

    private const COLUMNS = ['public_id', 'status', 'kind', 'category', 'title', 'description', 'price_mode', 'price', 'price_to',
        'location', 'parameters', 'published_at', 'expires_at', 'price_grosze'];

    public function __construct(private ListingInput $input, private ListingDrafts $drafts) {}

    public function form(): View
    {
        return view('listing.transfer', ['preview' => null]);
    }

    public function export(Request $request): StreamedResponse
    {
        $format = $request->validate(['format' => ['required', Rule::in(['csv', 'json'])]])['format'];
        $query = Listing::query()->where('owner_id', $request->user()->id)->where('status', '<>', 'deleted')
            ->orderBy('id');

        return response()->streamDownload(function () use ($query, $format): void {
            $file = fopen('php://output', 'w');
            if ($file === false) {
                return;
            }
            if ($format === 'csv') {
                fwrite($file, "\xEF\xBB\xBF");
                fputcsv($file, self::COLUMNS, ',', '"', '');
            } else {
                fwrite($file, '[');
            }
            $categories = Category::query()->pluck('slug', 'id');
            $locations = Location::query()->pluck('slug', 'id');
            $separator = '';
            foreach ($query->lazyById(100) as $listing) {
                $data = $listing->working();
                unset($data['phone_cipher']);
                $form = $this->input->toForm($data);
                $parameters = $data['parameters'] ?? [];
                if ($format === 'csv') {
                    $parameters = empty($form['parameters']) ? '' : json_encode($form['parameters'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                }
                $export = [$listing->public_id, $listing->status, $data['kind'], $categories->get($data['category_id'] ?? 0), $data['title'] ?? '',
                    $data['description'] ?? '', $data['price_mode'] ?? '', $form['price'], $form['price_to'],
                    $locations->get($data['location_id'] ?? 0), $parameters,
                    $listing->published_at?->toAtomString(), $listing->expires_at?->toAtomString(), $data['price_grosze'] ?? null];
                if ($format === 'csv') {
                    fputcsv($file, array_map(self::csvCell(...), $export), ',', '"', '');
                } else {
                    fwrite($file, $separator.json_encode(array_combine(self::COLUMNS, $export), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
                    $separator = ',';
                }
            }
            if ($format === 'json') {
                fwrite($file, ']');
            }
            fclose($file);
        }, 'moje-ogloszenia.'.$format, ['Content-Type' => $format === 'csv' ? 'text/csv; charset=UTF-8' : 'application/json; charset=UTF-8']);
    }

    public function preview(Request $request): View
    {
        $request->validate(['file' => ['required', 'file', 'max:256']]);
        $file = $request->file('file');
        abort_unless($file instanceof UploadedFile, 422);
        $raw = $file->get();
        if (! is_string($raw) || ! mb_check_encoding($raw, 'UTF-8') || str_contains($raw, "\0")) {
            throw ValidationException::withMessages(['file' => 'Wybierz tekstowy plik CSV w UTF-8.']);
        }
        $stream = fopen('php://temp', 'r+');
        abort_if($stream === false, 500);
        fwrite($stream, preg_replace('/\A\xEF\xBB\xBF/', '', $raw) ?? $raw);
        rewind($stream);
        $header = fgetcsv($stream, separator: ',', escape: '');
        if (! is_array($header) || count($header) !== count(array_unique($header)) || array_diff(self::REQUIRED, $header) !== [] || array_diff($header, self::COLUMNS) !== []) {
            fclose($stream);
            throw ValidationException::withMessages(['file' => 'CSV musi zawierać nagłówki podane w instrukcji importu.']);
        }
        $owner = $request->user();
        $categories = Category::query()->where('is_active', true)->pluck('id', 'slug');
        $locations = Location::query()->where('is_active', true)->pluck('id', 'slug');
        $accepted = $issues = $seen = [];
        for ($number = 2; ($cells = fgetcsv($stream, separator: ',', escape: '')) !== false; $number++) {
            if ($number > 101) {
                fclose($stream);
                throw ValidationException::withMessages(['file' => 'Jednorazowy import obsługuje maksymalnie 100 wierszy.']);
            }
            if ($cells === [null]) {
                continue;
            }
            if (count($cells) !== count($header)) {
                $issues[$number] = 'Nieprawidłowa liczba kolumn.';

                continue;
            }
            $line = array_combine($header, array_map(static fn ($value) => filled($value) ? trim($value) : null, $cells));
            try {
                $form = $line + ['visibility' => 'public', 'phone_public' => null];
                $form['category_id'] = $categories->get($line['category']);
                $form['location_id'] = $locations->get($line['location']);
                $form['parameters'] = empty($line['parameters']) ? [] : json_decode($line['parameters'], true, flags: JSON_THROW_ON_ERROR);
                $data = $this->input->validate(1, $form, [], $owner);
                foreach ([2, 3, 5, 6] as $step) {
                    $data += $this->input->validate($step, $form, $data, $owner);
                }
                $hash = hash('sha256', $data['category_id'].'|'.$data['kind'].'|'.Str::lower($data['title']).'|'.$data['description']);
                $exists = Listing::query()->where('owner_id', $owner->id)->where('status', '<>', 'deleted')
                    ->where(fn ($query) => $query->where('creation_key', $hash)->orWhere(fn ($entry) => $entry->where('title', $data['title'])->where('description', $data['description']))
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(draft_data, '$.title')) = ? AND JSON_UNQUOTE(JSON_EXTRACT(draft_data, '$.description')) = ?", [$data['title'], $data['description']]))
                    ->exists();
                if (isset($seen[$hash]) || $exists) {
                    $issues[$number] = 'Znaleziono duplikat.';

                    continue;
                }
                $seen[$hash] = true;
                $accepted[] = ['line' => $number, 'data' => $data, 'key' => $hash];
            } catch (ValidationException $error) {
                $issues[$number] = collect($error->errors())->flatten()->first() ?: 'Sprawdź dane w wierszu.';
            } catch (\JsonException) {
                $issues[$number] = 'Parametry muszą być poprawnym JSON.';
            }
        }
        fclose($stream);
        $id = (string) Str::ulid();
        if ($accepted !== []) {
            DB::table('listing_imports')->insert(['public_id' => $id, 'user_id' => $owner->id,
                'contents' => json_encode($accepted, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'created_at' => now()]);
        }

        return view('listing.transfer', ['preview' => compact('accepted', 'issues', 'id')]);
    }

    public function import(Request $request, string $batch): RedirectResponse
    {
        $owner = $request->user();
        $result = DB::transaction(function () use ($owner, $batch): array {
            $row = DB::table('listing_imports')->where(['public_id' => $batch, 'user_id' => $owner->id])
                ->where('created_at', '>=', now()->subDay())->lockForUpdate()->first();
            abort_unless($row !== null, 404);
            $entries = json_decode($row->contents, true, flags: JSON_THROW_ON_ERROR);
            $slice = array_slice($entries, (int) $row->processed, 20);
            foreach ($slice as $entry) {
                $this->drafts->create($owner, $entry['data'], $entry['key'], 4);
            }
            $done = $row->processed + count($slice);
            DB::table('listing_imports')->where('public_id', $batch)->update([
                'processed' => $done, 'finished_at' => $done === count($entries) ? now() : null,
            ]);

            return [$done, count($entries)];
        }, 3);

        return to_route('listings.transfer')->with('notice', 'Przetworzono '.$result[0].' z '.$result[1].' sprawdzonych wierszy.')
            ->with('import_continue', $result[0] < $result[1] ? $batch : null);
    }

    public static function csvCell(mixed $value): string
    {
        $text = (string) $value;

        return preg_match('/\A(?:[\t\r\n]|[\p{Z}\s\x{FEFF}]*[=+@-])/u', $text) ? "'".$text : $text;
    }
}

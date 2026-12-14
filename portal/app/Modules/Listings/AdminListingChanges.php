<?php

namespace App\Modules\Listings;

use App\Modules\Administration\AdminAudit;
use App\Modules\Catalog\CatalogTree;
use App\Modules\Categories\Category;
use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use stdClass;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class AdminListingChanges
{
    private const SIZE = 8;

    public function __construct(private CategoryTransfer $transfers, private PaidListingControl $control) {}

    public function visibility(Request $request, Listing $listing): RedirectResponse
    {
        $input = $request->validate(['action' => ['required', Rule::in(array_keys(PaidListingControl::ACTIONS))],
            'reason' => 'required|string|min:8|max:500', 'version' => 'required|size:64|alpha_num', 'confirm' => 'accepted',
            'destination_location' => ['nullable', 'required_if:action,location', 'prohibited_unless:action,location', 'integer',
                Rule::exists('locations', 'id')->where('is_active', true)->whereIn('kind', CatalogTree::PLACES)]]);
        $this->control->change($listing, $request->user(), $input['action'], $input['reason'], $input['version'], $input['destination_location'] ?? null);

        return to_route('admin.listings.show', $listing->public_id)->with('notice', 'Zapisano decyzję o widoczności i kwalifikacji oferty.');
    }

    public function preview(Request $request): RedirectResponse
    {
        $input = $request->validate(['listing_ids' => 'nullable|array|max:200', 'listing_ids.*' => 'required|ulid|distinct',
            'additional' => 'nullable|string|max:5600', 'destination' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'mapping' => 'nullable|string|max:1500', 'reason' => 'required|string|min:8|max:500']);
        $additional = preg_split('/[\s,]+/', trim($input['additional'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $keys = array_values(array_unique(array_map(strtoupper(...), [...($input['listing_ids'] ?? []), ...$additional])));
        if ($keys === [] || count($keys) > 200 || array_filter($keys, fn ($key) => ! Str::isUlid($key))) {
            throw ValidationException::withMessages(['listing_ids' => 'Wybierz od 1 do 200 ofert z poprawnymi identyfikatorami.']);
        }
        $map = $this->fieldMap($input['mapping'] ?? '');
        /** @var User $actor */
        $actor = $request->user();
        $destination = (int) $input['destination'];
        $key = (string) Str::ulid();
        $listings = Listing::query()->whereIn('public_id', $keys)->with('owner')->orderBy('owner_id')->orderBy('id')->get()->keyBy('public_id');
        $rows = [];
        foreach ($listings as $publicId => $listing) {
            $rows[] = $this->row($listing, $actor, $destination, $map);
        }
        foreach (array_diff($keys, $listings->keys()->all()) as $publicId) {
            $rows[] = ['listing_key' => $publicId, 'version' => null, 'status' => 'skipped', 'result' => 'Ogłoszenie jest niedostępne.'];
        }
        DB::transaction(static function () use ($key, $input, $destination, $map, $actor, $rows): void {
            $id = DB::table('listing_admin_batches')->insertGetId(['public_id' => $key, 'actor_id' => $actor->id, 'auth_version' => $actor->auth_version,
                'destination_id' => $destination, 'reason' => $input['reason'], 'field_map' => json_encode($map, JSON_THROW_ON_ERROR),
                'created_at' => now(), 'expires_at' => now()->addMinutes(30)]);
            DB::table('listing_admin_batch_rows')->insert(array_map(fn ($row) => $row + ['batch_id' => $id], $rows));
        }, 3);

        return to_route('admin.listings.category.show', $key);
    }

    public function show(Request $request, string $batch): View
    {
        $plan = $this->owned($request, $batch)->firstOrFail();
        $rows = DB::table('listing_admin_batch_rows as r')->leftJoin('listings as l', 'l.public_id', '=', 'r.listing_key')
            ->where('r.batch_id', $plan->id)->orderBy('r.id')->simplePaginate(25, ['r.*', 'l.title']);
        $destination = Category::query()->findOrFail($plan->destination_id);
        $counts = self::counts($plan->id);
        $mapping = json_decode($plan->field_map, true, flags: JSON_THROW_ON_ERROR);

        return view('admin.listings.category-transfer', compact('plan', 'rows', 'destination', 'counts', 'mapping'));
    }

    public function run(Request $request, string $batch): RedirectResponse
    {
        $request->validate(['confirm' => 'accepted']);
        /** @var User $actor */
        $actor = $request->user();
        $plan = DB::transaction(function () use ($request, $batch): stdClass {
            $query = $this->owned($request, $batch);
            $plan = (clone $query)->lockForUpdate()->firstOrFail();
            abort_if($plan->expires_at <= now()->format('Y-m-d H:i:s.u'), 409, 'Podgląd wygasł. Przygotuj nową operację dla pominiętych ofert.');
            if ($plan->confirmed_at === null) {
                $query->update(['confirmed_at' => now()]);
            }

            return $plan;
        }, 3);
        $rows = DB::table('listing_admin_batch_rows')->where(['batch_id' => $plan->id, 'status' => 'pending'])
            ->orderBy('id')->limit(self::SIZE)->pluck('id');
        $deadline = hrtime(true) + 4_000_000_000;
        foreach ($rows as $id) {
            if (hrtime(true) >= $deadline) {
                break;
            }
            $this->process($plan, $actor, $id);
        }
        DB::transaction(static function () use ($plan, $actor): void {
            $query = DB::table('listing_admin_batches')->where('id', $plan->id);
            $current = (clone $query)->lockForUpdate()->firstOrFail();
            $counts = self::counts($plan->id);
            if ($current->finished_at === null && ! ($counts['pending'] ?? 0)) {
                $query->update(['finished_at' => now()]);
                AdminAudit::record($actor, 'listing.category.batch', 'listing-batch', $plan->public_id,
                    ['success' => $counts['success'] ?? 0, 'skipped' => $counts['skipped'] ?? 0, 'failed' => $counts['failed'] ?? 0], $plan->reason, $plan->public_id);
            }
        }, 3);

        return to_route('admin.listings.category.show', $batch)->with('notice', 'Zapisano raport partii.');
    }

    public function export(Request $request, string $batch): StreamedResponse
    {
        $plan = $this->owned($request, $batch)->firstOrFail();

        return response()->streamDownload(static function () use ($plan): void {
            $file = fopen('php://output', 'w');
            if ($file === false) {
                return;
            }
            fputcsv($file, ['Identyfikator ogłoszenia', 'Stan', 'Wynik'], ';', escape: '');
            foreach (DB::table('listing_admin_batch_rows')->where('batch_id', $plan->id)->orderBy('id')->cursor() as $row) {
                fputcsv($file, array_map(ListingTransfer::csvCell(...), [$row->listing_key, $row->status, $row->result]), ';', escape: '');
            }
            fclose($file);
        }, 'przeniesienie-'.$batch.'.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    public static function prune(): void
    {
        DB::table('listing_admin_batches')->where('expires_at', '<', now()->subDays(30))->orderBy('expires_at')->limit(10)->delete();
        DB::table('listing_admin_quota_moves')->where('created_at', '<', now()->subDays(95))
            ->where('expires_at', '<', now())->limit(100)->delete();
    }

    /** @param array<string,string> $map
     * @return array{listing_key:string,version:?string,status:string,result:string}
     */
    private function row(Listing $listing, User $actor, int $destination, array $map): array
    {
        try {
            abort_if($listing->owner === null, 404);
            PaidListingControl::actor($actor, $listing);
            $plan = $this->transfers->preview($listing, $listing->owner, $destination, $map);

            return ['listing_key' => $listing->public_id, 'version' => $plan['version'], 'status' => 'pending', 'result' => $plan['message']];
        } catch (ValidationException $error) {
            $reason = $this->message($error);
        } catch (HttpExceptionInterface $error) {
            $reason = 'Brak uprawnienia do zmiany ogłoszenia.';
        }

        return ['listing_key' => $listing->public_id, 'version' => null, 'status' => 'skipped', 'result' => $reason];
    }

    private function process(stdClass $plan, User $actor, int $id): void
    {
        $query = DB::table('listing_admin_batch_rows')->where(['id' => $id, 'status' => 'pending']);
        try {
            DB::transaction(function () use ($query, $actor, $plan): void {
                $row = (clone $query)->lockForUpdate()->first();
                if ($row === null) {
                    return;
                }
                abort_if($plan->expires_at <= now()->format('Y-m-d H:i:s.u'), 409);
                DB::table('catalog_settings')->where('id', 1)->sharedLock()->firstOrFail(['id']);
                $listing = Listing::query()->where('public_id', $row->listing_key)->first();
                if ($listing === null) {
                    PaidListingControl::deny('Ogłoszenie przestało być dostępne.');
                }
                ListingLocks::change($listing, null, function (Listing $current, User $owner) use ($query, $actor, $row, $plan): void {
                    PaidListingControl::actor($actor, $current);
                    $result = $this->transfers->preview($current, $owner, $plan->destination_id, json_decode($plan->field_map, true, flags: JSON_THROW_ON_ERROR));
                    if (! hash_equals($result['version'], $row->version)) {
                        PaidListingControl::deny('Rekord, reguły lub kwalifikacja zmieniły się po podglądzie.');
                    }
                    $this->transfers->apply($current, $actor, $result, $plan->reason, $plan->public_id);
                    $query->update(['status' => 'success', 'result' => 'Zastosowano. '.$result['message']]);
                });
            }, 3);
        } catch (ValidationException $error) {
            $query->update(['status' => 'skipped', 'result' => $this->message($error)]);
        } catch (HttpExceptionInterface $error) {
            $query->update(['status' => 'skipped', 'result' => 'Dostęp lub ważność podglądu uległy zmianie.']);
        } catch (\Exception $error) {
            report($error);
            $query->update(['status' => 'failed', 'result' => 'Zapis wycofano. Spróbuj z nowym podglądem tej oferty.']);
        }
    }

    private function message(ValidationException $error): string
    {
        return Str::limit((string) collect($error->errors())->flatten()->first(), 490);
    }

    /** @return array<string,string> */
    private function fieldMap(string $input): array
    {
        $map = [];
        foreach (preg_split('/\R/', trim($input), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $line) {
            if (! preg_match('/\A\s*([a-z0-9_]{1,48})\s*=\s*([a-z0-9_]{1,48})\s*\z/', $line, $match) || isset($map[$match[1]])) {
                throw ValidationException::withMessages(['mapping' => 'Podaj unikalne pary pole_docelowe=pole_źródłowe, po jednej w wierszu.']);
            }
            $map[$match[1]] = $match[2];
        }

        return $map;
    }

    private function owned(Request $request, string $batch): Builder
    {
        $actor = $request->user();

        return DB::table('listing_admin_batches')->where(['public_id' => $batch, 'actor_id' => $actor->id, 'auth_version' => $actor->auth_version]);
    }

    /** @return array<string,int> */
    private static function counts(int $id): array
    {
        return DB::table('listing_admin_batch_rows')->where('batch_id', $id)->selectRaw('status, count(*) as amount')
            ->groupBy('status')->pluck('amount', 'status')->all();
    }
}

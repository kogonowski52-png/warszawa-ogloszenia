<?php

namespace App\Modules\Catalog;

use App\Modules\Administration\AdminAudit;
use App\Modules\Search\SearchText;
use App\Modules\Users\ProfileImages;
use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class CatalogAdministration
{
    public function __construct(private CatalogTree $tree, private CatalogEditor $editor) {}

    public function index(Request $request, string $surface): View
    {
        $table = $this->authorize($surface);
        $data = $request->validate(['parent' => ['nullable', 'integer', 'exists:'.$table.',id'],
            'edit' => ['nullable', 'integer', 'exists:'.$table.',id'], 'q' => ['nullable', 'string', 'max:80'], 'duplicates' => ['nullable', 'in:1']]);
        $nodes = $this->tree->nodes($surface);
        $parent = isset($data['parent']) ? $nodes->get((int) $data['parent']) : null;
        $matches = isset($data['q']) ? $nodes->filter(static fn ($row) => str_contains(mb_strtolower($row->name), mb_strtolower($data['q'])))->take(80)
            : $nodes->where('parent_id', $parent?->id);
        if ($surface === 'location' && isset($data['duplicates'])) {
            $matches = $nodes->filter(static fn ($row) => in_array($row->kind, CatalogTree::PLACES, true))
                ->groupBy(static fn ($row) => SearchText::fold($row->name))->filter(static fn ($group) => $group->count() > 1)
                ->flatten(1)->take(80);
        }
        $item = isset($data['edit']) ? $nodes->get((int) $data['edit']) : null;
        $related = $surface === 'category' && $item ? DB::table('category_connections')->where('category_id', $item->id)->pluck('related_id')->all() : [];
        $trail = $parent ? $this->tree->path($surface, $parent->id) : [];
        $children = $nodes->countBy('parent_id');

        return view('admin.catalog.tree', compact('surface', 'nodes', 'parent', 'matches', 'item', 'related', 'trail', 'children', 'data'));
    }

    public function store(Request $request, string $surface, ProfileImages $images): RedirectResponse|View
    {
        $table = $this->authorize($surface);
        $apply = $request->boolean('apply');
        $confirmation = $request->session()->get('catalog.category.plan');
        if ($apply && ($surface !== 'category' || ! is_array($confirmation) || $confirmation['id'] !== $request->input('plan')
            || $confirmation['expires'] < now()->timestamp)) {
            throw ValidationException::withMessages(['category' => 'Podgląd zmienił się lub wygasł. Sprawdź skutki ponownie.']);
        }
        $values = $this->validated($apply ? $confirmation['values'] + ['image' => $request->file('image')] : $request->all(), $surface, $table);
        $category = $surface === 'category' && isset($values['id'])
            ? DB::table('categories')->where('id', (int) $values['id'])->first() : null;
        if ($category !== null && ! $apply) {
            $branch = $this->tree->descendants('category', $category->id, active: false);
            $numberOfListings = DB::table('listings')->whereIn('category_id', $branch)->count();
            if ($numberOfListings > 0) {
                $plan = (string) Str::uuid();
                $requested = array_diff_key($values, ['image' => true]);
                $request->session()->put('catalog.category.plan', [
                    'id' => $plan, 'values' => $requested, 'current' => hash('sha256', json_encode($category, JSON_THROW_ON_ERROR)),
                    'expires' => now()->addMinutes(10)->timestamp,
                ]);

                return view('admin.catalog.impact', compact('category', 'requested', 'numberOfListings', 'plan'));
            }
        }
        $file = $request->file('image');
        $new = $file instanceof UploadedFile && $surface === 'category' ? $images->store($file) : null;
        $previous = isset($values['id']) && $surface === 'category' ? DB::table('categories')->where('id', $values['id'])->value('image_key') : null;
        try {
            $id = $this->editor->save($surface, $values, $request->user(), $new, $apply ? $confirmation['current'] : null);
        } catch (\Throwable $error) {
            $images->remove($new);
            throw $error;
        }
        if ($new !== null) {
            $images->remove($previous);
        }
        $request->session()->forget('catalog.category.plan');

        return to_route('admin.catalog.tree', ['surface' => $surface, 'parent' => $values['parent_id'] ?? null, 'edit' => $id])
            ->with('notice', 'Węzeł katalogu zapisany.');
    }

    public function order(Request $request, string $surface): RedirectResponse
    {
        $this->authorize($surface);
        $data = $request->validate(['parent_id' => ['nullable', 'integer'], 'order' => ['required', 'array', 'min:1', 'max:150'],
            'order.*' => ['required', 'integer', 'distinct']]);
        $this->editor->reorder($surface, isset($data['parent_id']) ? (int) $data['parent_id'] : null, array_map('intval', $data['order']), $request->user());

        return to_route('admin.catalog.tree', ['surface' => $surface, 'parent' => $data['parent_id'] ?? null])->with('notice', 'Kolejność zapisana.');
    }

    public function merge(Request $request): RedirectResponse
    {
        Gate::authorize('catalog.locations');
        $data = $request->validate(['source' => ['required', 'integer', 'exists:locations,id'],
            'destination' => ['required', 'integer', 'different:source', 'exists:locations,id'], 'confirm' => ['accepted']]);
        $this->editor->mergeLocation((int) $data['source'], (int) $data['destination'], $request->user());

        return to_route('admin.catalog.tree', ['surface' => 'location', 'edit' => $data['destination']])->with('notice', 'Lokacje połączone. Dawny adres przekierowuje do celu.');
    }

    public function export(): StreamedResponse
    {
        Gate::authorize('catalog.locations');

        return response()->streamDownload(static function (): void {
            $separator = '[';
            foreach (DB::table('locations')->orderBy('id')->lazyById(100) as $row) {
                $record = (array) $row;
                $record['state'] = $row->is_active ? 'active' : ($row->archived_at ? 'archived' : 'disabled');
                $record['aliases'] = json_decode($row->aliases ?? '[]', true);
                $record['postal_codes'] = json_decode($row->postal_codes ?? '[]', true);
                echo $separator.json_encode($record, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                $separator = ',';
            }
            echo $separator === '[' ? '[]' : ']';
        }, 'lokalizacje.json', ['Content-Type' => 'application/json; charset=utf-8']);
    }

    public function importForm(): View
    {
        Gate::authorize('catalog.locations');

        return view('admin.catalog.exchange', ['rows' => null]);
    }

    public function import(Request $request): View|RedirectResponse
    {
        Gate::authorize('catalog.locations');
        $data = $request->validate(['contents' => ['required', 'string', 'max:65000'], 'mode' => ['required', 'in:preview,apply'],
            'format' => 'nullable|in:json,csv']);
        $format = $data['format'] ?? 'json';
        $list = $format === 'csv' ? $this->csvRows($data['contents']) : json_decode($data['contents'], true);
        if (! is_array($list) || ! array_is_list($list) || $list === [] || count($list) > 40) {
            throw ValidationException::withMessages(['contents' => 'Prześlij tablicę od 1 do 40 lokalizacji.']);
        }
        $rows = $seen = [];
        foreach ($list as $index => $record) {
            if (! is_array($record)) {
                throw ValidationException::withMessages(['contents' => 'Wiersz importu musi mieć postać obiektu JSON.']);
            }
            try {
                $row = $this->validated($record, 'location', 'locations');
            } catch (ValidationException $error) {
                throw ValidationException::withMessages($error->errors() + ['contents' => 'Sprawdź pozycję '.($index + 1).' pliku.']);
            }
            if (isset($seen[$row['slug']])) {
                throw ValidationException::withMessages(['contents' => 'Powtarzający się slug w partii: '.$row['slug']]);
            }
            $seen[$row['slug']] = true;
            $id = DB::table('locations')->where('slug', $row['slug'])->value('id');
            if ($id && (int) $id !== (int) ($row['id'] ?? 0)) {
                throw ValidationException::withMessages(['contents' => 'Podaj właściwe ID istniejącej lokalizacji w pozycji '.($index + 1).'.']);
            }
            $rows[] = $row;
        }
        $digest = hash('sha256', $format.'|'.$data['contents']);
        if ($data['mode'] === 'preview') {
            $request->session()->put('catalog.location.import', ['digest' => $digest, 'expires' => now()->addMinutes(10)->timestamp]);

            return view('admin.catalog.exchange', ['rows' => $rows, 'contents' => $data['contents'], 'format' => $format]);
        }
        $request->validate(['confirm' => ['accepted']]);
        $plan = $request->session()->get('catalog.location.import');
        if (($plan['digest'] ?? null) !== $digest || ($plan['expires'] ?? 0) < now()->timestamp) {
            throw ValidationException::withMessages(['contents' => 'Sprawdź aktualną partię w podglądzie przed zapisem.']);
        }
        /** @var User $actor */
        $actor = $request->user();
        DB::transaction(function () use ($rows, $actor): void {
            foreach ($rows as $row) {
                $id = DB::table('locations')->where('slug', $row['slug'])->value('id');
                if ($id && ! isset($row['id'])) {
                    throw ValidationException::withMessages(['contents' => 'Podaj ID istniejącej lokalizacji, aby jawnie ją zaktualizować.']);
                }
                $this->editor->save('location', $row, $actor);
            }
            AdminAudit::record($actor, 'catalog.location.import', 'location', 'batch', ['count' => count($rows)]);
        });
        $request->session()->forget('catalog.location.import');

        return to_route('admin.catalog.tree', ['surface' => 'location'])->with('notice', 'Partia lokalizacji zapisana.');
    }

    /** @return list<array<string,mixed>> */
    private function csvRows(string $contents): array
    {
        $stream = fopen('php://temp', 'w+b');
        throw_if($stream === false, \RuntimeException::class, 'Nie otwarto danych importu.');
        try {
            fwrite($stream, str_starts_with($contents, "\xef\xbb\xbf") ? substr($contents, 3) : $contents);
            rewind($stream);
            $headers = fgetcsv($stream, separator: ';', escape: '') ?: [];
            $required = ['name', 'slug', 'kind', 'state', 'sort_order'];
            $allowed = [...$required, 'id', 'parent_id', 'seo_title', 'seo_description', 'seo_indexable', 'popular',
                'reference_latitude', 'reference_longitude', 'registry_id', 'source', 'aliases', 'postal_codes'];
            if (array_diff($required, $headers) !== [] || array_diff($headers, $allowed) !== [] || count(array_unique($headers)) !== count($headers)) {
                throw ValidationException::withMessages(['contents' => 'CSV z separatorem średnikowym musi zawierać poprawne, niepowtarzające się nazwy kolumn.']);
            }
            $rows = [];
            while (($fields = fgetcsv($stream, separator: ';', escape: '')) !== false) {
                if ($fields === [null]) {
                    continue;
                }
                if (count($fields) !== count($headers) || count($rows) >= 40) {
                    throw ValidationException::withMessages(['contents' => 'Nieprawidłowa długość wiersza lub zbyt duża partia w pozycji '.(count($rows) + 1).'.']);
                }
                $row = array_combine($headers, array_map(static fn (?string $value): ?string => trim($value ?? '') === '' ? null : trim($value), $fields));
                foreach (['aliases', 'postal_codes'] as $name) {
                    if (isset($row[$name])) {
                        $row[$name] = array_map(trim(...), explode('|', $row[$name]));
                    }
                }
                $rows[] = $row;
            }

            return $rows;
        } finally {
            fclose($stream);
        }
    }

    private function authorize(string $surface): string
    {
        $table = CatalogTree::table($surface);
        Gate::authorize($surface === 'category' ? 'catalog.categories' : 'catalog.locations');

        return $table;
    }

    /** @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    private function validated(array $input, string $surface, string $table): array
    {
        $data = Validator::make($input, [
            'id' => ['nullable', 'integer', 'exists:'.$table.',id'],
            'parent_id' => ['nullable', 'integer', 'exists:'.$table.',id'],
            'name' => ['required', 'string', 'max:120'], 'slug' => ['required', 'string', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/D', 'max:100'],
            'state' => ['required', 'in:active,disabled,archived'], 'sort_order' => ['required', 'integer', 'between:0,100000'],
            'seo_title' => ['nullable', 'string', 'max:160'], 'seo_description' => ['nullable', 'string', 'max:250'],
            'seo_indexable' => ['nullable', 'boolean'],
            ...($surface === 'category' ? [
                'icon' => ['required', Rule::in(CatalogEditor::ICONS)], 'description' => ['nullable', 'string', 'max:1500'],
                'ad_policy' => ['required', 'in:allowed,restricted,disabled'], 'image' => ['nullable', 'file', 'max:2048'],
                'show_popular' => ['nullable', 'boolean'], 'show_locations' => ['nullable', 'boolean'],
                'related' => ['nullable', 'array', 'max:13'], 'related.*' => ['nullable', 'integer', 'exists:categories,id', 'distinct'],
            ] : [
                'kind' => ['required', Rule::in(CatalogEditor::LOCATION_TYPES)], 'popular' => ['nullable', 'boolean'],
                'reference_latitude' => ['nullable', 'required_with:reference_longitude', 'numeric', 'between:-90,90'],
                'reference_longitude' => ['nullable', 'required_with:reference_latitude', 'numeric', 'between:-180,180'],
                'registry_id' => ['nullable', 'regex:/\A[A-Z0-9:.-]{1,24}\z/D'], 'source' => ['nullable', 'required_with:reference_latitude', 'string', 'max:120'],
                'aliases' => ['nullable', 'array', 'max:10'], 'aliases.*' => ['nullable', 'string', 'max:100'],
                'postal_codes' => ['nullable', 'array', 'max:10'], 'postal_codes.*' => ['nullable', 'regex:/\A[0-9]{2}-[0-9]{3}\z/D'],
            ]),
        ])->validate();
        foreach (['related', 'aliases', 'postal_codes'] as $name) {
            if (isset($data[$name])) {
                $data[$name] = array_values(array_filter($data[$name]));
            }
        }
        if (isset($data['related'])) {
            $data['related'] = array_map('intval', $data['related']);
        }

        return $data;
    }
}

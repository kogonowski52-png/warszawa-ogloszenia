<?php

namespace App\Modules\Catalog;

use App\Modules\Search\SearchText;
use App\Modules\Users\ProfileImages;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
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

    public function store(Request $request, string $surface, ProfileImages $images): RedirectResponse
    {
        $table = $this->authorize($surface);
        $values = $this->validated($request->all(), $surface, $table);
        $file = $request->file('image');
        $new = $file instanceof UploadedFile && $surface === 'category' ? $images->store($file) : null;
        $previous = isset($values['id']) && $surface === 'category' ? DB::table('categories')->where('id', $values['id'])->value('image_key') : null;
        try {
            $id = $this->editor->save($surface, $values, $request->user(), $new);
        } catch (\Throwable $error) {
            $images->remove($new);
            throw $error;
        }
        if ($new !== null) {
            $images->remove($previous);
        }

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
        $data = $request->validate(['contents' => ['required', 'string', 'json', 'max:65000'], 'mode' => ['required', 'in:preview,apply']]);
        $list = json_decode($data['contents'], true, flags: JSON_THROW_ON_ERROR);
        if (! is_array($list) || ! array_is_list($list) || $list === [] || count($list) > 40) {
            throw ValidationException::withMessages(['contents' => 'Prześlij tablicę od 1 do 40 lokalizacji.']);
        }
        $rows = $seen = [];
        foreach ($list as $record) {
            if (! is_array($record)) {
                throw ValidationException::withMessages(['contents' => 'Wiersz importu musi mieć postać obiektu JSON.']);
            }
            $row = $this->validated($record, 'location', 'locations');
            if (isset($seen[$row['slug']])) {
                throw ValidationException::withMessages(['contents' => 'Powtarzający się slug w partii: '.$row['slug']]);
            }
            $seen[$row['slug']] = true;
            $rows[] = $row;
        }
        if ($data['mode'] === 'preview') {
            return view('admin.catalog.exchange', ['rows' => $rows, 'contents' => $data['contents']]);
        }
        $request->validate(['confirm' => ['accepted']]);
        DB::transaction(function () use ($rows, $request): void {
            foreach ($rows as $row) {
                $id = DB::table('locations')->where('slug', $row['slug'])->value('id');
                if ($id && ! isset($row['id'])) {
                    throw ValidationException::withMessages(['contents' => 'Podaj ID istniejącej lokalizacji, aby jawnie ją zaktualizować.']);
                }
                $this->editor->save('location', $row, $request->user());
            }
        });

        return to_route('admin.catalog.tree', ['surface' => 'location'])->with('notice', 'Partia lokalizacji zapisana.');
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

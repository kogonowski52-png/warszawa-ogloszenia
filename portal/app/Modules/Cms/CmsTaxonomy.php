<?php

namespace App\Modules\Cms;

use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class CmsTaxonomy
{
    public const GROUPS = ['kategorie' => ['cms_categories', 'Kategorie redakcyjne'],
        'tagi' => ['cms_tags', 'Tagi'], 'autorzy' => ['cms_authors', 'Profile autorów']];

    public function index(Request $request, string $kind): View
    {
        [$table, $title] = self::GROUPS[$kind];
        $id = $request->validate(['edycja' => 'nullable|integer|min:1'])['edycja'] ?? null;
        $row = $id ? DB::table($table)->where('id', $id)->firstOrFail() : null;
        $rows = DB::table($table)->orderByDesc('id')->simplePaginate(22)->withQueryString();
        $media = DB::table('portal_media')->whereNull('removed_at')->latest('id')->limit(120)->pluck('label', 'id');
        $parents = DB::table('cms_categories')->when($id, fn ($q) => $q->where('id', '<>', $id))->orderBy('position')->limit(250)->pluck('label', 'id');
        $catalog = DB::table('categories')->where('is_active', true)->orderBy('name')->limit(400)->pluck('name', 'id');
        $owner = $kind === 'autorzy' && $row?->user_id ? DB::table('users')->where('id', $row->user_id)->value('public_id') : null;

        return view('cms.admin.taxonomy', compact('kind', 'title', 'rows', 'row', 'media', 'parents', 'catalog', 'owner'));
    }

    public function save(Request $request, string $kind): RedirectResponse
    {
        [$table] = self::GROUPS[$kind];
        $fields = $request->validate(['id' => ['nullable', 'integer', Rule::exists($table, 'id')],
            'label' => 'required|string|max:120', 'slug' => 'nullable|string|max:90|regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/D']);
        $slug = $fields['slug'] ?? Str::slug($fields['label']);
        $slug = rtrim(Str::limit($slug, 90, ''), '-');
        if ($slug === '') {
            throw ValidationException::withMessages(['slug' => 'Wpisz poprawny krótki adres.']);
        }
        $id = $fields['id'] ?? null;
        $own = Cms::operator($request);
        DB::transaction(function () use ($request, $table, $kind, $id, $slug, $fields, $own): void {
            DB::table('cms_settings')->where('id', 1)->lockForUpdate()->firstOrFail();
            if (DB::table($table)->where('slug', $slug)->when($id, fn ($q) => $q->where('id', '<>', $id))->exists()) {
                throw ValidationException::withMessages(['slug' => 'Ten adres jest już używany.']);
            }
            $data = match ($kind) {
                'kategorie' => $this->category($request, $id, $fields['label']),
                'autorzy' => $this->author($request, $id, $fields['label']),
                default => ['label' => mb_substr($fields['label'], 0, 80)],
            };
            $data['slug'] = $slug;
            if ($id) {
                DB::table($table)->where('id', $id)->update($data);
            } else {
                DB::table($table)->insert($data);
            }
            Cms::audit('taxonomy.'.$kind, actor: $own, detail: $slug);
        }, 3);

        return to_route('admin.cms.taxonomy', $kind)->with('notice', 'Zapisano ustawienia redakcji.');
    }

    private function category(Request $request, ?int $id, string $name): array
    {
        $fields = $request->validate([
            'parent_id' => ['nullable', 'integer', Rule::exists('cms_categories', 'id')],
            'catalog_category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'media_id' => 'nullable|integer', 'description' => 'nullable|string|max:450',
            'seo_title' => 'nullable|string|max:70', 'seo_description' => 'nullable|string|max:170',
            'position' => 'required|integer|between:1,999', 'visible' => 'required|boolean',
        ]);
        $parent = $fields['parent_id'] ?? null;
        $seen = [];
        while ($parent !== null) {
            if ((int) $parent === $id || isset($seen[$parent]) || count($seen) >= 12) {
                throw ValidationException::withMessages(['parent_id' => 'Wybierz prawidłowego rodzica w drzewie redakcyjnym.']);
            }
            $seen[$parent] = true;
            $parent = DB::table('cms_categories')->where('id', $parent)->value('parent_id');
        }

        return ['label' => $name, 'parent_id' => $fields['parent_id'] ?? null, 'catalog_category_id' => $fields['catalog_category_id'] ?? null,
            'media_id' => $this->availableImage($fields['media_id'] ?? null), 'description' => $fields['description'] ?? '',
            'seo_title' => $fields['seo_title'] ?? '', 'seo_description' => $fields['seo_description'] ?? '',
            'position' => $fields['position'], 'visible' => $fields['visible']];
    }

    private function author(Request $request, ?int $id, string $name): array
    {
        $fields = $request->validate(['user' => 'nullable|ulid', 'media_id' => 'nullable|integer', 'biography' => 'nullable|string|max:1600',
            'specialty' => 'nullable|string|max:150', 'experience' => 'nullable|string|max:700', 'links' => 'nullable|string|max:1500', 'visible' => 'required|boolean']);
        $user = isset($fields['user']) ? User::query()->where('public_id', $fields['user'])->where('status', 'active')->firstOrFail() : null;
        if ($user && DB::table('cms_authors')->where('user_id', $user->id)->when($id, fn ($q) => $q->where('id', '<>', $id))->exists()) {
            throw ValidationException::withMessages(['user' => 'Użytkownik ma już publiczny profil autora.']);
        }
        $links = preg_split('/\R/u', trim($fields['links'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($links) > 5 || array_filter($links, fn ($link) => Cms::url($link) === null) !== []) {
            throw ValidationException::withMessages(['links' => 'Podaj do pięciu adresów HTTPS, każdy w osobnym wierszu.']);
        }

        return ['display_name' => $name, 'user_id' => $user?->id, 'avatar_id' => $this->availableImage($fields['media_id'] ?? null),
            'biography' => $fields['biography'] ?? '', 'specialty' => $fields['specialty'] ?? '', 'experience' => $fields['experience'] ?? '',
            'links' => Cms::json($links), 'visible' => $fields['visible']];
    }

    private function availableImage(?int $id): ?int
    {
        if ($id && ! DB::table('portal_media')->where('id', $id)->whereNull('removed_at')->sharedLock()->first()) {
            throw ValidationException::withMessages(['media_id' => 'Wybrana grafika jest niedostępna.']);
        }

        return $id;
    }
}

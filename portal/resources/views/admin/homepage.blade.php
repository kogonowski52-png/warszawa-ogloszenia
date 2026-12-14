<x-layouts.admin title="Sekcje strony głównej">
    <form class="panel account-form" method="post" action="{{ route('admin.homepage.save') }}">
        @csrf <input type="hidden" name="version" value="{{ $version }}">
        <p>Ustaw kolejność i widoczność bloków. Zmiany obejrzysz w podglądzie szkicu. Opłacone emisje zachowują swoje powierzchnie.</p>
        @foreach(\App\Modules\Core\HomepageSections::LABELS as $key => $label)
            @php($row = $sections[$key] ?? [])
            @php($editorial = isset(\App\Modules\Cms\CmsHome::SECTIONS[$key]))
            <details class="admin-editor-row">
                <summary>{{ $label }} · {{ ($row['enabled'] ?? false) ? 'Włączona' : 'Ukryta' }}</summary>
                <div class="admin-editor-fields">
                    <label><input type="checkbox" name="sections[{{ $key }}][enabled]" value="1" @checked(old('sections.'.$key.'.enabled', $row['enabled'] ?? false))> Pokaż sekcję</label>
                    <label>Kolejność <input type="number" min="1" max="99" required name="sections[{{ $key }}][order]" value="{{ old('sections.'.$key.'.order', $row['order'] ?? 30 + $loop->index) }}"></label>
                    @if($editorial || isset(\App\Modules\Core\HomepageSections::LISTINGS[$key]) || in_array($key, ['categories','districts','recommendations','companies','local-companies','jobs','more','advertisers'], true))
                        <label>Nagłówek <input name="sections[{{ $key }}][heading]" maxlength="72" value="{{ old('sections.'.$key.'.heading', $row['heading'] ?? '') }}"></label>
                    @endif
                    @if($editorial || isset(\App\Modules\Core\HomepageSections::LISTINGS[$key]) || in_array($key, ['categories','districts','companies','local-companies','jobs'], true))
                        <label>Limit elementów <input type="number" min="1" max="8" name="sections[{{ $key }}][limit]" value="{{ old('sections.'.$key.'.limit', $row['limit'] ?? '') }}"></label>
                    @endif
                    @if($editorial && $key!=='cms-newsletter')
                        <label>Układ <select name="sections[{{ $key }}][layout]"><option value="grid">Karty</option><option value="list" @selected(($row['layout'] ?? '')==='list')>Lista</option></select></label>
                        <label>Kategoria redakcyjna <select name="sections[{{ $key }}][editorial_category]"><option value="">Wszystkie</option>
                            @foreach($editorialCategories as $slug=>$category)<option value="{{ $slug }}" @selected(($row['editorial_category'] ?? '')===$slug)>{{ $category }}</option>@endforeach</select></label>
                        <label>Identyfikator najważniejszego materiału <input name="sections[{{ $key }}][editorial_pick]" maxlength="26" value="{{ $row['editorial_pick'] ?? '' }}"></label>
                        <label><input type="checkbox" name="sections[{{ $key }}][featured_only]" value="1" @checked($row['featured_only'] ?? false)> Tylko wyróżnione</label>
                    @endif
                    @if(isset(\App\Modules\Core\HomepageSections::LISTINGS[$key]))
                        <label>Układ <select name="sections[{{ $key }}][layout]">
                            <option value="grid" @selected(($row['layout'] ?? '') === 'grid')>Karty</option>
                            <option value="list" @selected(($row['layout'] ?? '') === 'list')>Lista</option>
                        </select></label>
                        <label>Źródło <select name="sections[{{ $key }}][source]">
                            @foreach(['latest'=>'Najnowsze','popular'=>'Popularne','company'=>'Oferty firmowe'] as $source => $name)
                                <option value="{{ $source }}" @selected(($row['source'] ?? '') === $source)>{{ $name }}</option>
                            @endforeach
                        </select></label>
                        <label>Kategoria <select name="sections[{{ $key }}][category]"><option value="">Domyślna dla sekcji</option>
                            @foreach($categories as $category)<option value="{{ $category->slug }}" @selected(($row['category'] ?? '') === $category->slug)>{{ $category->name }}</option>@endforeach
                        </select></label>
                        <label>Lokalizacja <select name="sections[{{ $key }}][location]"><option value="">Wszystkie</option>
                            @foreach($locations as $location)<option value="{{ $location->slug }}" @selected(($row['location'] ?? '') === $location->slug)>{{ $location->name }}</option>@endforeach
                        </select></label>
                    @endif
                </div>
            </details>
        @endforeach
        <div class="admin-actions">
            <x-ui.button type="submit" name="intent" value="save">Zapisz szkic sekcji</x-ui.button>
            <x-ui.button type="submit" name="intent" value="defaults" secondary>Domyślny układ Premium</x-ui.button>
            @if($state->appearance_draft)<x-ui.button :href="route('admin.appearance.preview', $state->appearance_draft)" secondary>Podgląd szkicu</x-ui.button>@endif
            <x-ui.button :href="route('admin.appearance')" secondary>Publikacja i historia</x-ui.button>
        </div>
    </form>
</x-layouts.admin>

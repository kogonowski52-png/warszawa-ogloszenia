<x-layouts.admin title="Wygląd portalu">
    @php($appearanceClass = \App\Modules\Core\Appearance::class)
    @php($version = (int) ($state->appearance_draft ?? $state->appearance_version))
    <div class="admin-actions">
        @if($state->appearance_draft)
            <x-ui.button :href="route('admin.appearance.preview', $state->appearance_draft)" secondary>Podgląd szkicu #{{ $state->appearance_draft }}</x-ui.button>
        @endif
        <x-ui.button :href="route('admin.menu')" secondary>Menu i stopka</x-ui.button>
        <x-ui.button :href="route('admin.homepage')" secondary>Sekcje strony głównej</x-ui.button>
        @can('portal.media')
            <x-ui.button :href="route('admin.media.index')" secondary>Biblioteka mediów</x-ui.button>
        @endcan
    </div>
    <form class="account-form premium-appearance-form" method="post" action="{{ route('admin.appearance.save') }}">
        @csrf
        <input type="hidden" name="version" value="{{ $version }}">
        <section class="panel">
            <h2>Marka i strona główna</h2>
            <x-ui.field name="brand_name" label="Nazwa marki" :value="$appearance['brand_name']" maxlength="70" required />
            <label>Logo
                <select name="logo">@foreach($appearanceClass::logos() as $value=>$label)<option value="{{ $value }}" @selected(old('logo',$appearance['logo'])===$value)>{{ $label }}</option>@endforeach</select>
            </label>
            <x-admin.media-select name="logo_media" label="Logo z biblioteki" :options="$media->get('logo', [])" :value="$appearance['logo_media'] ?? null" />
            <x-admin.media-select name="favicon_media" label="Favicon" :options="$media->get('favicon', [])" :value="$appearance['favicon_media'] ?? null" />
            <label>Panorama
                <select name="hero">@foreach($appearanceClass::heroes() as $value=>$label)<option value="{{ $value }}" @selected(old('hero',$appearance['hero'])===$value)>{{ $label }}</option>@endforeach</select>
            </label>
            <x-admin.media-select name="hero_media" label="Zdjęcie główne z biblioteki" :options="$media->get('hero', [])" :value="$appearance['hero_media'] ?? null" />
            <x-ui.field name="heading" label="Nagłówek" :value="$appearance['heading']" maxlength="85" required />
            <x-ui.field name="accent" label="Wyróżniona część nagłówka" :value="$appearance['accent']" maxlength="32" required />
            <x-ui.field name="intro" label="Tekst pod nagłówkiem" :value="$appearance['intro']" maxlength="155" required />
            <label>Popularne wyszukiwania, po jednym wierszu<textarea name="popular" rows="7" maxlength="650">{{ old('popular',implode("\n",$appearance['popular'])) }}</textarea></label>
            @foreach(\App\Modules\Administration\BrandColors::LABELS as $key => $label)
                <label>{{ $label }} <input type="text" name="colors[{{ $key }}]" maxlength="7" pattern="#[0-9a-fA-F]{6}" placeholder="Domyślny" value="{{ old('colors.'.$key, $appearance['colors'][$key] ?? '') }}"></label>
            @endforeach
        </section>
        <section class="panel">
            <h2>Widoczność i kolejność sekcji</h2>
            <div class="premium-appearance-order">
                @foreach($appearanceClass::SECTIONS as $value=>$label)
                    @php($position = array_search($value,$appearance['sections'],true))
                    <div>
                        <label><input type="checkbox" name="sections[]" value="{{ $value }}" @checked(in_array($value,old('sections',$appearance['sections']),true))> {{ $label }}</label>
                        <label><span class="sr-only">Kolejność · {{ $label }}</span><input type="number" name="order[{{ $value }}]" min="1" max="99" value="{{ old('order.'.$value,$position === false ? ($appearance['order'][$value] ?? 20 + $loop->index) : $position + 1) }}" required></label>
                    </div>
                @endforeach
            </div>
            <x-ui.field name="listing_limit" type="number" label="Liczba ofert w rzędzie" :value="$appearance['listing_limit']" min="2" max="5" required />
        </section>
        <section class="panel">
            <h2>Wyróżnienia katalogu</h2>
            <div class="premium-appearance-choices">
                <fieldset><legend>Kategorie</legend>
                    @foreach($appearanceClass::CATEGORIES as $value=>$label)
                        <label><input type="checkbox" name="categories[]" value="{{ $value }}" @checked(in_array($value,old('categories',$appearance['categories']),true))> {{ $label }}</label>
                        <x-admin.media-select :name="'category_media['.$value.']'" :field="'category_media.'.$value" :label="'Zdjęcie · '.$label" :options="$media->get('category', [])" :value="$appearance['category_media'][$value] ?? null" />
                    @endforeach
                </fieldset>
                <fieldset><legend>Obszary lokalne</legend>
                    @foreach($appearanceClass::localAreas() as $value=>$label)
                        <label><input type="checkbox" name="districts[]" value="{{ $value }}" @checked(in_array($value,old('districts',$appearance['districts']),true))> {{ $label }}</label>
                        <x-admin.media-select :name="'location_media['.$value.']'" :field="'location_media.'.$value" :label="'Zdjęcie · '.$label" :options="$media->get('location', [])" :value="$appearance['location_media'][$value] ?? null" />
                    @endforeach
                </fieldset>
            </div>
        </section>
        <section class="panel">
            <h2>Promocja i stopka</h2>
            <label><input type="checkbox" name="marketing" value="1" @checked(old('marketing',$appearance['marketing']))> Własny baner portalu, gdy powierzchnia jest wolna</label>
            <x-ui.field name="marketing_title" label="Nagłówek banera" :value="$appearance['marketing_title']" maxlength="70" required />
            <x-ui.field name="marketing_action" label="Tekst przycisku banera" :value="$appearance['marketing_action']" maxlength="40" required />
            <x-admin.media-select name="banner_media" label="Zdjęcie banera" :options="$media->get('banner', [])" :value="$appearance['banner_media'] ?? null" />
            <x-ui.field name="operator_name" label="Nazwa operatora portalu" :value="$appearance['operator_name'] ?? ''" maxlength="150" />
            <x-ui.field name="contact_email" label="Adres kontaktowy w stopce" :value="$appearance['contact_email'] ?? ''" type="email" maxlength="150" />
            <label>Domyślny opis SEO<textarea name="seo_description" rows="3" maxlength="250">{{ old('seo_description', $appearance['seo_description'] ?? '') }}</textarea></label>
            <label>Opis portalu w stopce<textarea name="footer" rows="3" maxlength="320" required>{{ old('footer',$appearance['footer']) }}</textarea></label>
            @foreach($appearanceClass::SOCIAL as $key=>$name)
                <label>{{ $name }} <input name="social[{{ $key }}]" type="url" maxlength="300" value="{{ old('social.'.$key,$appearance['social'][$key] ?? '') }}"></label>
            @endforeach
        </section>
        <div class="wizard-actions">
            <x-ui.button type="submit" name="intent" value="publish">Zapisz wygląd</x-ui.button>
            <x-ui.button type="submit" name="intent" value="draft" secondary>Zapisz szkic</x-ui.button>
            <x-ui.button :href="rtrim(route('home'),'/').'/'" secondary>Otwórz stronę główną</x-ui.button>
        </div>
    </form>
    <section class="panel">
        <h2>Historia konfiguracji</h2>
        <p>Opublikowana wersja: {{ $state->appearance_version ? '#'.$state->appearance_version : 'domyślna' }}.</p>
        <ul class="admin-rows">
            @foreach($history as $row)
                <li>
                    <span>#{{ $row->id }} · {{ ['draft' => 'Szkic', 'publish' => 'Publikacja', 'restore' => 'Przywrócenie'][$row->operation] }} · {{ \Illuminate\Support\Carbon::parse($row->created_at, 'UTC')->timezone('Europe/Warsaw')->format('d.m.Y H:i') }}</span>
                    <a href="{{ route('admin.appearance.preview', $row->id) }}">Podgląd #{{ $row->id }}</a>
                    @unless((int) $row->id === (int) $state->appearance_version)
                        <form method="post" action="{{ route('admin.appearance.restore', $row->id) }}">
                            @csrf <input type="hidden" name="version" value="{{ $version }}">
                            <x-ui.button type="submit" secondary>{{ $row->operation === 'draft' ? 'Opublikuj' : 'Przywróć' }} #{{ $row->id }}</x-ui.button>
                        </form>
                    @endunless
                </li>
            @endforeach
        </ul>
        {{ $history->links() }}
        <form method="post" action="{{ route('admin.appearance.defaults') }}">
            @csrf <input type="hidden" name="version" value="{{ $version }}">
            <x-ui.button type="submit" secondary>Przywróć domyślny Premium</x-ui.button>
        </form>
    </section>
</x-layouts.admin>

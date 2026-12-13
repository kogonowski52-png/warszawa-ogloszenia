<x-layouts.admin title="Wygląd portalu">
    @php($appearanceClass = \App\Modules\Core\Appearance::class)
    <form class="account-form premium-appearance-form" method="post" action="{{ route('admin.appearance.save') }}">
        @csrf
        <section class="panel">
            <h2>Logo i strona główna</h2>
            <label>Logo
                <select name="logo">@foreach($appearanceClass::logos() as $value=>$label)<option value="{{ $value }}" @selected(old('logo',$appearance['logo'])===$value)>{{ $label }}</option>@endforeach</select>
            </label>
            <label>Panorama
                <select name="hero">@foreach($appearanceClass::heroes() as $value=>$label)<option value="{{ $value }}" @selected(old('hero',$appearance['hero'])===$value)>{{ $label }}</option>@endforeach</select>
            </label>
            <x-ui.field name="heading" label="Nagłówek" :value="$appearance['heading']" maxlength="85" required />
            <x-ui.field name="accent" label="Wyróżniona część nagłówka" :value="$appearance['accent']" maxlength="32" required />
            <x-ui.field name="intro" label="Tekst pod nagłówkiem" :value="$appearance['intro']" maxlength="155" required />
            <label>Popularne wyszukiwania, po jednym wierszu<textarea name="popular" rows="7" maxlength="650">{{ old('popular',implode("\n",$appearance['popular'])) }}</textarea></label>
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
                    @endforeach
                </fieldset>
                <fieldset><legend>Dzielnice</legend>
                    @foreach($appearanceClass::localAreas() as $value=>$label)
                        <label><input type="checkbox" name="districts[]" value="{{ $value }}" @checked(in_array($value,old('districts',$appearance['districts']),true))> {{ $label }}</label>
                    @endforeach
                </fieldset>
            </div>
        </section>
        <section class="panel">
            <h2>Promocja i stopka</h2>
            <label><input type="checkbox" name="marketing" value="1" @checked(old('marketing',$appearance['marketing']))> Własny baner portalu, gdy powierzchnia jest wolna</label>
            <x-ui.field name="marketing_title" label="Nagłówek banera" :value="$appearance['marketing_title']" maxlength="70" required />
            <x-ui.field name="marketing_action" label="Tekst przycisku banera" :value="$appearance['marketing_action']" maxlength="40" required />
            <label>Opis portalu w stopce<textarea name="footer" rows="3" maxlength="320" required>{{ old('footer',$appearance['footer']) }}</textarea></label>
            @foreach($appearanceClass::SOCIAL as $key=>$name)
                <label>{{ $name }} <input name="social[{{ $key }}]" type="url" maxlength="300" value="{{ old('social.'.$key,$appearance['social'][$key] ?? '') }}"></label>
            @endforeach
        </section>
        <div class="wizard-actions">
            <x-ui.button type="submit">Zapisz wygląd</x-ui.button>
            <x-ui.button :href="rtrim(route('home'),'/').'/'" secondary>Otwórz stronę główną</x-ui.button>
        </div>
    </form>
</x-layouts.admin>

<x-layouts.admin title="Menu i stopka">
    @php($menus = \App\Modules\Core\PortalMenu::class)
    <nav class="panel admin-actions" aria-label="Obszary nawigacji">
        @foreach($menus::AREAS as $key => $label)
            <a class="btn secondary" href="{{ route('admin.menu', ['area' => $key]) }}" @if($area === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <form class="panel account-form" method="post" action="{{ route('admin.menu.save') }}">
        @csrf
        <input type="hidden" name="area" value="{{ $area }}">
        <input type="hidden" name="version" value="{{ $version }}">
        <h2>{{ $menus::AREAS[$area] }}</h2>
        <p>Dla kategorii i lokalizacji wpisz ich slug. Odnośniki zewnętrzne wymagają adresu HTTPS. Puste pozycje są pomijane.</p>
        @for($index = 0; $index < ($area === 'mobile' ? 5 : 8); $index++)
            @php($row = $rows[$index] ?? [])
            <details class="admin-editor-row" @if($row || $index === 0) open @endif>
                <summary>{{ $row['label'] ?? 'Dodaj pozycję '.($index + 1) }}</summary>
                <div class="admin-editor-fields">
                    <label>Etykieta <input name="rows[{{ $index }}][label]" maxlength="36" value="{{ old('rows.'.$index.'.label', $row['label'] ?? '') }}"></label>
                    <label>Cel <select name="rows[{{ $index }}][target]"><option value="">Wybierz</option>
                        @foreach($menus::TARGETS as $key => [$label])<option value="{{ $key }}" @selected(old('rows.'.$index.'.target', $row['target'] ?? null) === $key)>{{ $label }}</option>@endforeach
                    </select></label>
                    <label>Slug lub adres HTTPS <input name="rows[{{ $index }}][argument]" maxlength="300" value="{{ old('rows.'.$index.'.argument', $row['argument'] ?? '') }}"></label>
                    <label>Widoczność <select name="rows[{{ $index }}][visible]">
                        @foreach(['all'=>'Wszyscy','guest'=>'Goście','user'=>'Zalogowani','hidden'=>'Ukryty'] as $key => $label)
                            <option value="{{ $key }}" @selected(old('rows.'.$index.'.visible', $row['visible'] ?? 'all') === $key)>{{ $label }}</option>
                        @endforeach
                    </select></label>
                    <label>Kolejność <input type="number" name="rows[{{ $index }}][order]" min="1" max="99" required value="{{ old('rows.'.$index.'.order', $row['order'] ?? $index + 1) }}"></label>
                </div>
            </details>
        @endfor
        <div class="admin-actions">
            <x-ui.button type="submit" name="intent" value="save">Zapisz szkic menu</x-ui.button>
            <x-ui.button type="submit" name="intent" value="defaults" secondary>Domyślne menu dla sekcji</x-ui.button>
            @if($state->appearance_draft)<x-ui.button :href="route('admin.appearance.preview', $state->appearance_draft)" secondary>Podgląd szkicu</x-ui.button>@endif
            <x-ui.button :href="route('admin.appearance')" secondary>Publikacja i historia</x-ui.button>
        </div>
    </form>
</x-layouts.admin>

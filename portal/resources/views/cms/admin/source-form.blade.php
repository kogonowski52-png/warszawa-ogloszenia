<form class="cms-form" method="post" action="{{ route('admin.cms.sources.save') }}">@csrf
    <input type="hidden" name="id" value="{{ $source->id ?? '' }}">
    <label>Nazwa źródła<input name="name" maxlength="120" value="{{ $source->name ?? '' }}" required></label>
    <label>Adres HTTPS<input type="url" name="url" maxlength="500" value="{{ $source->url ?? '' }}" required></label>
    <label>Typ źródła<select name="kind"><option value="feed">RSS lub Atom</option><option value="manual" @selected(($source->kind ?? '')==='manual')>Ręczny rejestr</option></select></label>
    <label>Licencja<input name="licence" maxlength="250" value="{{ $source->licence ?? '' }}" required></label>
    <label>Zasady użycia<textarea name="usage_rules" maxlength="700" rows="3" required>{{ $source->usage_rules ?? '' }}</textarea></label>
    <label>Dozwolony krótki opis<select name="excerpt_allowed"><option value="0">Nie</option><option value="1" @selected($source->excerpt_allowed ?? false)>Tak, zgodnie z licencją</option></select></label>
    <label>Stan<select name="active"><option value="0">Nieaktywne</option><option value="1" @selected($source->active ?? false)>Aktywne</option></select></label>
    <label>Odczyt co ile minut<input name="frequency" type="number" min="15" max="1440" value="{{ $source->frequency ?? 60 }}" required></label>
    <x-ui.button type="submit">Zapisz źródło</x-ui.button>
</form>

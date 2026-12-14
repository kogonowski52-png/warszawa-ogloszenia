<x-layouts.admin title="Biblioteka mediów">
    @php($kinds = \App\Modules\Administration\PortalMediaController::KINDS)
    <section class="panel">
        <h2>Dodaj grafikę</h2>
        <p>JPG, PNG lub WebP do 6 MB. Portal tworzy zoptymalizowane obrazy w trzech rozmiarach.</p>
        <form class="account-form" enctype="multipart/form-data" action="{{ route('admin.media.upload') }}" method="post">
            @csrf
            <label>Typ grafiki <select name="kind" required>@foreach($kinds as $key => $label)<option value="{{ $key }}" @selected(old('kind') === $key)>{{ $label }}</option>@endforeach</select></label>
            <x-ui.field name="label" label="Nazwa" maxlength="120" required />
            <x-ui.field name="alt_text" label="Tekst alternatywny" maxlength="160" />
            <x-ui.field name="licence" label="Źródło i licencja" maxlength="250" required />
            <x-ui.field name="caption" label="Podpis zdjęcia" maxlength="240" />
            <x-ui.field name="credit" label="Autor zdjęcia" maxlength="150" />
            <x-ui.field name="source_url" label="Adres źródła HTTPS" type="url" maxlength="500" />
            <x-ui.field name="acquired_on" label="Data pozyskania" type="date" />
            <label>Poprzednia wersja
                <select name="previous"><option value="">Nowy plik</option>
                    @foreach($rows as $row)<option value="{{ $row->public_id }}" @selected(old('previous') === $row->public_id)>{{ $row->label }} · {{ $kinds[$row->kind] }}</option>@endforeach
                </select>
            </label>
            <x-ui.field name="image" label="Plik" type="file" accept="image/jpeg,image/png,image/webp" required />
            <x-ui.button type="submit">Dodaj grafikę</x-ui.button>
        </form>
    </section>
    <form class="panel admin-filters" method="get" action="{{ route('admin.media.index') }}">
        <label>Typ <select name="kind"><option value="">Wszystkie</option>@foreach($kinds as $key => $label)<option value="{{ $key }}" @selected(($filters['kind'] ?? null) === $key)>{{ $label }}</option>@endforeach</select></label>
        <x-ui.field type="search" name="q" label="Początek nazwy" :value="$filters['q'] ?? ''" maxlength="80" />
        <x-ui.button type="submit" secondary>Filtruj</x-ui.button>
    </form>
    <div class="admin-media-grid">
        @forelse($rows as $row)
            <article class="panel">
                <img src="{{ route('admin.media.file', [$row->public_id, 320]) }}" alt="{{ $row->alt_text }}" width="320" height="180" loading="lazy">
                <h2>{{ $row->label }}</h2>
                <p>{{ $kinds[$row->kind] }} · {{ $row->width }} × {{ $row->height }} px</p>
                <p>{{ $row->licence }}</p>
                @if($row->credit)<p>{{ $row->credit }}</p>@endif
                @if(in_array($row->public_id, $selected, true))
                    <p>W aktywnym wyglądzie</p>
                @else
                    <form method="post" action="{{ route('admin.media.remove', $row->public_id) }}">
                        @csrf @method('DELETE')
                        <x-ui.button type="submit" secondary>Wycofaj grafikę</x-ui.button>
                    </form>
                @endif
                <a href="{{ route('admin.media.file', [$row->public_id, 1600]) }}">Pełny obraz</a>
            </article>
        @empty
            <p class="panel">Brak grafik spełniających kryteria.</p>
        @endforelse
    </div>
    {{ $rows->links() }}
</x-layouts.admin>

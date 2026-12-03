<x-layouts.admin title="Katalog firm">
    @include('admin.companies.nav')
    <section class="panel account-panel">
        <h2>Wizytówki firm</h2>
        <form class="catalog-pills" action="{{ route('admin.companies.index') }}">
            <label>Nazwa lub NIP <input name="q" value="{{ $filters['q'] ?? '' }}" maxlength="120"></label>
            <label>Stan <select name="stan"><option value="">Wszystkie</option>
                @foreach(['pending'=>'Oczekujące na decyzję','draft'=>'Szkice','published'=>'Opublikowane','suspended'=>'Zawieszone'] as $value=>$label)
                    <option value="{{ $value }}" @selected(($filters['stan'] ?? null) === $value)>{{ $label }}</option>
                @endforeach
            </select></label>
            <button type="submit" class="btn primary">Szukaj</button>
        </form>
        @forelse($rows as $item)
            <article class="notice-row">
                <div><h3>{{ $item->name ?: 'Szkic wizytówki' }}</h3>
                    <p class="meta">{{ ['draft'=>'Szkic','published'=>'Opublikowana','suspended'=>'Zawieszona'][$item->state] }} @if($item->submission === 'pending') · Czeka na decyzję @endif · Opinii {{ $item->rating_count }}</p></div>
                <a class="btn secondary" href="{{ route('admin.companies.show', $item->public_id) }}">Otwórz wizytówkę</a>
            </article>
        @empty <p>Brak wizytówek spełniających te warunki.</p> @endforelse
        <x-ui.pagination :paginator="$rows" />
    </section>
</x-layouts.admin>

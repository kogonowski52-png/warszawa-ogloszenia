<x-layouts.admin title="Moderacja opinii firmowych">
    @include('admin.companies.nav')
    <section class="panel account-panel">
        <h2>Kolejka opinii</h2>
        <nav class="catalog-pills" aria-label="Stan opinii">
            @foreach(['pending'=>'Oczekujące','published'=>'Opublikowane','rejected'=>'Odrzucone','hidden'=>'Ukryte','answers'=>'Odpowiedzi firm'] as $value=>$label)
                <a href="{{ route('admin.companies.reviews', ['stan'=>$value]) }}" @if($filter === $value) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        @forelse($rows as $item)
            <article class="notice-row">
                <div><h3>{{ $item->name }} · {{ $item->rating }}/5</h3><p class="meta">{{ $item->updated_at }} UTC @if($item->flag) · Wymaga uważnego sprawdzenia @endif</p></div>
                <a class="btn secondary" href="{{ route('admin.companies.review', $item->public_id) }}">Przejrzyj opinię</a>
            </article>
        @empty <p>Brak opinii w tej kolejce.</p> @endforelse
        <x-ui.pagination :paginator="$rows" />
    </section>
</x-layouts.admin>

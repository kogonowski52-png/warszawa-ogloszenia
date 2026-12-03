<x-layouts.admin :title="\App\Modules\Companies\CompanyCases::KINDS[$kind]">
    @include('admin.companies.nav')
    <section class="panel account-panel">
        <h2>Sprawy do rozpoznania</h2>
        <nav class="catalog-pills" aria-label="Stan sprawy">
            <a href="{{ route('admin.companies.cases', $kind) }}" @if($state === null) aria-current="page" @endif>Wszystkie</a>
            @foreach(\App\Modules\Companies\CompanyCases::STATES as $value=>$label)
                <a href="{{ route('admin.companies.cases', [$kind,'stan'=>$value]) }}" @if($state === $value) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        @forelse($rows as $item)
            <article class="notice-row">
                <div><h3>{{ $item->name }}</h3><p class="meta">{{ \App\Modules\Companies\CompanyCases::STATES[$item->state] }} · {{ $item->created_at }} UTC</p></div>
                <a class="btn secondary" href="{{ route('admin.companies.case', $item->public_id) }}">Otwórz sprawę</a>
            </article>
        @empty <p>Brak spraw w tej kolejce.</p> @endforelse
        <x-ui.pagination :paginator="$rows" />
    </section>
</x-layouts.admin>

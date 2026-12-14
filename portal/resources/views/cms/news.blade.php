<x-layouts.public title="Aktualności" :canonical="route('cms.index','aktualnosci')">
    <div class="wrap cms-page">
        @include('cms.nav')
        <header class="cms-masthead">
            <div><p>{{ $installation->name }}</p><h1>Aktualności</h1></div>
            <a href="{{ route('cms.calendar') }}"><x-ui.icon name="clock" :size="18" /> Kalendarz wydarzeń</a>
        </header>
        @if($categories->isNotEmpty())
            <nav class="cms-topic-list" aria-label="Tematy aktualności">
                @foreach($categories as $category)<a href="{{ route('cms.topic',$category->slug) }}">{{ $category->label }}</a>@endforeach
            </nav>
        @endif
        @if($featured->isNotEmpty())
            <section class="cms-featured" aria-label="Wyróżnione aktualności">
                <div class="cms-feature-lead">@include('cms.card',['item'=>$featured->first(),'level'=>2,'main'=>true])</div>
                @if($featured->count() > 1)
                    <div class="cms-feature-stack">@foreach($featured->skip(1) as $item) @include('cms.card') @endforeach</div>
                @endif
            </section>
        @else
            <section class="panel cms-empty"><h2>Czekamy na pierwsze aktualności</h2><p>Opublikowane materiały redakcyjne pojawią się w tym miejscu.</p></section>
        @endif
        <x-ui.ad-slot placement="cms-topic-inline" :context="['view'=>'editorial']" />
        @foreach([['Najnowsze informacje',$latest,'aktualnosci'],['Poradniki',$guides,'poradniki'],['Nadchodzące wydarzenia',$events,'wydarzenia'],['Materiały reklamowe',$sponsors,'artykuly']] as [$heading,$articles,$section])
            @if($articles->isNotEmpty())
                <section class="cms-band">
                    <div class="cms-band-heading"><h2>{{ $heading }}</h2><a href="{{ route('cms.index',[$section,...($heading === 'Materiały reklamowe' ? ['typ'=>'sponsored'] : ($section === 'aktualnosci' ? ['page'=>1] : []))]) }}">Zobacz wszystkie <x-ui.icon name="arrow" :size="17" /></a></div>
                    @include('cms.cards')
                </section>
            @endif
        @endforeach
        @if($companies->isNotEmpty() || $listings->isNotEmpty() || $jobs->isNotEmpty())
            <section class="cms-band">
                <h2>Z lokalnego rynku</h2>
                @include('cms.market',['market'=>['companies'=>$companies,'listings'=>$listings,'requests'=>$jobs]])
            </section>
        @endif
        @include('cms.newsletter-box')
    </div>
</x-layouts.public>

<x-layouts.admin title="Statystyki giełdy zleceń">
    <div class="jobs-flow">@include('jobs.admin.nav')
        <section class="panel jobs-content"><div class="jobs-section-head"><h2>Ostatnie 30 dni</h2><x-ui.button secondary :href="route('jobs.admin.export')">Pobierz raport CSV</x-ui.button></div>
            @include('jobs.metrics')
        </section>
        <div class="jobs-field-grid">
            <section class="panel jobs-content"><h2>Popularne kategorie</h2><ul class="jobs-history">@forelse($categories as $item)<li>{{ $item->name }} · <strong>{{ $item->total }}</strong></li>@empty<li>Brak opublikowanych zleceń</li>@endforelse</ul></section>
            <section class="panel jobs-content"><h2>Popularne lokalizacje</h2><ul class="jobs-history">@forelse($places as $item)<li>{{ $item->name }} · <strong>{{ $item->total }}</strong></li>@empty<li>Brak danych lokalizacyjnych</li>@endforelse</ul></section>
        </div>
    </div>
</x-layouts.admin>

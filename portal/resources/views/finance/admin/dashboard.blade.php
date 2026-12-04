<x-layouts.admin title="Pulpit finansowy">
    @include('finance.admin.nav')
    @include('monetization.freshness')
    <section class="panel finance-form">
        <div class="finance-heading"><div><h2>Sprzedaż i rozrachunki</h2><p>Zestawienie zamówień, potwierdzonych zwrotów i importów operatora.</p></div><span class="finance-mode">Tryb {{ $runtime }}</span></div>
        @include('finance.admin.filter')
    </section>
    @include('finance.admin.summary')
</x-layouts.admin>

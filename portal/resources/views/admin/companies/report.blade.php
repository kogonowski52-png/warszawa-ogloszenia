<x-layouts.admin title="Raport katalogu firm">
    @include('admin.companies.nav')
    <section class="panel account-panel">
        <h2>Aktywność katalogu</h2>
        <dl class="company-facts">
            @foreach(['published'=>'Opublikowane firmy','draft'=>'Szkice firm','suspended'=>'Zawieszone firmy'] as $key=>$label)<div><dt>{{ $label }}</dt><dd>{{ $counters[$key] ?? 0 }}</dd></div>@endforeach
            @foreach(\App\Modules\Companies\CompanyEntries::KINDS as $key=>[$label])<div><dt>{{ $label }}</dt><dd>{{ $entries[$key] ?? 0 }}</dd></div>@endforeach
            <div><dt>Opublikowane opinie</dt><dd>{{ $reviews['published'] ?? 0 }}</dd></div>
            <div><dt>Zapytania z ostatnich 30 dni</dt><dd>{{ $inquiries }}</dd></div>
        </dl>
        <h3>Skrzynka firmowa w ostatnich 30 dniach</h3>
        <dl class="company-facts">
            @foreach(\App\Modules\Companies\CompanyInbox::STATES as $key=>$label)<div><dt>{{ $label }}</dt><dd>{{ $threads[$key] ?? 0 }}</dd></div>@endforeach
        </dl>
        <a class="btn secondary" href="{{ route('admin.companies.export') }}">Pobierz raport CSV</a>
    </section>
</x-layouts.admin>

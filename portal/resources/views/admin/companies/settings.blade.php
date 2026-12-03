<x-layouts.admin title="Konfiguracja katalogu firm">
    @include('admin.companies.nav')
    <div class="company-admin-grid">
        <section class="panel account-panel">
            <h2>Limity i retencja</h2>
            <form method="post" class="account-form" action="{{ route('admin.companies.settings.save') }}">
                @csrf
                @foreach(['image_kib'=>['Zdjęcie po kompresji (KiB)',256,4096],'quota_mb'=>['Łączny limit mediów firmy (MiB)',16,1024],'case_days'=>['Retencja treści zamkniętych spraw (dni)',30,730],'invite_per_day'=>['Zaproszenia firmy na dobę',1,30]] as $key=>[$label,$min,$max])
                    <label>{{ $label }} <input type="number" name="{{ $key }}" min="{{ $min }}" max="{{ $max }}" value="{{ $options[$key] }}" required></label>
                @endforeach
                <button class="btn primary">Zapisz limity</button>
            </form>
        </section>
        <section class="panel account-panel">
            <h2>Kategorie działalności</h2>
            @foreach($topics as $topic)
                <form method="post" class="notice-row" action="{{ route('admin.companies.settings.category') }}">
                    @csrf
                    <input type="hidden" name="category_id" value="{{ $topic->id }}">
                    <input type="hidden" name="allowed" value="{{ $topic->allowed === 0 ? 1 : 0 }}">
                    <span>{{ $topic->name }}</span><button class="btn secondary" aria-label="{{ $topic->allowed === 0 ? 'Włącz kategorię' : 'Wyłącz kategorię' }} {{ $topic->name }}">{{ $topic->allowed === 0 ? 'Włącz' : 'Wyłącz' }}</button>
                </form>
            @endforeach
        </section>
        @foreach($tiers as $tier)
            @php($rules = \App\Modules\Companies\CompanyData::decode($tier->rules))
            <section class="panel account-panel">
                <h2>{{ $tier->label }}</h2>
                <form method="post" class="account-form" action="{{ route('admin.companies.settings.tier', $tier->code) }}">
                    @csrf
                    <label>Cena miesięczna w groszach <input type="number" name="monthly_grosze" min="0" max="10000000" value="{{ $tier->monthly_grosze }}" @readonly($tier->code === 'free') required></label>
                    <div class="company-form-grid">
                        @foreach(['services'=>'Usługi','portfolio'=>'Realizacje','prices'=>'Pozycje cennika','branches'=>'Oddziały','gallery'=>'Zdjęcia','members'=>'Pracownicy'] as $key=>$label)
                            <label>{{ $label }} <input type="number" name="{{ $key }}" min="0" max="300" value="{{ $rules[$key] }}" required></label>
                        @endforeach
                    </div>
                    @foreach(['extended'=>'Rozszerzona wizytówka','analytics'=>'Szczegółowe statystyki','hide_ads'=>'Wizytówka bez reklamy'] as $key=>$label)
                        <label class="company-check"><input type="checkbox" name="{{ $key }}" value="1" @checked($rules[$key] ?? false)> {{ $label }}</label>
                    @endforeach
                    <button class="btn secondary">Zapisz pakiet {{ $tier->label }}</button>
                </form>
            </section>
        @endforeach
    </div>
</x-layouts.admin>

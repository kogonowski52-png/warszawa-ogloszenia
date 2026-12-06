@if($companies->isNotEmpty())
    <section class="p-section p-companies" aria-labelledby="p-company-title">
        <header class="p-section-head"><h2 id="p-company-title">Polecane firmy</h2><a class="p-text-link" href="{{ route('companies.index') }}">Przejdź do katalogu <x-ui.icon name="arrow" :size="18" /></a></header>
        <div class="p-company-grid">
            @foreach($companies as $company)
                @php($photo = $covers->get($company->id))
                <article class="p-company-card">
                    @if($photo)<img src="{{ route('companies.image', [$company->public_id, $photo->public_id, 'podglad']) }}" width="540" height="300" alt="" loading="lazy" decoding="async">@endif
                    <div>
                        <p>{{ $company->specialty }}</p>
                        <h3><a href="{{ \App\Modules\Companies\CompanyData::url($company) }}">{{ $company->name }}</a></h3>
                        <div class="p-company-meta"><span><x-ui.icon name="pin" :size="16" /> {{ $company->place }}</span>
                            @if($company->rating_count)<span><x-ui.icon name="star" :size="16" /> {{ number_format($company->rating_total / $company->rating_count, 1, ',', '') }} ({{ $company->rating_count }})</span>@endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
@endif

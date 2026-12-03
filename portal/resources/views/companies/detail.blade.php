<x-layouts.public :title="$fields['title'].' · '.$site->name" :canonical="route('companies.detail',[\App\Modules\Companies\CompanyData::slug($site),$item->public_id])"
        :description="\Illuminate\Support\Str::limit($fields['description'] ?? '',155)">
    <div class="wrap page company-profile">
        <nav class="crumbs" aria-label="Okruszki"><a href="{{ route('companies.index') }}">Firmy</a><a href="{{ \App\Modules\Companies\CompanyData::url($site) }}">{{ $site->name }}</a><span aria-current="page">{{ $fields['title'] }}</span></nav>
        <section class="panel company-panel company-detail">
            <div class="section-head"><div><h1>{{ $fields['title'] }}</h1>
                <p class="meta">{{ $locations[$fields['location_id'] ?? 0] ?? '' }} {{ $fields['completed_on'] ?? '' }}</p></div>
                <x-ui.button :href="route('companies.inquiry',[$site->public_id,'mode'=>'quote','service'=>$item->kind === 'service' ? $item->public_id : null])">Poproś o wycenę</x-ui.button>
            </div>
            @if(!empty($fields['description']))<p class="company-text">{{ $fields['description'] }}</p>@endif
            <dl class="company-detail-facts">
                @foreach(['range'=>'Zakres','duration'=>'Orientacyjny czas','availability'=>'Dostępność','surcharge'=>'Dodatkowe koszty'] as $key=>$text)
                    @if(!empty($fields[$key]))<div><dt>{{ $text }}</dt><dd>{{ $fields[$key] }}</dd></div>@endif
                @endforeach
                @if(!empty($fields['travel']))<div><dt>Dojazd</dt><dd>Usługa z dojazdem</dd></div>@endif
                @if($item->kind==='service')<div><dt>Cena</dt><dd>{{ \App\Modules\Companies\CompanyEntries::price($fields) }} @if(!empty($fields['vat'])){{ $fields['vat']==='net' ? 'netto' : 'brutto' }}@endif</dd></div>
                @elseif(!empty($fields['price_grosze']))<div><dt>Orientacyjny koszt realizacji</dt><dd>{{ \App\Modules\Listings\ListingPrice::format($fields['price_grosze']) }}</dd></div>@endif
            </dl>
            @include('companies.photos')
            @if($linkedServices->isNotEmpty())<h2>Powiązane usługi</h2><ul class="company-link-list">
                @foreach($linkedServices as $service)<li><a href="{{ route('companies.detail',[\App\Modules\Companies\CompanyData::slug($site),$service->public_id]) }}">{{ \App\Modules\Companies\CompanyData::decode($service->public_data)['title'] }}</a></li>@endforeach
            </ul>@endif
        </section>
    </div>
</x-layouts.public>

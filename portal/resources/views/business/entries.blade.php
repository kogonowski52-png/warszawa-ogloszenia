@php($label = \App\Modules\Companies\CompanyEntries::KINDS[$kind][0])
<x-layouts.account :title="$label.' · '.$site->name" focus-mode>
    @include('business.nav')
    <nav class="company-business-nav" aria-label="Zawartość wizytówki">
        @foreach(\App\Modules\Companies\CompanyEntries::KINDS as $key=>[$title,$ability])@if(in_array($ability,$capabilities,true))
            <a href="{{ route('business.entries',[$site->public_id,$key]) }}" @if($kind===$key)aria-current="page"@endif>{{ $title }}</a>
        @endif @endforeach
    </nav>
    <div class="company-editor-layout">
        <section class="panel account-panel"><h2>Zapisane pozycje</h2>
            @forelse($rows as $item)<article class="company-review-row"><h3><a href="{{ route('business.entries',[$site->public_id,$kind,$item->public_id]) }}">{{ $item->title }}</a></h3>
                <p class="meta">{{ $item->public_data ? 'Ma opublikowaną wersję' : 'W szkicu' }}</p>
                <form method="post" action="{{ route('business.entries.remove',[$site->public_id,$kind,$item->public_id]) }}">@csrf @method('DELETE')
                    <button class="text-link" type="submit">Usuń ze szkicu</button>
                </form>
            </article>@empty<p class="meta">Brak zapisanych pozycji.</p>@endforelse
            <x-ui.pagination :paginator="$rows" />
            @if($edit)<a class="text-link" href="{{ route('business.entries',[$site->public_id,$kind]) }}">Dodaj nową pozycję</a>@endif
        </section>
        <section class="panel account-panel company-form"><h2>{{ $edit ? 'Edytuj pozycję' : 'Dodaj pozycję' }}</h2>
            <form class="account-form" method="post" action="{{ route('business.entries.save',[$site->public_id,$kind,$edit->public_id ?? null]) }}">@csrf
                <x-ui.field name="title" label="Nazwa pozycji" :value="$data['title'] ?? ''" required maxlength="140" />
                <x-ui.field name="description" type="textarea" label="Opis" :value="$data['description'] ?? ''" maxlength="3500" />
                @if(in_array($kind,['service','project','branch'],true))
                    <div class="company-form-grid">
                        @if($kind!=='branch')
                            <label>Kategoria<select name="category_id"><option value="">Wybierz opcjonalnie</option>
                                @foreach($topics as $id=>$label)<option value="{{ $id }}" @selected((int)old('category_id',$data['category_id']??0)===$id)>{{ $label }}</option>@endforeach
                            </select></label>
                        @endif
                        <label>Lokalizacja<select name="location_id" @if($kind==='branch') required @endif><option value="">Wybierz miejsce</option>
                            @foreach($locations as $id=>$label)<option value="{{ $id }}" @selected((int)old('location_id',$data['location_id']??0)===$id)>{{ $label }}</option>@endforeach
                        </select></label>
                    </div>
                @endif
                @if(in_array($kind,['service','project'],true))
                    <x-ui.field name="range" label="Zakres prac" :value="$data['range'] ?? ''" maxlength="280" />
                    <x-ui.field name="duration" label="Orientacyjny czas wykonania" :value="$data['duration'] ?? ''" maxlength="80" />
                @endif
                @if($kind==='service')
                    <x-ui.field name="availability" label="Dostępność" :value="$data['availability'] ?? ''" maxlength="160" />
                    <label class="operation-confirm"><input type="checkbox" name="travel" value="1" @checked(old('travel',$data['travel']??false))> Dojazd do klienta</label>
                @endif
                @if($kind==='project')
                    <x-ui.field name="completed_on" type="date" label="Data realizacji" :value="$data['completed_on'] ?? ''" />
                    <x-ui.field name="from" label="Orientacyjny koszt realizacji (PLN)" :value="\App\Modules\Listings\ListingPrice::input($data['price_grosze']??null)" maxlength="16" />
                @endif
                @if(in_array($kind,['branch','project'],true) && $services->isNotEmpty())
                    <label>Powiązane usługi<select name="services[]" multiple size="4">
                        @foreach($services as $id=>$label)<option value="{{ $id }}" @selected(in_array($id,old('services',$data['services']??[]),true))>{{ $label }}</option>@endforeach
                    </select></label>
                @endif
                @if($kind==='branch')
                    <x-ui.field name="address" label="Dokładny adres oddziału" :value="$data['address'] ?? ''" maxlength="160" />
                    <div class="company-form-grid"><x-ui.field name="lat" label="Szerokość geograficzna" :value="$data['lat'] ?? ''" />
                        <x-ui.field name="lng" label="Długość geograficzna" :value="$data['lng'] ?? ''" /></div>
                    <label class="operation-confirm"><input type="checkbox" name="show_address" value="1" @checked(old('show_address',$data['show_address']??false))> Publikuj dokładny adres i współrzędne</label>
                    <x-ui.field name="phone" type="tel" label="Telefon oddziału" :value="$data['phone'] ?? ''" maxlength="16" />
                    <x-ui.field name="contact" label="Publiczna osoba kontaktowa" :value="$data['contact'] ?? ''" maxlength="120" />
                    @include('business.hours',['exceptions'=>false])
                @endif
                @if($kind==='price')
                    <x-ui.field name="group" label="Grupa cennika" :value="$data['group'] ?? ''" maxlength="80" />
                    <x-ui.field name="unit" label="Jednostka" :value="$data['unit'] ?? ''" maxlength="40" />
                @endif
                @if(in_array($kind,['price','service'],true))
                    <div class="company-form-grid">
                        <label>Rodzaj ceny<select name="price_mode">
                            @foreach(\App\Modules\Companies\CompanyEntries::PRICE_MODES as $key=>$label)<option value="{{ $key }}" @selected(old('price_mode',$data['price_mode']??'quote')===$key)>{{ $label }}</option>@endforeach
                        </select></label>
                        <label>Podatek VAT<select name="vat"><option value="">Brak deklaracji</option>
                            <option value="gross" @selected(old('vat',$data['vat']??null)==='gross')>Cena brutto</option>
                            <option value="net" @selected(old('vat',$data['vat']??null)==='net')>Cena netto</option>
                        </select></label>
                        <x-ui.field name="from" label="Cena lub dolna granica (PLN)" :value="\App\Modules\Listings\ListingPrice::input($data['price_grosze']??null)" maxlength="16" />
                        <x-ui.field name="to" label="Górna granica (PLN)" :value="\App\Modules\Listings\ListingPrice::input($data['price_to_grosze']??null)" maxlength="16" />
                    </div>
                    <x-ui.field name="surcharge" label="Dodatkowe koszty" :value="$data['surcharge'] ?? ''" maxlength="250" />
                @endif
                @if($kind==='certificate')
                    <x-ui.field name="issuer" label="Wystawca certyfikatu" :value="$data['issuer'] ?? ''" maxlength="180" />
                    <x-ui.field name="valid_until" type="date" label="Ważny do" :value="$data['valid_until'] ?? ''" />
                @endif
                <x-ui.field name="position" type="number" label="Pozycja w kolejności" :value="$data['position'] ?? 0" min="0" max="1000" />
                <x-ui.button type="submit">Zapisz pozycję</x-ui.button>
            </form>
            @if($edit && in_array($kind,['project','service'],true))@include('business.assets',['kind'=>'entry','target'=>$edit->public_id,'assets'=>$photos,'heading'=>'Zdjęcia pozycji'])@endif
        </section>
    </div>
</x-layouts.account>

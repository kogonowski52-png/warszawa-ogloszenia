<x-layouts.account :title="'Wizytówka · '.\App\Modules\Companies\CompanyProfiles::STEPS[$step]" focus-mode>
    @include('business.nav')
    <div class="company-editor-layout">
        <nav class="panel company-steps" aria-label="Kroki wizytówki">
            @foreach(\App\Modules\Companies\CompanyProfiles::STEPS as $number=>$label)
                @if($number!==2 || in_array('ownership',$capabilities,true))
                    <a href="{{ route('business.wizard',[$site->public_id,$number]) }}" @if($step===$number)aria-current="page"@endif>{{ $label }}</a>
                @endif
            @endforeach
        </nav>
        <section class="panel account-panel company-form"><h2>{{ $site->name }}</h2>
        @if($step === 6)
            @include('business.assets',['kind'=>'cover','target'=>null,'assets'=>$files->where('kind','cover'),'heading'=>'Zdjęcie w tle'])
            @include('business.assets',['kind'=>'logo','target'=>null,'assets'=>$files->where('kind','logo'),'heading'=>'Logo'])
            @include('business.assets',['kind'=>'gallery','target'=>null,'assets'=>$files->where('kind','gallery'),'heading'=>'Galeria ogólna'])
            <x-ui.button :href="route('business.wizard',[$site->public_id,7])">Przejdź do opisu</x-ui.button>
        @elseif($step === 8)
            <p class="meta">Usługi, cennik i realizacje można uzupełniać przed wysłaniem profilu do moderacji.</p>
            <div class="company-section-nav">
                @foreach(\App\Modules\Companies\CompanyEntries::KINDS as $key=>[$label,$ability])@if(in_array($ability,$capabilities,true))
                    <a href="{{ route('business.entries',[$site->public_id,$key]) }}">{{ $label }}</a>
                @endif @endforeach
            </div>
            <x-ui.button :href="route('business.wizard',[$site->public_id,9])">Ustaw godziny otwarcia</x-ui.button>
        @else
            <form class="account-form" method="post" action="{{ route('business.wizard.save',[$site->public_id,$step]) }}">@csrf
            @switch($step)
                @case(1)
                    <x-ui.field name="name" label="Nazwa publiczna firmy" :value="$data['name'] ?? ''" required maxlength="160" />
                    <x-ui.field name="tagline" label="Krótkie hasło firmy" :value="$data['tagline'] ?? ''" maxlength="130" />
                    @break
                @case(2)
                    <p class="meta">Dane rejestrowe · {{ $registry['name'] }} · NIP {{ $site->nip }}. Zgodność potwierdza weryfikacja.</p>
                    <label>Forma działalności<select name="legal_form" required><option value="">Wybierz formę</option>
                        @foreach(\App\Modules\Companies\CompanyProfiles::FORMS as $code=>$name)<option value="{{ $code }}" @selected(old('legal_form',$registry['legal_form']??'')===$code)>{{ $name }}</option>@endforeach
                    </select></label>
                    <x-ui.field name="regon" label="REGON" :value="$registry['regon'] ?? ''" maxlength="14" />
                    <x-ui.field name="krs" label="Numer KRS" :value="$registry['krs'] ?? ''" maxlength="10" />
                    @break
                @case(3)
                    <label>Główna kategoria działalności<select name="category_id" required><option value="">Wybierz kategorię</option>
                        @foreach($topics as $id=>$name)<option value="{{ $id }}" @selected((int)old('category_id',$data['category_id']??0)===$id)>{{ $name }}</option>@endforeach
                    </select></label>
                    <label>Dodatkowe kategorie<select name="categories[]" multiple size="7">
                        @foreach($topics as $id=>$name)<option value="{{ $id }}" @selected(in_array($id,old('categories',$data['categories']??[])))>{{ $name }}</option>@endforeach
                    </select></label>
                    <x-ui.field name="specialties" label="Specjalizacje" :value="$data['specialties'] ?? ''" maxlength="300" />
                    @break
                @case(4)
                    <label>Główna lokalizacja<select name="location_id" required><option value="">Wybierz lokalizację</option>
                        @foreach($locations as $id=>$name)<option value="{{ $id }}" @selected((int)old('location_id',$data['location_id']??0)===$id)>{{ $name }}</option>@endforeach
                    </select></label>
                    <label>Obsługiwane dzielnice i miejscowości<select name="areas[]" multiple size="6">
                        @foreach($locations as $id=>$name)<option value="{{ $id }}" @selected(in_array($id,old('areas',$data['areas']??[])))>{{ $name }}</option>@endforeach
                    </select></label>
                    <x-ui.field name="radius_km" type="number" label="Promień dojazdu (km)" :value="$data['radius_km'] ?? ''" min="1" max="100" />
                    <x-ui.field name="coverage" label="Opis obszaru obsługi" :value="$data['coverage'] ?? ''" maxlength="250" />
                    <x-ui.field name="address" label="Dokładny adres punktu usługowego" :value="$data['address'] ?? ''" maxlength="160" />
                    <div class="company-form-grid">
                        <x-ui.field name="lat" label="Szerokość geograficzna" :value="$data['lat'] ?? ''" />
                        <x-ui.field name="lng" label="Długość geograficzna" :value="$data['lng'] ?? ''" />
                    </div>
                    <label class="operation-confirm"><input type="checkbox" name="show_address" value="1" @checked(old('show_address',$data['show_address']??false))>
                        Publikuj dokładny adres i podane współrzędne punktu usługowego</label>
                    @break
                @case(5)
                    <x-ui.field name="phone" type="tel" label="Publiczny numer telefonu" :value="$data['phone'] ?? ''" maxlength="16" />
                    <x-ui.field name="email" type="email" label="Publiczny adres e-mail" :value="$data['email'] ?? ''" maxlength="254" />
                    <x-ui.field name="website" type="url" label="Strona internetowa firmy" :value="$data['website'] ?? ''" maxlength="350" />
                    <x-ui.field name="social" type="url" label="Profil społecznościowy HTTPS" :value="$data['social'] ?? ''" maxlength="350" />
                    @break
                @case(7)
                    <x-ui.field name="description" type="textarea" label="Opis działalności" :value="$data['description'] ?? ''" minlength="30" maxlength="7000" required />
                    @break
                @case(9)
                    @include('business.hours',['data'=>$data,'exceptions'=>true])
                    @break
                @case(10)
                    <dl class="company-detail-facts">
                        <div><dt>Nazwa</dt><dd>{{ $data['name'] ?? ' — ' }}</dd></div>
                        <div><dt>Kategoria</dt><dd>{{ $topics[$data['category_id']??0] ?? 'Do uzupełnienia' }}</dd></div>
                        <div><dt>Lokalizacja</dt><dd>{{ $locations[$data['location_id']??0] ?? 'Do uzupełnienia' }}</dd></div>
                        <div><dt>Usługi</dt><dd>{{ $counts['service'] ?? 0 }}</dd></div>
                        <div><dt>Realizacje</dt><dd>{{ $counts['project'] ?? 0 }}</dd></div>
                    </dl>
                    @if(!empty($data['description']))<p class="company-text">{{ $data['description'] }}</p>@endif
                    <p class="meta">Po akceptacji moderatora zatwierdzone dane zastąpią publiczną wersję wizytówki.</p>
                    @break
            @endswitch
            <div class="wizard-actions"><x-ui.button type="submit">{{ $step === 10 ? 'Wyślij do moderacji' : 'Zapisz i przejdź dalej' }}</x-ui.button></div>
            </form>
        @endif
        </section>
    </div>
</x-layouts.account>

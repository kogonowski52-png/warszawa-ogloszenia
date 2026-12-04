<x-layouts.admin title="Polityka i limity publikacji">
    <section class="panel account-panel">
        <form class="listing-filters" action="{{ route('admin.listings.policy') }}" method="get">
            <div class="field"><label for="policy_category">Kategoria</label><select id="policy_category" name="category">
                @foreach($categories as $category)<option value="{{ $category->id }}" @selected($category->id===$selection)>{{ $category->name }}</option>@endforeach
            </select></div>
            <x-ui.button type="submit" secondary>Otwórz kategorię</x-ui.button>
        </form>
    </section>
    <form class="panel account-panel account-form" method="post" action="{{ route('admin.listings.policy.save') }}" data-account-form>
        @csrf <input type="hidden" name="category_id" value="{{ $selection }}">
        <h2>Publikacja i moderacja</h2>
        <div class="input-grid">
            <div class="field"><label for="moderated">Nowe oferty</label><select name="moderated" id="moderated"><option value="1" @selected($policy['moderated'])>Skieruj do moderacji</option><option value="0" @selected(!$policy['moderated'])>Publikuj automatycznie, jeśli dozwolone</option></select></div>
            <x-ui.field name="fee" label="Opłata w PLN" :value="\App\Modules\Listings\ListingPrice::input($policy['fee_grosze'])" inputmode="decimal" />
            <div class="field"><label for="duration">Okres publikacji</label><select name="duration" id="duration">@foreach([7,14,30,60,90] as $days)<option value="{{ $days }}" @selected($policy['duration']===$days)>{{ $days }} dni</option>@endforeach</select></div>
            <x-ui.field name="renewals" label="Limit odnowień" type="number" min="0" max="20" :value="$policy['renewals']" required />
        </div>
        <div class="input-grid">
            @foreach(['active_limit'=>'Limit aktywnych · prywatne','free_per_month'=>'Darmowe na okres · prywatne','photos'=>'Maks. zdjęć · prywatne','min_photos'=>'Wymagane zdjęcia'] as $key=>$label)
                <x-ui.field :name="$key" :label="$label" type="number" min="0" :value="$policy[$key]" required />
            @endforeach
            @foreach(['company_active_limit'=>['active_limit','Limit aktywnych · firmowe'],'company_free_per_month'=>['free_per_month','Darmowe na okres · firmowe'],'company_photo_limit'=>['photos','Maks. zdjęć · firmowe']] as $name=>[$key,$label])
                <x-ui.field :name="$name" :label="$label" type="number" min="0" :value="$companyPolicy[$key]" required />
            @endforeach
        </div>
        <h2>Odnowienie i okres naliczania limitów</h2>
        <div class="input-grid">
            <x-ui.field name="renewal_fee" label="Osobna opłata za odnowienie w PLN" :value="isset($policy['renewal_fee_grosze']) ? \App\Modules\Listings\ListingPrice::input($policy['renewal_fee_grosze']) : ''" inputmode="decimal" />
            <label>Okres po odnowieniu<select name="renewal_duration">@foreach([7,14,30,60,90] as $days)<option value="{{ $days }}" @selected(($policy['renewal_duration'] ?? $policy['duration']) === $days)>{{ $days }} dni</option>@endforeach</select></label>
            <x-ui.field name="quota_days" label="Dni naliczania limitu bezpłatnych" type="number" min="7" max="90" :value="$policy['quota_days'] ?? 30" required />
        </div>
        <fieldset class="check-list"><legend>Limity wybranego planu firmowego</legend><div class="input-grid">
            <label>Pakiet<select name="plan"><option value="">Wybierz pakiet</option>@foreach(['free'=>'Podstawowy','premium'=>'Premium','business'=>'Business','pro'=>'Pro'] as $code=>$label)<option value="{{ $code }}">{{ $label }}</option>@endforeach</select></label>
            <x-ui.field name="plan_active_limit" label="Limit aktywnych tego planu" type="number" min="1" max="120" />
            <x-ui.field name="plan_photos" label="Limit zdjęć tego planu" type="number" min="0" max="30" />
            <x-ui.field name="plan_free" label="Bezpłatne publikacje tego planu" type="number" min="0" max="240" />
        </div></fieldset>
        <fieldset class="check-list"><legend>Dopuszczalne rodzaje</legend><div class="input-grid">
            @foreach(config('listings.types') as $value=>$label)<label><input type="checkbox" name="allowed[]" value="{{ $value }}" @checked(in_array($value,$policy['allowed'],true))> {{ $label }}</label>@endforeach
        </div></fieldset>
        <x-ui.button type="submit">Zapisz politykę</x-ui.button>
    </form>
</x-layouts.admin>

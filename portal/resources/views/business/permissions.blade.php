<details class="company-filter-more" @if($selected!==null)open @endif><summary>Ogranicz domyślne uprawnienia roli</summary>
    <label class="operation-confirm"><input type="checkbox" name="limited" value="1" @checked($selected!==null)> Użyj poniższego wyboru</label>
    <div class="company-checks">
        @foreach(\App\Modules\Companies\CompanyAccess::CAPABILITIES as $key=>$label)
            @unless(in_array($key,['team','ownership'],true))<label><input type="checkbox" name="capabilities[]" value="{{ $key }}" @checked(in_array($key,$selected??[],true))> {{ $label }}</label>@endunless
        @endforeach
    </div>
</details>

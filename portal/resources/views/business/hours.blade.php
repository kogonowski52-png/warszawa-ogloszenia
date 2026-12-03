<label>Tryb pracy<select name="hours_mode"><option value="">Godziny do uzgodnienia z firmą</option>
    @foreach(\App\Modules\Companies\CompanyHours::MODES as $key=>$label)<option value="{{ $key }}" @selected(old('hours_mode',$data['hours_mode']??null)===$key)>{{ $label }}</option>@endforeach
</select></label>
<p class="meta">Format 09:00-17:00. Dodaj przedziały po przecinku, aby uwzględnić przerwy. Puste pole w harmonogramie oznacza dzień zamknięty.</p>
<div class="company-form-grid">
    @foreach(\App\Modules\Companies\CompanyHours::DAYS as $day=>$name)
        <label>{{ $name }}<input name="weekly[{{ $day }}]" value="{{ old('weekly.'.$day,\App\Modules\Companies\CompanyHours::text($data['weekly'][$day]??[])) }}" placeholder="09:00-17:00" maxlength="55"></label>
    @endforeach
</div>
@if($exceptions)
    <details class="company-filter-more" @if(!empty($data['holidays']))open @endif><summary>Wyjątki i święta</summary>
        <p class="meta">Podaj datę i godziny. Sama data oznacza zamknięcie.</p>
        @php($exceptions = array_values(array_map(fn($day,$hours)=>[$day,$hours],array_keys($data['holidays']??[]),$data['holidays']??[])))
        @for($i=0;$i<12;$i++)
            <div class="company-form-grid"><label>Data wyjątku {{ $i+1 }}<input type="date" name="holidays[{{ $i }}][day]" value="{{ old('holidays.'.$i.'.day',$exceptions[$i][0]??'') }}"></label>
                <label>Godziny wyjątku {{ $i+1 }}<input name="holidays[{{ $i }}][hours]" maxlength="55" value="{{ old('holidays.'.$i.'.hours',\App\Modules\Companies\CompanyHours::text($exceptions[$i][1]??[])) }}"></label></div>
        @endfor
    </details>
@endif

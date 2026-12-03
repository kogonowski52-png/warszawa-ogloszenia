<fieldset class="jobs-estimate-item" data-estimate-row>
    <legend>Pozycja kosztorysu</legend>
    <div class="jobs-field-grid">
        <label class="jobs-field">Nazwa<input name="items[{{ $index }}][name]" value="{{ $item['name'] ?? '' }}" maxlength="100"></label>
        <label class="jobs-field">Rodzaj<select name="items[{{ $index }}][group]">@foreach(\App\Modules\ServiceRequests\RequestEstimate::GROUPS as $value=>$label)<option value="{{ $value }}" @selected(($item['group'] ?? 'labor')===$value)>{{ $label }}</option>@endforeach</select></label>
        <label class="jobs-field">Jednostka<input name="items[{{ $index }}][unit]" value="{{ $item['unit'] ?? '' }}" maxlength="24" placeholder="np. mb"></label>
        <label class="jobs-field">Ilość<input name="items[{{ $index }}][quantity]" value="{{ $item['quantity'] ?? '' }}" inputmode="decimal"></label>
        <label class="jobs-field">Cena jednostkowa (zł)<input name="items[{{ $index }}][price]" value="{{ $item['price'] ?? '' }}" inputmode="decimal"></label>
        <label class="jobs-field">Podatek VAT<select name="items[{{ $index }}][vat]"><option value="">Niewskazany</option>@foreach(['23'=>'23%','8'=>'8%','5'=>'5%','0'=>'0%','zw'=>'Zwolnione','np'=>'Nie podlega'] as $value=>$label)<option value="{{ $value }}" @selected((string)($item['vat'] ?? '')===(string)$value)>{{ $label }}</option>@endforeach</select></label>
        <label class="jobs-field jobs-full">Opis pozycji<input name="items[{{ $index }}][description]" value="{{ $item['description'] ?? '' }}" maxlength="280"></label>
    </div>
    <button class="btn secondary" type="button" data-estimate-remove hidden>Usuń pozycję</button>
</fieldset>

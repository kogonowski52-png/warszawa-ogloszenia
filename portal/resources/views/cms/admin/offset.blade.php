<label>Przesunięcie UTC przy powtarzającej się godzinie<select name="{{ $name }}">
    <option value="">Automatyczne</option><option value="+01:00" @selected(($value ?? null)==='+01:00')>UTC+01:00</option>
    <option value="+02:00" @selected(($value ?? null)==='+02:00')>UTC+02:00</option>
</select></label>

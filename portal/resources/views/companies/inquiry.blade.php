<x-layouts.account :title="($input['mode'] ?? 'quote')==='quote' ? 'Poproś o wycenę' : 'Napisz do firmy'" focus-mode>
    <section class="panel account-panel company-form">
        <h2>{{ $site->name }}</h2>
        <p class="meta">Wiadomość trafi do skrzynki firmy. Preferowany termin jest informacją do uzgodnienia z wykonawcą.</p>
        <form class="account-form" method="post" enctype="multipart/form-data" action="{{ route('companies.contact',$site->public_id) }}">
            @csrf<input type="hidden" name="key" value="{{ old('key',(string)\Illuminate\Support\Str::uuid()) }}">
            <input type="hidden" name="mode" value="{{ $input['mode'] ?? 'quote' }}">
            <label>Usługa<select name="service"><option value="">Kontakt ogólny</option>
                @foreach($services as $item)<option value="{{ $item->public_id }}" @selected(old('service',$input['service']??null)===$item->public_id)>{{ \App\Modules\Companies\CompanyData::decode($item->public_data)['title'] }}</option>@endforeach
            </select></label>
            <x-ui.field name="body" type="textarea" label="Opisz, czego potrzebujesz" minlength="5" maxlength="2200" required />
            @if(($input['mode'] ?? 'quote')==='quote')
                <div class="company-form-grid">
                    <label>Lokalizacja prac<select name="location_id"><option value="">Wybierz opcjonalnie</option>
                        @foreach($locations as $id=>$name)<option value="{{ $id }}" @selected((int)old('location_id')===$id)>{{ $name }}</option>@endforeach
                    </select></label>
                    <x-ui.field name="budget" label="Orientacyjny budżet (PLN)" maxlength="16" />
                    <x-ui.field name="requested_on" type="date" label="Preferowany termin" />
                </div>
            @endif
            <label>Zdjęcia<input name="images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple></label>
            <div class="wizard-actions"><x-ui.button type="submit">Wyślij do firmy</x-ui.button><a class="text-link" href="{{ \App\Modules\Companies\CompanyData::url($site) }}">Wróć do wizytówki</a></div>
        </form>
    </section>
</x-layouts.account>

<x-identity.shell title="Zgłoś ogłoszenie" :intro="$listing->title">
    <form class="account-form" method="post" action="{{ route('reports.store',$listing->public_id) }}" data-account-form>
        @csrf
        <div class="field"><label for="report_reason">Powód zgłoszenia</label><select id="report_reason" name="reason" required><option value="">Wybierz powód</option>
            @foreach(config('listings.reasons') as $key=>$label)<option value="{{ $key }}" @selected(old('reason')===$key)>{{ $label }}</option>@endforeach
        </select></div>
        <x-ui.field name="description" label="Uzasadnienie zgłoszenia" type="textarea" rows="6" minlength="20" maxlength="1500" required hint="Wskaż problem i podaj informacje potrzebne do oceny. Nie wpisuj danych osób trzecich." />
        <x-ui.field name="contact" label="Adres e-mail do kontaktu (opcjonalnie)" type="email" maxlength="254" />
        <div hidden><label for="website">Strona internetowa</label><input id="website" type="text" name="website" tabindex="-1" autocomplete="off"></div>
        <label class="operation-confirm"><input type="checkbox" name="belief" value="1" required> Składam zgłoszenie w dobrej wierze.</label>
        <x-ui.button type="submit">Prześlij zgłoszenie</x-ui.button>
    </form>
</x-identity.shell>

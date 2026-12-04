@if($section === 'ceny')
<section class="panel finance-form finance-section"><h2>Dodaj wersję ceny</h2>
    <form method="post" class="account-form" action="{{ route('admin.finance.mutate','price') }}">@csrf
        <div class="finance-fields">
            <label>Produkt <select name="product_id" required>@foreach($products as $product)<option value="{{ $product->id }}">{{ $product->name }}</option>@endforeach</select></label>
            <label>Wersja stawki VAT <select name="tax_id" required>@foreach($taxes as $tax)<option value="{{ $tax->id }}">{{ $tax->code }} · {{ $tax->effective_at }}</option>@endforeach</select></label>
            <x-ui.field name="gross" label="Brutto w groszach" type="number" min="1" max="10000000" required />
            <x-ui.field name="starts_at" label="Obowiązuje od, czas Warszawy" type="datetime-local" required />
            <x-ui.field name="ends_at" label="Obowiązuje do, czas Warszawy" type="datetime-local" />
            <x-ui.field name="category_id" label="Identyfikator kategorii" type="number" min="1" />
            <label>Rodzaj konta <select name="account_type"><option value="">Wszystkie</option><option value="private">Prywatne</option><option value="company">Firmowe</option></select></label>
            <label>Pakiet firmy <select name="company_tier"><option value="">Wszystkie</option>@foreach(['free','premium','business','pro'] as $tier)<option>{{ $tier }}</option>@endforeach</select></label>
        </div>
        <x-ui.button type="submit">Dodaj cenę</x-ui.button>
    </form>
</section>
@elseif($section === 'kupony')
<section class="panel finance-form finance-section"><h2>Nowy kupon</h2>
    <form method="post" class="account-form" action="{{ route('admin.finance.mutate','coupon') }}">@csrf
        <div class="finance-fields">
            <x-ui.field name="code" label="Kod rabatowy" pattern="[A-Z0-9_-]{3,32}" maxlength="32" required />
            <label>Rodzaj <select name="kind"><option value="percent">Procentowy</option><option value="fixed">Kwotowy</option><option value="free">Bezpłatna funkcja</option></select></label>
            <x-ui.field name="value" type="number" label="Wartość w groszach lub punktach bazowych" min="1" value="1000" required />
            <x-ui.field name="max_uses" type="number" label="Łączny limit użyć" min="1" value="100" required />
            <x-ui.field name="per_user" type="number" label="Limit na konto" min="1" value="1" required />
            <x-ui.field name="min_gross" type="number" label="Minimalne zamówienie w groszach" min="0" value="0" required />
            <x-ui.field name="max_discount" type="number" label="Maksymalny rabat w groszach" min="1" />
            <x-ui.field name="starts_at" label="Początek, czas Warszawy" type="datetime-local" required />
            <x-ui.field name="ends_at" label="Koniec, czas Warszawy" type="datetime-local" required />
            <label>Produkty objęte kuponem <select name="scope[skus][]" multiple>@foreach($products as $product)<option value="{{ $product->sku }}">{{ $product->name }}</option>@endforeach</select></label>
            <label>Produkty wyłączone <select name="scope[exclude][]" multiple>@foreach($products as $product)<option value="{{ $product->sku }}">{{ $product->name }}</option>@endforeach</select></label>
            <label>Rodzaje kont <select name="scope[accounts][]" multiple><option value="private">Prywatne</option><option value="company">Firmowe</option></select></label>
            <label>Kategoria <input type="number" min="1" name="category_scope"></label>
            <label>Identyfikator konta <input type="number" min="1" name="user_scope"></label>
        </div>
        <label class="finance-choice"><input type="checkbox" name="first_purchase_only" value="1"> Tylko pierwsze zamówienie</label>
        <label class="finance-choice"><input type="checkbox" name="stackable" value="1"> Zezwalaj na łączenie kuponów</label>
        <x-ui.button type="submit">Utwórz kupon</x-ui.button>
    </form>
</section>
@elseif($section === 'podatki')
<section class="panel finance-form finance-section"><h2>Propozycja danych sprzedawcy</h2>
    <form method="post" class="account-form" action="{{ route('admin.finance.mutate','seller') }}">@csrf
        <div class="finance-fields">
            <label>Środowisko <select name="seller[environment]"><option value="SANDBOX">Sandbox</option><option value="LIVE">Produkcja</option>@if(app()->environment('testing'))<option value="AUTOMATED_TEST">Test automatyczny</option>@endif</select></label>
            <x-ui.field name="effective_at" label="Obowiązuje od, czas Warszawy" type="datetime-local" required />
            <label>Nazwa <input name="seller[name]" maxlength="160" required></label><label>NIP <input name="seller[nip]" inputmode="numeric" pattern="[0-9]{10}" required></label>
            <label>Ulica i numer <input name="seller[line]" maxlength="160" required></label><label>Kod pocztowy <input name="seller[postal]" pattern="[0-9]{2}-[0-9]{3}" required></label>
            <label>Miejscowość <input name="seller[city]" maxlength="100" required></label><label>Kontakt <input name="seller[contact]" type="email" required></label>
            <label>Status VAT <select name="seller[vat]"><option value="active">Czynny</option><option value="exempt">Zwolniony</option></select></label>
            <label>Podstawa zwolnienia <input name="seller[exemption]" maxlength="250"></label>
            <label>Faktury <select name="seller[invoice]"><option value="company">B2B</option><option value="both">B2B i B2C</option><option value="none">Dokumenty informacyjne</option></select></label>
            <label>KSeF <select name="seller[ksef]"><option value="none">Poza obowiązkiem według konfiguracji</option><option value="company">Faktury krajowe B2B</option></select></label>
            <label>Rachunek bankowy <input name="seller[bank]" inputmode="numeric" pattern="[0-9]{26}" required></label>
            <label>Adres warunków zakupu HTTPS <input name="seller[terms_url]" type="url" required></label>
            <label>Wersja warunków <input name="seller[terms_version]" maxlength="30" required></label>
        </div>
        <label class="finance-choice"><input type="checkbox" name="seller[legal_review]" value="1" required> Wprowadzam dane sprawdzone z właścicielem i księgowością.</label>
        <x-ui.button type="submit">Przekaż do zatwierdzenia</x-ui.button>
    </form>
</section>
<section class="panel finance-form finance-section"><h2>Stawki VAT</h2>
    <ul class="finance-list">@foreach($taxes as $tax)<li>{{ $tax->code }} · od {{ $tax->effective_at }} UTC @if($tax->exemption) · {{ $tax->exemption }}@endif</li>@endforeach</ul>
    <form method="post" class="account-form" action="{{ route('admin.finance.mutate','tax') }}">@csrf
        <div class="finance-fields">
            <label>Stawka <select name="code">@foreach(array_keys(\App\Modules\Finance\InvoiceXml::RATES) as $rate)<option value="{{ $rate }}">{{ $rate }}</option>@endforeach</select></label>
            <x-ui.field name="effective_at" label="Obowiązuje od, czas Warszawy" type="datetime-local" required />
            <x-ui.field name="exemption" label="Podstawa zwolnienia" maxlength="250" />
        </div>
        <x-ui.button type="submit">Dodaj wersję stawki</x-ui.button>
    </form>
</section>
@elseif($section === 'uzgadnianie')
<section class="panel finance-form finance-section"><h2>Import rozliczeń operatora</h2>
    <p class="meta">CSV średnikowe, maksymalnie 500 wierszy. Użyj pól entry, transaction, kind, gross, fee, net, date. Kwoty w groszach.</p>
    <form method="post" enctype="multipart/form-data" class="account-form" action="{{ route('admin.finance.mutate','settlements') }}">@csrf
        <div class="finance-fields">
            <label>Operator <select name="operator"><option value="p24">Przelewy24</option><option value="payu">PayU</option></select></label>
            <label>Środowisko <select name="mode"><option value="SANDBOX">Sandbox</option><option value="LIVE">Produkcja</option></select></label>
            <x-ui.field name="merchant" label="Identyfikator sprzedawcy u operatora" required inputmode="numeric" pattern="[0-9]{1,18}" />
            <label>Plik CSV <input type="file" name="file" accept=".csv,text/csv" required></label>
        </div>
        <x-ui.button type="submit">Importuj zestawienie</x-ui.button>
    </form>
</section>
@endif

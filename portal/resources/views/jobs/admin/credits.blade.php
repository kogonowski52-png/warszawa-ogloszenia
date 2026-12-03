<x-layouts.admin title="Kredyty wykonawców">
    <div class="jobs-flow">@include('jobs.admin.nav')
        <section class="panel jobs-content"><h2>Wybierz firmę</h2>
            <form class="jobs-sort" method="get" action="{{ route('jobs.admin.credits') }}">
                <label class="jobs-field">Identyfikator firmy<input name="company" list="available-credit-companies" maxlength="26" value="{{ $site?->public_id }}" required></label>
                <datalist id="available-credit-companies">@foreach($recent as $item)<option value="{{ $item->public_id }}">{{ $item->name }}</option>@endforeach</datalist>
                <x-ui.button secondary type="submit">Otwórz przydziały</x-ui.button>
            </form>
        </section>
        @if($site)
            <section class="panel jobs-content"><h2>Przydziały · {{ $site->name }}</h2>@include('jobs.grant-table')
                <form class="jobs-form" method="post" action="{{ route('jobs.admin.grant',$site->public_id) }}">@csrf<input name="key" type="hidden" value="{{ $key }}">
                    <div class="jobs-field-grid">
                        <label class="jobs-field">Pochodzenie<select name="source"><option value="administration">Przydział administracyjny</option><option value="free">Przydział bezpłatny</option></select></label>
                        <label class="jobs-field">Uprawnienie<select name="kind"><option value="contact">Kontakt</option><option value="answer">Odpowiedź</option></select></label>
                        <label class="jobs-field">Liczba jednostek<input name="units" type="number" min="1" max="1000" value="1" required></label>
                        <label class="jobs-field">Ważność w dniach<input name="days" type="number" min="1" max="730" value="30" required></label>
                    </div><label class="jobs-field">Powód przydziału<textarea name="reason" required minlength="8" maxlength="600"></textarea></label>
                    <x-ui.button type="submit">Przyznaj uprawnienia</x-ui.button>
                </form>
                @foreach($grants as $grant)<details><summary>Korekta przydziału #{{ $grant->id }}</summary>
                    <form class="jobs-form" method="post" action="{{ route('jobs.admin.adjust',[$site->public_id,$grant->id]) }}">@csrf
                        <input name="key" type="hidden" value="{{ (string)\Illuminate\Support\Str::uuid() }}">
                        <label class="jobs-field">Zmiana liczby jednostek<input name="difference" type="number" min="-1000" max="1000" required></label>
                        <label class="jobs-field">Uzasadnienie<input name="reason" minlength="8" maxlength="600" required></label>
                        <x-ui.button secondary type="submit">Zapisz korektę</x-ui.button>
                    </form>
                </details>@endforeach
            </section>
            <section class="panel jobs-content"><h2>Rejestr operacji</h2>@include('jobs.ledger')</section>
        @endif
    </div>
</x-layouts.admin>

<x-layouts.account title="Szablony i statystyki rozmów" focus-mode>
    <section class="panel account-panel"><h2>Zapytania z ostatnich 30 dni</h2>
        <div class="message-metrics"><div><strong>{{ $stats->inquiries }}</strong> Zapytania</div><div><strong>{{ $stats->inquiries ? round(100*$stats->replies/$stats->inquiries).'%' : '—' }}</strong> Z odpowiedzią</div>
            <div><strong>{{ $stats->seconds !== null ? round($stats->seconds/60).' min' : '—' }}</strong> Średni czas pierwszej odpowiedzi</div></div>
        @foreach($offers as $offer)<p>{{ $offer->title }} · {{ $offer->quantity }}</p>@endforeach
    </section>
    <section class="panel account-panel"><h2>Własne odpowiedzi</h2>
        @foreach($templates as $template)<details class="message-template"><summary>{{ $template->name }}</summary>
            <form class="account-form" method="post" action="{{ route('messages.templates.save') }}">@csrf<input type="hidden" name="id" value="{{ $template->id }}">
                <x-ui.field name="name" :id="'template-name-'.$template->id" label="Nazwa" :value="$template->name" maxlength="60" required />
                <x-ui.field name="body" :id="'template-body-'.$template->id" type="textarea" label="Treść odpowiedzi" :value="$template->body" maxlength="1000" required />
                <x-ui.button type="submit" secondary>Zapisz zmiany</x-ui.button></form>
            <form method="post" action="{{ route('messages.templates.delete',$template->id) }}">@csrf @method('DELETE')<x-ui.button type="submit" secondary>Usuń szablon</x-ui.button></form>
        </details>@endforeach
        <form class="account-form" method="post" action="{{ route('messages.templates.save') }}">@csrf
            <x-ui.field name="name" id="template-name" label="Nazwa nowego szablonu" maxlength="60" required />
            <x-ui.field name="body" id="template-body" type="textarea" label="Treść nowej odpowiedzi" maxlength="1000" required />
            <x-ui.button type="submit">Dodaj szablon</x-ui.button>
        </form>
    </section>
</x-layouts.account>

<x-identity.shell title="Status zgłoszenia">
    <p class="meta">Identyfikator · {{ $reportId }}</p>
    @if(session('receipt'))<p class="history-row">Jednorazowy podgląd kodu dostępu<br><code>{{ session('receipt') }}</code></p>@endif
    @if(!$report)
        <form class="account-form" method="post" action="{{ route('reports.unlock',$reportId) }}" data-account-form>
            @csrf <x-ui.field name="code" label="Kod dostępu" type="password" maxlength="48" required /><x-ui.button type="submit">Sprawdź status</x-ui.button>
        </form>
    @else
        <dl class="details-list">
            <div><dt>Powód</dt><dd>{{ config('listings.reasons.'.$report->reason) }}</dd></div>
            <div><dt>Status</dt><dd>{{ ['open'=>'Przyjęte','dismissed'=>'Oddalone','resolved'=>'Rozstrzygnięte','appealed'=>'W odwołaniu'][$report->status] }}</dd></div>
            @if($report->decision)<div><dt>Decyzja</dt><dd>{{ $report->decision }}</dd></div>@endif
        </dl>
        @if(in_array($report->status,['dismissed','resolved'],true) && !$report->appeal)
            <form class="account-form" method="post" action="{{ route('reports.appeal',$reportId) }}" data-account-form>
                @csrf <x-ui.field name="appeal" label="Uzasadnienie odwołania" type="textarea" minlength="20" maxlength="1000" required />
                <x-ui.button type="submit" secondary>Złóż odwołanie</x-ui.button>
            </form>
        @endif
    @endif
</x-identity.shell>

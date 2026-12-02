<x-layouts.admin title="Zgłoszenia nadużyć">
    <section class="panel account-panel">
        <form class="listing-filters" action="{{ route('admin.listings.reports') }}" method="get">
            <div class="field"><label for="report_status">Status</label><select name="status" id="report_status"><option value="">Wszystkie</option>@foreach(['open'=>'Przyjęte','appealed'=>'W odwołaniu','resolved'=>'Rozstrzygnięte','dismissed'=>'Oddalone'] as $value=>$name)<option value="{{ $value }}" @selected($status===$value)>{{ $name }}</option>@endforeach</select></div>
            <x-ui.button type="submit" secondary>Filtruj zgłoszenia</x-ui.button>
        </form>
    </section>
    @forelse($reports as $report)
        <article class="panel account-panel">
            <h2>{{ config('listings.reasons.'.$report->reason) }}</h2>
            <p class="meta"><a class="text-link" href="{{ route('admin.listings.show',$report->listing_public_id) }}">{{ $report->listing_title ?: 'Sprawdź ogłoszenie' }}</a> · {{ $report->public_id }}</p>
            <p class="description">{{ $report->description }}</p>
            @if($report->decision)<p class="history-row">{{ $report->decision }}</p>@endif
            @if($report->appeal)<p class="history-row">Odwołanie · {{ $report->appeal }}</p>@endif
            @if(in_array($report->status,['open','appealed'],true))
                <form class="account-form" method="post" action="{{ route('admin.listings.reports.resolve',$report->public_id) }}" data-account-form>
                    @csrf
                    <div class="field"><label for="status{{ $report->id }}">Rozstrzygnięcie</label><select name="status" id="status{{ $report->id }}"><option value="resolved">Uznaj zgłoszenie</option><option value="dismissed">Oddal zgłoszenie</option></select></div>
                    <x-ui.field name="decision" :id="'decision_'.$report->id" label="Uzasadnienie" type="textarea" minlength="10" maxlength="500" required />
                    <x-ui.field name="note" :id="'report_note_'.$report->id" label="Notatka wewnętrzna (opcjonalnie)" maxlength="500" />
                    <label class="operation-confirm"><input type="checkbox" name="confirm" value="1" required> Potwierdzam.</label>
                    <x-ui.button type="submit">Zapisz rozstrzygnięcie</x-ui.button>
                </form>
            @endif
        </article>
    @empty
        <x-ui.empty title="Brak zgłoszeń" description="Tutaj pojawią się zgłoszenia przesłane z publicznych ogłoszeń." />
    @endforelse
    {{ $reports->links('components.ui.pagination') }}
</x-layouts.admin>

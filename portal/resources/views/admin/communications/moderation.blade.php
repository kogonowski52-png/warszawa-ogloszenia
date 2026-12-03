<x-layouts.admin title="Moderacja komunikacji">
    @include('admin.communications.links')
    <section class="panel account-panel"><h2>Kolejka zgłoszeń</h2>
        <nav class="catalog-pills" aria-label="Stan zgłoszeń">@foreach(['open'=>'Otwarte','confirmed'=>'Potwierdzone','dismissed'=>'Oddalone'] as $value=>$text)
            <a href="{{ route('admin.communications.reports',['stan'=>$value]) }}" @if($state === $value)aria-current="page"@endif>{{ $text }}</a>@endforeach</nav>
        @forelse($reports as $report)<article class="notice-row"><div><h3>{{ $reasons[$report->reason] }}</h3><p class="meta">{{ $report->name }} · {{ \App\Modules\Messaging\MessageViews::time($report->created_at) }}</p></div>
            <a class="btn secondary" href="{{ route('admin.communications.evidence',$report->public_id) }}">Otwórz zgłoszenie</a></article>
        @empty<p class="meta">Brak zgłoszeń w tym stanie.</p>@endforelse
        <x-ui.pagination :paginator="$reports" />
    </section>
</x-layouts.admin>

<x-layouts.admin title="Dowód zgłoszenia">
    @include('admin.communications.links')
    <section class="panel account-panel"><h2>{{ $reasons[$report->reason] }}</h2>
        <p class="meta">Dostęp do wybranego fragmentu został zapisany w audycie.</p>
        @if($report->note)<blockquote class="report-evidence">{{ $report->note }}</blockquote>@endif
        <h3>Treść objęta zgłoszeniem</h3>
        @forelse($evidence as $item)
            <article class="report-evidence">
                <time class="meta">{{ \App\Modules\Messaging\MessageViews::time($item->created_at) }}</time><p>{{ $item->body ?: 'Wiadomość ze zdjęciem' }}</p>
                @foreach($photos->get($item->id, []) as $photo)
                    <a class="text-link" href="{{ route('admin.communications.evidence.file', [$report->public_id, $photo->public_id]) }}">Otwórz zdjęcie {{ $loop->iteration }}</a>
                @endforeach
            </article>
        @empty<p class="meta">Brak wiadomości w zakresie zgłoszenia.</p>@endforelse
        @if($report->state === 'open')
            <form method="post" action="{{ route('admin.communications.resolve',$report->public_id) }}" class="account-form">@csrf
                <label>Decyzja<select name="state"><option value="confirmed">Potwierdź zgłoszenie</option><option value="dismissed">Oddal zgłoszenie</option></select></label>
                <x-ui.field name="resolution" id="communication-resolution" type="textarea" label="Uzasadnienie" required maxlength="600" />
                <x-ui.button type="submit">Zapisz decyzję</x-ui.button>
            </form>
        @else<h3>Decyzja</h3><p>{{ $report->resolution }}</p><p class="meta">{{ \App\Modules\Messaging\MessageViews::time($report->resolved_at) }}</p>@endif
    </section>
</x-layouts.admin>

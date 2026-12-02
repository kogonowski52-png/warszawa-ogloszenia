<x-layouts.account title="Moje zgłoszenia">
    <section class="panel account-panel">
        @forelse($reports as $report)
            <p class="history-row"><a class="text-link" href="{{ route('reports.show',$report->public_id) }}">{{ config('listings.reasons.'.$report->reason) }}</a>
            <span class="meta">{{ ['open'=>'Przyjęte','dismissed'=>'Oddalone','resolved'=>'Rozstrzygnięte','appealed'=>'W odwołaniu'][$report->status] }}</span></p>
        @empty
            <p class="meta">Brak zgłoszeń.</p>
        @endforelse
        {{ $reports->links('components.ui.pagination') }}
    </section>
</x-layouts.account>

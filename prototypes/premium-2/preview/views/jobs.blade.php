@if($jobs->isNotEmpty())
    <section class="p-section p-jobs" aria-labelledby="p-jobs-title">
        <header class="p-section-head"><h2 id="p-jobs-title">Najnowsze zlecenia</h2><a class="p-text-link" href="{{ route('jobs.index') }}">Giełda zleceń <x-ui.icon name="arrow" :size="18" /></a></header>
        <div class="p-jobs-grid">
            @foreach($jobs as $item)@include('jobs.card')@endforeach
        </div>
        <a class="p-text-link p-new-job" href="{{ route('jobs.start') }}"><x-ui.icon name="plus" :size="18" /> Dodaj zlecenie</a>
    </section>
@endif

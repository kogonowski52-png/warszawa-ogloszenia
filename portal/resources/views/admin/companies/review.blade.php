<x-layouts.admin title="Ocena zgłoszonej opinii">
    @include('admin.companies.nav')
    <div class="company-admin-grid">
        <section class="panel account-panel">
            <h2>{{ $site->name }} · {{ $item->rating }}/5</h2>
            <p class="meta">{{ ['pending'=>'Oczekuje','published'=>'Opublikowana','rejected'=>'Odrzucona','hidden'=>'Ukryta'][$item->state] }} @if($item->flag) · Zbieżność treści lub wzmożona aktywność @endif</p>
            <p class="company-preline">{{ $item->body }}</p>
            @if($item->basis)<p class="meta">{{ \App\Modules\Companies\CompanyReviews::BASIS[$item->basis] ?? $item->basis }}</p>@endif
            @if($item->answer_pending)<h3>Odpowiedź firmy do oceny</h3><p class="company-preline">{{ $item->answer_pending }}</p>@endif
            @if($item->answer)<h3>Opublikowana odpowiedź</h3><p class="company-preline">{{ $item->answer }}</p>@endif
            @if($photos->isNotEmpty())
                <div class="company-gallery">
                    @foreach($photos as $photo)
                        <a href="{{ route('admin.companies.review.image', [$item->public_id,$photo->public_id,'podglad']) }}">
                            <img loading="lazy" src="{{ route('admin.companies.review.image', [$item->public_id,$photo->public_id,'miniatura']) }}" alt="Zdjęcie do opinii {{ $loop->iteration }}">
                        </a>
                    @endforeach
                </div>
            @endif
        </section>
        <section class="panel account-panel">
            <h2>Decyzja o opinii</h2>
            <form method="post" class="account-form" action="{{ route('admin.companies.review.decision', $item->public_id) }}">
                @csrf
                <label>Decyzja <select name="action">
                    <option value="publish">Opublikuj opinię</option><option value="reject">Odrzuć opinię</option><option value="hide">Ukryj opinię</option>
                    @if($item->answer_pending)<option value="accept_answer">Opublikuj odpowiedź firmy</option><option value="reject_answer">Odrzuć odpowiedź firmy</option>@endif
                </select></label>
                <label>Uzasadnienie <textarea name="reason" minlength="5" maxlength="600" required>{{ old('reason') }}</textarea></label>
                <button class="btn primary">Zapisz decyzję</button>
            </form>
            <h3>Historia moderacji</h3>
            @forelse($history as $event)
                <details class="company-evidence"><summary>{{ $event->created_at }} UTC · {{ $event->action }}</summary><pre>{{ $event->details }}</pre></details>
            @empty <p>Brak wcześniejszych decyzji.</p> @endforelse
        </section>
    </div>
</x-layouts.admin>

<x-layouts.admin title="Moderacja komentarzy redakcji">
    <nav class="cms-admin-actions" aria-label="Status komentarzy">@foreach(['pending'=>'Oczekujące','approved'=>'Zatwierdzone','rejected'=>'Odrzucone'] as $key=>$label)
        <a class="btn secondary" href="{{ route('admin.cms.comments',['state'=>$key]) }}" @if($state===$key) aria-current="page" @endif>{{ $label }}</a>@endforeach</nav>
    <div class="cms-admin-columns">
        <section class="panel cms-form"><h2>Komentarze</h2>
        @forelse($comments as $comment)<div><h3>{{ $comment->draft_title }}</h3><p>{{ $comment->body }}</p><small>{{ $comment->author_name }}</small>
            @include('cms.admin.comment-decision',['identifier'=>$comment->public_id])</div>@empty<p>Brak komentarzy w tej kolejce.</p>@endforelse{{ $comments->links() }}
        </section>
        <section class="panel cms-form"><h2>Zgłoszenia i odwołania</h2>
        @forelse($reports as $report)<div><strong>{{ $report->kind==='appeal' ? 'Odwołanie' : 'Zgłoszenie' }}</strong><p>{{ $report->reason }}</p><p>{{ $report->body }}</p>
            @include('cms.admin.comment-decision',['identifier'=>$report->public_id])</div>@empty<p>Brak otwartych spraw.</p>@endforelse{{ $reports->links() }}
        </section>
    </div>
</x-layouts.admin>

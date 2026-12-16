<x-layouts.account title="Moje komentarze">
    <div class="cms-form">@forelse($comments as $comment)
        <section class="panel cms-form"><h2>{{ $comment->draft_title }}</h2><p>{{ $comment->body }}</p>
            <p>{{ ['pending'=>'Do moderacji','approved'=>'Opublikowany','rejected'=>'Odrzucony'][$comment->state] }}</p>
            @if($comment->state==='rejected')<form method="post" class="cms-form" action="{{ route('cms.comments.report',[$comment->public_id,'appeal']) }}">@csrf
                <label>Uzasadnienie odwołania<input name="reason" minlength="5" maxlength="280" required></label><x-ui.button type="submit" secondary>Wyślij odwołanie</x-ui.button></form>@endif
        </section>
    @empty<p>Brak dodanych komentarzy.</p>@endforelse {{ $comments->links() }}</div>
</x-layouts.account>

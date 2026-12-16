<section class="cms-band" id="komentarze">
    <h2>Komentarze</h2><x-ui.form-feedback />
    @auth
    @if(auth()->user()->hasVerifiedEmail())
        <form class="panel cms-form" method="post" action="{{ route('cms.comments.post',$article->public_id) }}">@csrf
            <label>Twój komentarz<textarea name="message" rows="4" minlength="8" maxlength="1600" required></textarea></label>
            <div class="sr-only" aria-hidden="true"><label>Witryna<input name="website" tabindex="-1"></label></div>
            <label><span><input type="checkbox" name="terms" value="1" required> Akceptuję zasady moderacji i zobowiązuję się szanować innych czytelników.</span></label>
            <x-ui.button type="submit">Przekaż do moderacji</x-ui.button>
            <a class="text-link" href="{{ route('cms.comments.own') }}">Moje komentarze</a>
        </form>
    @endif
    @else <p><a class="text-link" href="{{ route('login') }}">Zaloguj się</a>, aby dodać komentarz.</p> @endauth
    @forelse($comments as $comment)
        <article class="panel cms-form"><div><strong>{{ $comment->author_name }}</strong> · <small>{{ \App\Modules\Advertising\Ads::warsaw($comment->created_at) }}</small></div>
            @if($comment->parent_id)<small>Odpowiedź w wątku</small>@endif<p>{{ $comment->body }}</p>
            @auth
                @unless($comment->parent_id)<details><summary>Odpowiedz</summary><form method="post" class="cms-form" action="{{ route('cms.comments.post',$article->public_id) }}">@csrf
                    <input type="hidden" name="parent" value="{{ $comment->public_id }}"><label>Treść odpowiedzi<textarea name="message" minlength="8" maxlength="1600" required></textarea></label>
                    <label><span><input type="checkbox" name="terms" value="1" required> Akceptuję zasady moderacji.</span></label>
                    <x-ui.button type="submit" secondary>Przekaż odpowiedź</x-ui.button></form></details>@endunless
                <details><summary>Zgłoś komentarz</summary><form method="post" class="cms-form" action="{{ route('cms.comments.report',[$comment->public_id,'report']) }}">@csrf
                    <label>Powód zgłoszenia<input name="reason" minlength="5" maxlength="280" required></label><x-ui.button type="submit" secondary>Zgłoś</x-ui.button></form></details>
            @endauth
        </article>
    @empty<p>Ten materiał nie ma zatwierdzonych komentarzy.</p>@endforelse
    {{ $comments->links() }}
</section>

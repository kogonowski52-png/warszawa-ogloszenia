<x-layouts.account :title="'Opinie · '.$site->name" focus-mode>
    @include('business.nav')
    <section class="panel account-panel"><h2>Opublikowane opinie</h2>
        @forelse($reviews as $item)<article class="company-review-row"><h3>{{ $item->name }} · {{ $item->rating }}/5</h3>
            <p class="company-text">{{ $item->body }}</p>
            @if($item->answer)<blockquote class="company-answer"><strong>Opublikowana odpowiedź</strong><p>{{ $item->answer }}</p></blockquote>@endif
            @if($item->answer_pending)<p class="meta">Odpowiedź oczekuje na decyzję.</p>@endif
            <form class="account-form" action="{{ route('business.reviews.answer',[$site->public_id,$item->public_id]) }}" method="post">@csrf
                <x-ui.field name="answer" :id="'answer-'.$item->public_id" type="textarea" label="Odpowiedź firmy" :value="$item->answer_pending ?? $item->answer ?? ''" required maxlength="1500" />
                <x-ui.button type="submit" secondary>Wyślij odpowiedź do moderacji</x-ui.button>
            </form>
        </article>@empty<p class="meta">Brak opublikowanych opinii.</p>@endforelse
        <x-ui.pagination :paginator="$reviews" />
    </section>
    <section class="panel account-panel company-form"><h2>Zaproś klienta do oceny</h2><p class="meta">Podaj adres konta osoby, która kontaktowała się z firmą w portalu.</p>
        <form class="account-form" action="{{ route('business.team.invite',$site->public_id) }}" method="post">@csrf<input type="hidden" name="kind" value="review">
            <x-ui.field name="email" type="email" label="E-mail klienta" required maxlength="254" />
            <x-ui.button type="submit" secondary>Wyślij zaproszenie do oceny</x-ui.button>
        </form>
    </section>
    @include('business.invite-history',['invites'=>$invites])
</x-layouts.account>

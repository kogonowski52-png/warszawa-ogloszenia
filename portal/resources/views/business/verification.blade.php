<x-layouts.account :title="'Weryfikacja · '.$site->name" focus-mode>
    @include('business.nav')
    <section class="panel account-panel company-form"><h2>Weryfikacja przedsiębiorstwa</h2>
        <p class="meta">Podaj informacje pozwalające operatorowi sprawdzić dane i prawo do reprezentowania firmy. Dokumenty tożsamości pozostaw w kanale uzgodnionym z moderatorem.</p>
        <form class="account-form" method="post" action="{{ route('business.verification.submit',$site->public_id) }}">@csrf
            <x-ui.field name="note" type="textarea" label="Podstawa weryfikacji" minlength="15" maxlength="900" required />
            <x-ui.button type="submit">Złóż wniosek o weryfikację</x-ui.button>
        </form>
    </section>
    <section class="panel account-panel"><h2>Historia spraw</h2>
        @forelse($requests as $item)
            <article class="company-review-row"><h3>{{ \App\Modules\Companies\CompanyCases::KINDS[$item->kind] }}</h3>
                <p class="meta">{{ \App\Modules\Companies\CompanyCases::STATES[$item->state] }} · {{ \App\Modules\Messaging\MessageViews::time($item->created_at) }}</p>
                @if($item->decision)<p class="company-text">{{ $item->decision }}</p>@endif
                @if($item->kind === 'ownership' && in_array($item->state, ['pending','details'], true))
                    <details class="company-evidence"><summary>Przekaż stanowisko w sprawie</summary>
                        <form class="account-form" method="post" action="{{ route('business.verification.dispute', [$site->public_id,$item->public_id]) }}">@csrf
                            <label>Stanowisko właściciela <textarea name="note" minlength="15" maxlength="900" required>{{ $item->owner_note }}</textarea></label>
                            <x-ui.button type="submit" secondary>Zapisz stanowisko</x-ui.button>
                        </form>
                    </details>
                @endif
                @if($item->expires_at)<p class="meta">Ważna do {{ \App\Modules\Messaging\MessageViews::time($item->expires_at) }}</p>@endif
            </article>
        @empty<p class="meta">Brak wniosków.</p>@endforelse
    </section>
    <section class="panel account-panel company-form"><h2>Przekazanie prawa do wizytówki</h2>
        <p class="meta">Odbiorca potwierdzi zaproszenie ze swojego konta. Przeniesienie zatwierdza administrator po sprawdzeniu prawa do zarządzania.</p>
        <form class="account-form" method="post" action="{{ route('business.team.invite',$site->public_id) }}">@csrf<input type="hidden" name="kind" value="transfer">
            <x-ui.field name="email" type="email" label="E-mail przyszłego właściciela" required maxlength="254" />
            <x-ui.button type="submit" secondary>Wyślij zaproszenie do przekazania</x-ui.button>
        </form>
    </section>
</x-layouts.account>

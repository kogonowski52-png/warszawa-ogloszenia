@if(in_array($job->state,['selected','in_progress'],true))
    @if($award->requested_by && $award->requested_by !== $party)
        <form method="post" action="{{ $actionUrl('agree') }}">@csrf<input type="hidden" name="date" value="{{ $award->requested_start }}"><x-ui.button type="submit">Zaakceptuj termin {{ $award->requested_start }}</x-ui.button></form>
    @elseif($award->requested_by)<p class="meta">Zaproponowany termin {{ $award->requested_start }} czeka na potwierdzenie.</p>@endif
    <form class="jobs-actions" method="post" action="{{ $actionUrl('propose') }}">@csrf
        <label class="jobs-field">Nowy termin<input type="date" name="date" required></label><x-ui.button secondary type="submit">Zaproponuj zmianę</x-ui.button>
    </form>
@endif
@if(in_array($job->state,['selected','in_progress','submitted'],true))
    <details><summary>Zgłoś problem z realizacją</summary>
        <form class="jobs-form" method="post" action="{{ $caseUrl }}">@csrf<input type="hidden" name="kind" value="dispute">
            <label class="jobs-field">Opis problemu<textarea name="reason" required minlength="8" maxlength="900"></textarea></label><x-ui.button secondary type="submit">Przekaż do obsługi</x-ui.button>
        </form>
    </details>
    <details><summary>Rezygnacja</summary><p class="meta">Zakończysz ten wybór i ponownie otworzysz zlecenie.</p>
        <form method="post" action="{{ $actionUrl('withdraw') }}">@csrf<x-ui.button secondary type="submit">Zrezygnuj z realizacji</x-ui.button></form>
    </details>
@endif

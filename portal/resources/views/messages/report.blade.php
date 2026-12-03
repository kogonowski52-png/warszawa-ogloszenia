<x-layouts.account title="Zgłoś nadużycie" focus-mode>
    <section class="panel account-panel"><h2>Zgłoszenie komunikacji</h2>
        <p class="meta">Moderator otrzyma wyłącznie fragment potrzebny do rozpatrzenia zgłoszenia.</p>
        <form class="account-form" action="{{ route('messages.report',$thread->public_id) }}" method="post">@csrf
            @if($position)<input type="hidden" name="surface" value="message"><input type="hidden" name="position" value="{{ $position }}">
            @else<label>Co zgłaszasz?<select name="surface"><option value="thread">Rozmowę</option><option value="user">Rozmówcę</option></select></label>@endif
            <label>Powód<select name="reason">@foreach($reasons as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></label>
            <x-ui.field name="note" id="message-report-note" type="textarea" label="Informacja dla moderatora" maxlength="600" />
            <div class="wizard-actions"><x-ui.button type="submit">Wyślij zgłoszenie</x-ui.button><x-ui.button :href="route('messages.show',$thread->public_id)" secondary>Wróć do rozmowy</x-ui.button></div>
        </form>
    </section>
</x-layouts.account>

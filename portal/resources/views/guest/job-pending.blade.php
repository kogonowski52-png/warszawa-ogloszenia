<x-layouts.account title="Potwierdź adres e-mail zlecenia" focus-mode>
    <section class="panel account-panel">
        <h2>{{ $draft['title'] ?? 'Nowe zlecenie' }}</h2>
        <p>Otrzymasz bezpieczny link do zarządzania zleceniem. Po potwierdzeniu adresu przekaż treść moderatorowi.</p>
        <div class="wizard-actions">
            <x-ui.button :href="route('jobs.editor', [$job->public_id, 10])" secondary>Wróć do kreatora</x-ui.button>
            @if(isset($draft['title'], $draft['budget_mode'], $draft['schedule'], $draft['public_listing']))
                <form method="post" action="{{ route('guest.job.link', $job->public_id) }}">
                    @csrf
                    <x-ui.button type="submit">Wyślij link potwierdzający</x-ui.button>
                </form>
            @endif
        </div>
        <details class="wizard-option">
            <summary>Popraw adres e-mail</summary>
            <form class="account-form" method="post" action="{{ route('guest.job.email', $job->public_id) }}">
                @csrf
                <x-ui.field name="email" label="Poprawny adres e-mail" type="email" autocomplete="email" required maxlength="254" />
                <x-ui.button secondary type="submit">Zapisz adres</x-ui.button>
            </form>
        </details>
    </section>
</x-layouts.account>

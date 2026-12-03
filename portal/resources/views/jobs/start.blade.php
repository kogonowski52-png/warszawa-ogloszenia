<x-layouts.public title="Dodaj zlecenie" noindex>
    <div class="wrap jobs-page">
        <x-ui.breadcrumb label="Dodaj zlecenie" :parents="['Giełda zleceń'=>route('jobs.index')]" />
        <div class="panel jobs-start jobs-content">
            <div><h1>Dodaj zlecenie</h1><p>Wybierz usługę i opisz zakres prac. Szkic możesz uzupełnić przed wysłaniem zlecenia do moderacji.</p></div>
            <x-ui.form-feedback />
            @if($resume)<div class="jobs-actions"><x-ui.button :href="route('jobs.editor',[$resume,1])">Wróć do szkicu</x-ui.button></div>@else
            <form method="post" action="{{ route('jobs.begin') }}">@csrf<input type="hidden" name="key" value="{{ $key }}"><x-ui.button type="submit">Wybierz usługę <x-ui.icon name="arrow" :size="17" /></x-ui.button></form>
            @endif
            @guest<p class="meta">Konto i potwierdzony adres e-mail będą potrzebne przed publikacją. Szkic gościa jest dostępny w tej przeglądarce przez 7 dni od ostatniej zmiany.</p>@endguest
        </div>
    </div>
</x-layouts.public>

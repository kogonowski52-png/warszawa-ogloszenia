<x-layouts.public title="Dodaj zlecenie" noindex>
    <div class="wrap jobs-page">
        <x-ui.breadcrumb label="Dodaj zlecenie" :parents="['Giełda zleceń'=>route('jobs.index')]" />
        <div class="panel jobs-start jobs-content">
            <div><h1>Dodaj zlecenie</h1><p>Wybierz usługę i opisz zakres prac. Szkic możesz uzupełnić przed wysłaniem zlecenia do moderacji.</p></div>
            <x-ui.form-feedback />
            @if($resume)
                <div class="jobs-actions"><x-ui.button :href="route('jobs.editor',[$resume,1])">Wróć do szkicu</x-ui.button></div>
            @else
                @if($guestPublications)
                    <form class="account-form" method="post" action="{{ route('guest.job.create') }}">
                        @csrf
                        <input type="hidden" name="key" value="{{ $guestKey }}">
                        @include('guest.fields')
                        <x-ui.button type="submit">Dodaj zlecenie bez konta <x-ui.icon name="arrow" :size="17" /></x-ui.button>
                    </form>
                @endif
                <form class="jobs-actions" method="post" action="{{ route('jobs.begin') }}">
                    @csrf
                    <input type="hidden" name="key" value="{{ $key }}">
                    <x-ui.button :secondary="$guestPublications" type="submit">{{ $guestPublications ? 'Rozpocznij szkic i zarejestruj się później' : 'Wybierz usługę' }} <x-ui.icon name="arrow" :size="17" /></x-ui.button>
                </form>
            @endif
            @guest
                @if($guestPublications)
                    <p class="meta">Potwierdź adres e-mail, aby przekazać zlecenie do moderacji.</p>
                    <a class="text-link" href="{{ route('guest.index') }}">Moje zlecenia bez konta</a>
                @else
                    <p class="meta">Do publikacji zlecenia będzie potrzebne zweryfikowane konto.</p>
                @endif
            @endguest
        </div>
    </div>
</x-layouts.public>

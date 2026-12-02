@if(session('recovery_codes'))
    <section class="recovery-panel" aria-label="Kody odzyskiwania">
        <h2>Zapisz kody odzyskiwania</h2>
        <p>Każdy kod działa raz. Zapisz je w bezpiecznym miejscu. Kody są wyświetlane tylko teraz.</p>
        <ul>@foreach(session('recovery_codes') as $code)<li><code>{{ $code }}</code></li>@endforeach</ul>
    </section>
@endif

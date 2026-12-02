<x-layouts.account title="Moje konto">
    <section class="panel">
        <h2>Profil konta</h2>
        <dl class="details-list">
            <div><dt>Nazwa</dt><dd>{{ auth()->user()->name }}</dd></div>
            <div><dt>Adres e-mail</dt><dd>{{ auth()->user()->email }}</dd></div>
        </dl>
    </section>
</x-layouts.account>

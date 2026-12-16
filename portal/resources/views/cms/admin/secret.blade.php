<x-layouts.admin title="Wydany token integracji">
    <section class="panel cms-form">
        <p>Skopiuj token teraz. Panel wyświetla go tylko przy wydaniu.</p>
        <label>Token integracji<textarea rows="3" readonly autocomplete="off">{{ $secret }}</textarea></label>
        <a class="btn secondary" href="{{ route('admin.cms.settings') }}">Wróć do ustawień</a>
    </section>
</x-layouts.admin>

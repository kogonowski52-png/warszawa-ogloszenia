<x-layouts.admin title="Podgląd zmiany kategorii">
    <section class="panel">
        <h2>{{ $category->name }} → {{ $requested['name'] }}</h2>
        <p>W tej gałęzi znajduje się {{ $numberOfListings }} ogłoszeń. Portal zachowa rekordy i przypisania.</p>
        @if($category->slug !== $requested['slug'])<p>Adres /{{ $category->slug }} przekieruje na /{{ $requested['slug'] }}.</p>@endif
        @if($requested['state'] !== 'active')<p>Oferty w ukrywanej gałęzi przestaną być widoczne publicznie.</p>@endif
        <form class="account-form" method="post" enctype="multipart/form-data" action="{{ route('admin.catalog.save', 'category') }}">
            @csrf
            <input type="hidden" name="apply" value="1">
            <input type="hidden" name="plan" value="{{ $plan }}">
            <x-ui.field name="image" type="file" label="Grafika kategorii przy zapisie" accept="image/jpeg,image/png,image/webp" hint="Wybierz ponownie, jeśli przesyłasz nową grafikę." />
            <div class="admin-actions">
                <x-ui.button type="submit">Zatwierdź zmianę kategorii</x-ui.button>
                <x-ui.button :href="route('admin.catalog.tree', ['surface' => 'category', 'edit' => $category->id])" secondary>Anuluj</x-ui.button>
            </div>
        </form>
    </section>
</x-layouts.admin>

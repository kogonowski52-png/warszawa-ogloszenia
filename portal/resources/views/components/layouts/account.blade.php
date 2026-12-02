@props(['title'])
<x-layouts.public :title="$title">
    <div class="wrap page">
        <x-ui.breadcrumb :label="$title" />
        <h1>{{ $title }}</h1>
        <div class="account-layout">
            <nav class="panel" aria-label="Konto"><a href="{{ route('account') }}" aria-current="page">Profil konta</a></nav>
            {{ $slot }}
        </div>
    </div>
</x-layouts.public>

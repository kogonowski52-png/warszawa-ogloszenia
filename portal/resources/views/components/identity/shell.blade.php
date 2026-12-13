@props(['title', 'intro' => null])
<x-layouts.public :title="$title">
    <div class="wrap auth-page">
        <x-ui.breadcrumb :label="$title" />
        <div class="auth-grid">
            <section class="panel auth-panel">
                <h1>{{ $title }}</h1>
                @if($intro)<p class="meta auth-intro">{{ $intro }}</p>@endif
                <x-ui.form-feedback />
                {{ $slot }}
            </section>
            <aside class="auth-aside" aria-label="{{ $installation->name }}">
                <div><p>{{ $installation->area }}</p><p>Ogłoszenia blisko Ciebie</p></div>
            </aside>
        </div>
    </div>
</x-layouts.public>

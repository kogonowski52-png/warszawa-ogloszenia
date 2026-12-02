@props(['label', 'id'])
<div class="drawer" x-data="drawer">
    <x-ui.button secondary x-on:click="show" aria-haspopup="dialog"><x-ui.icon name="sliders" /> {{ $label }}</x-ui.button>
    <dialog x-ref="dialog" aria-labelledby="{{ $id }}">
        <div class="dialog-head"><h2 id="{{ $id }}">{{ $label }}</h2><x-ui.button secondary x-on:click="close">Zamknij</x-ui.button></div>
        {{ $slot }}
    </dialog>
</div>

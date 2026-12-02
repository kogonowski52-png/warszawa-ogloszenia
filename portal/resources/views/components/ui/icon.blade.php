@props(['name', 'size' => 20])
<svg aria-hidden="true" focusable="false" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
    @switch($name)
        @case('pin')<path d="M20 10c0 5-8 11-8 11s-8-6-8-11a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>@break
        @case('grid')<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>@break
        @case('home')<path d="m3 10 9-7 9 7v11h-6v-7H9v7H3z"/>@break
        @case('arrow')<path d="M4 12h16m-6-6 6 6-6 6"/>@break
        @case('clock')<circle cx="12" cy="12" r="8.5"/><path d="M12 7v5l3 2"/>@break
        @case('list')<path d="M8 5h13M8 12h13M8 19h13M3 5h.01M3 12h.01M3 19h.01"/>@break
        @case('sliders')<path d="M4 6h16M4 12h16M4 18h16M8 4v4m8 2v4m-6 2v4"/>@break
        @case('user')<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a5 5 0 0 1 5-5h6a5 5 0 0 1 5 5v2"/>@break
        @case('tools')<path d="m14 7 3 3 4-4a6 6 0 0 1-7.8 7.8l-7 7a2 2 0 0 1-2.8-2.8l7-7A6 6 0 0 1 18 3l-4 4Z"/>@break
        @case('bag')<rect x="3" y="7" width="18" height="14" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 13a22 22 0 0 0 18 0m-9 1v2"/>@break
        @case('bike')<circle cx="6" cy="16.5" r="4"/><circle cx="18" cy="16.5" r="4"/><path d="m6 16.5 4-7h4l4 7M10 9.5 8 6m7 1h3"/>@break
        @default<circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4 4"/>
    @endswitch
</svg>

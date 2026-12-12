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
        @case('bag')<rect x="3" y="7" width="18" height="14" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 13a22 22 0 0 0 18 0m-9 1v2"/>@break
        @case('bike')<circle cx="6" cy="16.5" r="4"/><circle cx="18" cy="16.5" r="4"/><path d="m6 16.5 4-7h4l4 7M10 9.5 8 6m7 1h3"/>@break
        @case('bolt')<path d="m13 2-9 12h7l-1 8 10-12h-7z"/>@break
        @case('car')<path d="m5 10 2-5h10l2 5M3 17v-6h18v6M5 17v2m14-2v2M6 14h2m8 0h2"/>@break
        @case('briefcase')<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V4h8v3m-13 6h18m-10 0v2h2v-2"/>@break
        @case('monitor')<rect x="3" y="4" width="18" height="13" rx="2"/><path d="M12 17v4m-5 0h10"/>@break
        @case('tag')<path d="M2 5v6l10 10 8-8L10 3H4a2 2 0 0 0-2 2z"/><circle cx="7" cy="8" r="1"/>@break
        @case('star')<path d="m12 3 2.8 5.6 6.2.9-4.5 4.4 1 6.2-5.5-2.9-5.5 2.9 1-6.2L3 9.5l6.2-.9z"/>@break
        @case('heart')<path d="M12 20 4 12C-1 7 6 1 12 7c6-6 13 0 8 5z"/>@break
        @case('leaf')<path d="M20 3C10 3 5 6 5 13a6 6 0 0 0 6 6c7 0 10-8 9-16ZM3 21l11-11"/>@break
        @case('calendar')<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/>@break
        @case('tool')@case('tools')<path d="m14 7 3 3 4-4a6 6 0 0 1-7.8 7.8l-7 7a2 2 0 0 1-2.8-2.8l7-7A6 6 0 0 1 18 3l-4 4Z"/>@break
        @case('chat')<path d="M20 6H4v11h3v4l5-4h8V6Z"/><path d="M8 10h8m-8 3h5"/>@break
        @case('bell')<path d="M12 3a5 5 0 0 1 5 5v4l2 4H5l2-4V8a5 5 0 0 1 5-5Zm-2 17a2 2 0 0 0 4 0"/>@break
        @case('back')<path d="M20 12H4m6-6-6 6 6 6"/>@break
        @case('shield')<path d="M12 3c3 2 6 3 8 3v5c0 5-3 8-8 10-5-2-8-5-8-10V6c2 0 5-1 8-3Z"/><path d="m9 12 2 2 4-4"/>@break
        @case('plus')<path d="M12 5v14M5 12h14"/>@break
        @case('link')<path d="m10 13 4-4m-6 6-1 1a3 3 0 0 1-4-4l4-4a3 3 0 0 1 4 0m2 0 1-1a3 3 0 0 1 4 4l-4 4a3 3 0 0 1-4 0"/>@break
        @case('image')<rect x="3" y="3" width="18" height="18" rx="2"/><path d="m3 16 5-5 4 4 3-3 6 6"/><circle cx="16" cy="8" r="1"/>@break
        @case('clip')<path d="m8 13 6-6a3 3 0 1 1 4 4l-8 8a4.5 4.5 0 0 1-6-6l8-8m-6 11 8-8"/>@break
        @case('crown')<path d="m3 7 4 4 5-6 5 6 4-4-2 12H5zM6 22h12"/>@break
        @case('building')<path d="M3 21h18M5 21V8h5v13m0 0V3h8v18M7 11h1m-1 4h1m5-9h2m-2 4h2m-2 4h2m-2 4h2"/>@break
        @case('megaphone')<path d="M4 10v5h5l11 4V6l-11 4H4Zm5 5 2 6H7l-2-6m4-5v5m13-5v5"/>@break
        @case('clipboard')<path d="M8 5H5v16h14V5h-3M8 4h8v4H8zM8 14l2 2 5-5"/>@break
        @case('chevron')<path d="m9 6 6 6-6 6"/>@break
        @case('check')<path d="m4 12 5 5L20 6"/>@break
        @case('handshake')<path d="m2 12 4-6 4 1 4-2 4 2 4 6-3 3-3-1-3 4-5-3-4-1zm8-5-3 4 2 2 3-2 7 5m-6 3-3-3"/>@break
        @case('chart')<path d="M3 21h18M5 18v-5h3v5m3 0V8h3v10m3 0V3h3v15"/>@break
        @default<circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4 4"/>
    @endswitch
</svg>

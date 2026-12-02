(() => {
  const paths = {
    search: '<circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4 4"/>',
    'map-pin': '<path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',
    heart: '<path d="M20.8 5.7a5 5 0 0 0-7.1 0L12 7.4l-1.7-1.7a5 5 0 0 0-7.1 7.1l1.7 1.7L12 21l7.1-6.5 1.7-1.7a5 5 0 0 0 0-7.1Z"/>',
    user: '<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a5 5 0 0 1 5-5h6a5 5 0 0 1 5 5v2"/>',
    plus: '<path d="M12 5v14M5 12h14"/>',
    grid: '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
    list: '<path d="M8 5h13M8 12h13M8 19h13M3 5h.01M3 12h.01M3 19h.01"/>',
    tools: '<path d="m14 7 3 3 4-4a6 6 0 0 1-7.8 7.8l-7 7a2 2 0 0 1-2.8-2.8l7-7A6 6 0 0 1 18 3l-4 4Z"/>',
    hammer: '<path d="m10 8 6 6m-2-9 5 5 2-2-3-3-4-2-3 3 2 2-9 9a2 2 0 0 0 3 3l9-9 2 2 3-3"/>',
    building: '<path d="M3 21h18M5 21V8l7-4v17m0-12 7 4v8M8 11v1m0 4v1m7-2v1m2 1v1"/>',
    briefcase: '<rect x="3" y="7" width="18" height="14" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 13a22 22 0 0 0 18 0m-9 1v2"/>',
    car: '<path d="m5 11 2.5-6h9l2.5 6M3 17v-4l2-2h14l2 2v4zM5 17v2m14-2v2M7 14h.1m9.9 0h.1"/>',
    plant: '<path d="M12 21v-9M5 8a7 7 0 0 1 7 7H9a6 6 0 0 1-6-6V8Zm14-4a7 7 0 0 0-7 7h3a6 6 0 0 0 6-6V4ZM8 21h8"/>',
    monitor: '<rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21h8m-4-4v4"/>',
    bike: '<circle cx="6" cy="16.5" r="4"/><circle cx="18" cy="16.5" r="4"/><path d="m6 16.5 4-7h4l4 7M10 9.5 8 6m7 1h3"/>',
    toy: '<circle cx="12" cy="12" r="8"/><path d="m6.3 6.3 11.4 11.4m0-11.4L6.3 17.7M4 12h16M12 4v16"/>',
    arrow: '<path d="M4 12h15m-6-6 6 6-6 6"/>',
    'arrow-up': '<path d="M5 19 19 5M8 5h11v11"/>',
    chevron: '<path d="m6 9 6 6 6-6"/>',
    home: '<path d="m3 10 9-7 9 7v11h-6v-7H9v7H3z"/>',
    sliders: '<path d="M4 6h16M4 12h16M4 18h16M8 4v4m8 2v4m-6 2v4"/>',
    x: '<path d="m6 6 12 12M18 6 6 18"/>',
    bolt: '<path d="m13 2-9 12h7l-1 8 10-12h-7z"/>',
    chat: '<path d="M20 11.5a8 8 0 0 1-8 8H5l1.2-3a8 8 0 1 1 13.8-5Z"/><path d="M9 11.5h6"/>',
    clock: '<circle cx="12" cy="12" r="8.5"/><path d="M12 7v5l3 2"/>',
    info: '<circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/>',
    menu: '<path d="M4 6h16M4 12h16M4 18h16"/>',
  };

  window.wuIcon = function icon(name, size = 24) {
    return `<svg width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="currentColor"
      stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">${paths[name] ?? ''}</svg>`;
  };
})();

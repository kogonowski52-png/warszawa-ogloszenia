const fold = value => value.toLocaleLowerCase('pl').replaceAll('ł', 'l').normalize('NFD').replace(/\p{Mark}+/gu, '');

function record(endpoint, token, event, key) {
    if (!endpoint || !token) return;
    const body = new URLSearchParams({ _token: token, event, key });
    void fetch(endpoint, { method: 'POST', body, keepalive: true }).catch(() => {});
}

for (const form of document.querySelectorAll('[data-search-autocomplete]')) {
    const input = form.querySelector('[role="combobox"]');
    const popup = form.querySelector('[data-suggestions]');
    const list = popup.querySelector('[role="listbox"]');
    const status = popup.querySelector('[data-suggest-status]');
    let timer;
    let pending;
    let selection = -1;
    let choices = [];

    function close() {
        clearTimeout(timer);
        pending?.abort();
        popup.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
        selection = -1;
    }

    function choose(item) {
        record(form.dataset.searchTrack, form.dataset.token, 'suggestion', item.type === 'listing' ? 'listing' : item.type);
        window.location.assign(item.url);
    }

    function highlight(position) {
        if (!choices.length) return;
        selection = (position + choices.length) % choices.length;
        const options = [...list.querySelectorAll('[role="option"]')];
        for (const [index, option] of options.entries()) option.setAttribute('aria-selected', String(index === selection));
        input.setAttribute('aria-activedescendant', options[selection].id);
        options[selection].scrollIntoView({ block: 'nearest' });
    }

    async function suggest(query) {
        pending = new AbortController();
        const signal = pending.signal;
        popup.hidden = false;
        input.setAttribute('aria-expanded', 'true');
        list.replaceChildren();
        choices = [];
        status.textContent = 'Szukam podpowiedzi…';
        const url = new URL(form.dataset.searchAutocomplete);
        url.searchParams.set('q', query);
        if (form.dataset.scope) url.searchParams.set('zakres', form.dataset.scope);

        try {
            const response = await fetch(url, { signal, headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Suggestion request failed');
            choices = (await response.json()).items;
            if (signal.aborted) return;
            choices.forEach((item, index) => {
                const option = document.createElement('div');
                option.id = 'market-suggestion-' + index;
                option.setAttribute('role', 'option');
                option.setAttribute('aria-selected', 'false');
                option.className = 'catalog-suggest-option';
                const title = document.createElement('strong');
                const group = document.createElement('small');
                title.textContent = item.label;
                group.textContent = item.group;
                option.append(title, group);
                option.addEventListener('pointerdown', event => event.preventDefault());
                option.addEventListener('click', () => choose(item));
                list.append(option);
            });
            status.textContent = choices.length ? '' : 'Brak podpowiedzi.';
        } catch (error) {
            if (error.name !== 'AbortError') status.textContent = 'Podpowiedzi są chwilowo niedostępne.';
        }
    }

    input.addEventListener('input', () => {
        close();
        const query = input.value.trim().slice(0, 60);
        if (query.length >= 2) timer = setTimeout(() => suggest(query), 270);
    });
    input.addEventListener('keydown', event => {
        if (event.key === 'Escape') close();
        if (popup.hidden) return;
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            highlight(event.key === 'ArrowDown' ? selection + 1 : (selection < 0 ? choices.length - 1 : selection - 1));
        } else if (event.key === 'Enter' && choices[selection]) {
            event.preventDefault();
            choose(choices[selection]);
        }
    });
    form.addEventListener('focusout', event => {
        if (!form.contains(event.relatedTarget)) close();
    });
}

const menuToggle = document.querySelector('[data-catalog-menu]');
if (menuToggle) {
    const dialog = document.getElementById('portal-catalog-menu');
    const target = dialog.querySelector('[data-menu-content]');
    let loaded = false;
    menuToggle.addEventListener('click', async () => {
        dialog.showModal();
        if (loaded) return;
        try {
            const response = await fetch(menuToggle.dataset.catalogMenu);
            if (!response.ok) throw new Error('Menu request failed');
            target.innerHTML = await response.text();
            loaded = true;
            const input = target.querySelector('[data-menu-filter]');
            if (dialog.open) input.focus();
            input.addEventListener('input', () => {
                for (const group of target.querySelectorAll('[data-menu-item]')) {
                    group.hidden = !fold(group.textContent).includes(fold(input.value.trim()));
                }
            });
        } catch {
            target.textContent = 'Menu jest chwilowo niedostępne. Poniżej znajduje się odnośnik do katalogu.';
        }
    });
    dialog.addEventListener('close', () => {
        const focused = document.activeElement;
        if (focused === document.body || dialog.contains(focused)) menuToggle.focus();
    });
    dialog.querySelector('[data-menu-close]').addEventListener('click', () => dialog.close());
}

const filtersScroll = 'warszawa.search-filter-scroll';
if (document.getElementById('result-title')) {
    try {
        const previous = sessionStorage.getItem(filtersScroll);
        sessionStorage.removeItem(filtersScroll);
        if (previous !== null && !document.querySelector('main [role="alert"]')) {
            const position = Number(previous);
            if (Number.isFinite(position) && position >= 0) requestAnimationFrame(() => window.scrollTo(0, position));
        }
    } catch {
        // Filtering remains available if browser storage is disabled.
    }
}

for (const form of document.querySelectorAll('[data-radius-form]')) {
    const button = form.querySelector('[data-use-location]');
    const message = form.querySelector('[data-geo-status]');
    if (form.closest('dialog') && document.getElementById('result-title')) {
        form.addEventListener('submit', () => {
            try {
                sessionStorage.setItem(filtersScroll, String(window.scrollY));
            } catch {
                // The server can apply filters without saved scroll state.
            }
        });
    }
    button.addEventListener('click', () => {
        if (!navigator.geolocation) {
            message.textContent = 'Wybierz miejscowość w polu lokalizacji.';
            return;
        }
        button.disabled = true;
        message.textContent = 'Ustalam przybliżony punkt wyszukiwania…';
        navigator.geolocation.getCurrentPosition(({coords}) => {
            button.disabled = false;
            if (coords.latitude < 51 || coords.latitude > 54 || coords.longitude < 19 || coords.longitude > 23) {
                message.textContent = 'Pozycja leży poza obszarem portalu. Wybierz miejscowość.';
                return;
            }
            form.elements.lat.value = coords.latitude.toFixed(2);
            form.elements.lon.value = coords.longitude.toFixed(2);
            if (!form.elements.promien.value) form.elements.promien.selectedIndex = Math.min(2,form.elements.promien.length - 1);
            message.textContent = 'Punkt przybliżony ustawiony. Zastosuj filtry.';
        }, () => {
            button.disabled = false;
            message.textContent = 'Wybierz miejscowość. Możesz wyszukiwać bez udostępniania położenia.';
        }, { enableHighAccuracy: false, timeout: 6500, maximumAge: 60000 });
    });
    function updateOptions() {
        for (const block of form.querySelectorAll('[data-filter-field][data-dependency]:not([data-dependency=""])')) {
            const parent = [...form.querySelectorAll('[data-filter-field]')].find(item => item.dataset.filterField === block.dataset.dependency);
            const selected = [...(parent?.querySelectorAll('input:checked') ?? [])].map(input => input.value);
            for (const option of block.querySelectorAll('[data-option-parent]')) {
                const input = option.querySelector('input');
                const visible = !option.dataset.optionParent || !selected.length || selected.includes(option.dataset.optionParent);
                option.hidden = !visible;
                input.disabled = !visible;
                if (!visible) input.checked = false;
            }
        }
    }
    form.addEventListener('change', updateOptions);
    updateOptions();
}

for (const wizard of document.querySelectorAll('[data-listing-draft]')) {
    const dependents = [...wizard.querySelectorAll('[data-wizard-dependent]')];
    if (!dependents.length) continue;
    function updateWizard() {
        for (const field of dependents) {
            const select = field.querySelector('select');
            const parent = wizard.elements.namedItem('parameters[' + field.dataset.wizardDependent + ']');
            const value = parent?.value ?? '';
            const allowed = JSON.parse(field.dataset.conditions || '[]');
            field.hidden = !value || (allowed.length > 0 && !allowed.includes(value));
            let count = 0;
            for (const option of select.options) {
                if (!option.value || !option.dataset.parentOption) continue;
                option.hidden = option.disabled = option.dataset.parentOption !== value;
                if (!option.disabled) count++;
                if (option.disabled && option.selected) select.value = '';
            }
            if (select.dataset.optionsByParent === 'yes' && !count) field.hidden = true;
            select.disabled = field.hidden;
            select.required = !field.hidden && field.dataset.required === 'yes';
        }
    }
    wizard.addEventListener('change', updateWizard);
    updateWizard();
}

for (const results of document.querySelectorAll('[data-result-tracking]')) {
    results.addEventListener('click', event => {
        if (event.target.closest('.listing-card h3 a, .listing-card h2 a, .listing-card > a')) {
            record(results.dataset.resultTracking, results.dataset.token, 'click', 'listing');
        }
    });
}

for (const order of document.querySelectorAll('[data-tree-order]')) {
    let drag;
    const announce = order.querySelector('[data-tree-status]');
    const move = (item, beside, before) => {
        if (!item || !beside || item === beside) return;
        beside.insertAdjacentElement(before ? 'beforebegin' : 'afterend', item);
        announce.textContent = 'Zmieniono kolejność. Zapisz kolejność, aby zastosować.';
    };
    for (const item of order.querySelectorAll('[data-tree-row]')) {
        item.addEventListener('dragstart', event => {
            drag = item;
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', 'category-order');
        });
        item.addEventListener('dragover', event => event.preventDefault());
        item.addEventListener('drop', event => {
            event.preventDefault();
            move(drag, item, event.clientY < item.getBoundingClientRect().top + item.offsetHeight/2);
        });
    }
    order.addEventListener('click', event => {
        const button = event.target.closest('[data-tree-move]');
        if (!button) return;
        const item = button.closest('[data-tree-row]');
        const up = button.dataset.treeMove === 'up';
        move(item, up ? item.previousElementSibling : item.nextElementSibling, up);
        button.focus();
    });
}

const map = document.querySelector('[data-results-map]');
if (map) {
    import('./catalog-map.js').then(module => module.mount(map)).catch(() => {
        map.querySelector('[data-map-count]').textContent = 'Mapa jest niedostępna. Wyniki są dostępne na liście.';
    });
}

const adSlots = document.querySelectorAll('.ad-slot[data-device]');
if (adSlots.length) {
    const mobile = matchMedia('(max-width: 680px)');
    const desktop = matchMedia('(min-width: 941px)');
    const setDevice = () => {
        const device = mobile.matches ? 'mobile' : desktop.matches ? 'desktop' : 'tablet';
        for (const slot of adSlots) slot.dataset.device = device;
    };
    mobile.addEventListener('change', setDevice);
    desktop.addEventListener('change', setDevice);
    setDevice();
}

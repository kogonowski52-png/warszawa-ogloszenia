import './ad-banner.js';
const record = (slot, kind) => fetch(slot.dataset.adEvent, {
    method: 'POST',
    credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': slot.dataset.adCsrf },
    body: JSON.stringify({ key: slot.dataset.adTicket, kind }),
    keepalive: true,
}).then((response) => response.ok).catch(() => false);

if ('IntersectionObserver' in window) {
    document.querySelectorAll('[data-ad-event]').forEach((slot) => {
        const material = slot.querySelector('.ad-material');
        const image = material?.querySelector('img');
        if (!material) return;
        let timer = null;
        let loaded = false;
        let visible = false;
        let recorded = false;

        const update = () => {
            window.clearTimeout(timer);
            if (!visible || !loaded || document.hidden || recorded || !material.getClientRects().length) return;
            timer = window.setTimeout(() => {
                if (!visible || document.hidden || !material.getClientRects().length) return;
                recorded = true;
                void record(slot, 'visible');
                observer.disconnect();
                document.removeEventListener('visibilitychange', update);
            }, 1050);
        };
        const observer = new IntersectionObserver(([entry]) => {
            visible = entry.isIntersecting && entry.intersectionRatio >= 0.5;
            update();
        }, { threshold: [0, 0.5, 1] });
        const markLoaded = async () => {
            if (!material.getClientRects().length) return;
            loaded = await record(slot, 'loaded');
            update();
        };

        observer.observe(material);
        document.addEventListener('visibilitychange', update);
        if (!image || (image.complete && image.naturalWidth > 0)) {
            void markLoaded();
        } else {
            image.addEventListener('load', markLoaded, { once: true });
        }
    });
}

document.querySelectorAll('[data-ad-preview]').forEach((preview) => {
    const buttons = preview.querySelectorAll('[data-ad-size]');
    buttons.forEach((button) => button.addEventListener('click', () => {
        preview.dataset.size = button.dataset.adSize;
        buttons.forEach((option) => option.setAttribute('aria-pressed', String(option === button)));
    }));
});

document.querySelectorAll('[data-ad-autosave]').forEach((form) => {
    const status = form.querySelector('[data-ad-save-state]');
    const revision = form.elements.namedItem('revision');
    let timer;
    let saving = null;
    let lastSave = '';
    let continueAfterSave = false;

    const save = () => {
        if (saving || !form.checkValidity()) return;
        const data = new FormData(form);
        data.delete('revision');
        const snapshot = JSON.stringify([...data]);
        if (snapshot === lastSave) return;
        data.set('revision', revision.value);
        status.textContent = 'Zapisuję szkic…';
        saving = fetch(form.action, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json' }, body: data })
            .then(async (response) => {
                if (!response.ok) throw new Error('Zapis szkicu odrzucony.');
                const result = await response.json();
                revision.value = result.revision;
                lastSave = snapshot;
                status.textContent = 'Szkic zapisany';
            })
            .catch(() => { status.textContent = 'Sprawdź dane i zapisz formularz.'; })
            .finally(() => {
                saving = null;
                if (continueAfterSave) form.requestSubmit();
            });
    };
    form.addEventListener('input', () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(save, 900);
    });
    form.addEventListener('submit', (event) => {
        window.clearTimeout(timer);
        if (saving) {
            event.preventDefault();
            continueAfterSave = true;
        }
    });
});

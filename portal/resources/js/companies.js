for (const gallery of document.querySelectorAll('[data-company-gallery]')) {
    const photos = [...gallery.querySelectorAll('[data-company-photo]')];
    const dialog = document.createElement('dialog');
    dialog.className = 'company-lightbox';
    const headingId = 'company-photo-title-' + document.querySelectorAll('.company-lightbox').length;
    dialog.setAttribute('aria-labelledby', headingId);
    const header = document.createElement('header');
    const heading = document.createElement('h2');
    heading.id = headingId;
    heading.textContent = 'Podgląd zdjęcia';
    const close = document.createElement('button');
    close.className = 'btn secondary';
    close.textContent = 'Zamknij';
    close.addEventListener('click', () => dialog.close());
    header.append(heading, close);
    const image = document.createElement('img');
    const controls = document.createElement('footer');
    const previous = document.createElement('button');
    previous.className = 'btn secondary';
    previous.textContent = 'Poprzednie';
    const next = document.createElement('button');
    next.className = 'btn secondary';
    next.textContent = 'Następne';
    const counter = document.createElement('span');
    counter.setAttribute('aria-live', 'polite');
    controls.append(previous, counter, next);
    dialog.append(header, image, controls);
    document.body.append(dialog);

    let index = 0;
    let opener;
    function select(position) {
        index = (position + photos.length) % photos.length;
        image.src = photos[index].href;
        image.alt = photos[index].querySelector('img')?.alt ?? '';
        counter.textContent = (index + 1) + ' z ' + photos.length;
    }
    previous.hidden = next.hidden = photos.length < 2;
    previous.addEventListener('click', () => select(index - 1));
    next.addEventListener('click', () => select(index + 1));
    dialog.addEventListener('close', () => opener?.focus());
    dialog.addEventListener('keydown', event => {
        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
            event.preventDefault();
            select(index + (event.key === 'ArrowLeft' ? -1 : 1));
        }
    });
    photos.forEach((photo, position) => photo.addEventListener('click', event => {
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || !dialog.showModal) return;
        event.preventDefault();
        opener = photo;
        select(position);
        dialog.showModal();
        close.focus();
    }));
}

for (const contact of document.querySelectorAll('[data-company-track]')) {
    contact.addEventListener('click', event => {
        const action = event.target.closest('[data-company-event]')?.dataset.companyEvent;
        if (!action) return;
        const body = new URLSearchParams({ event: action, _token: contact.dataset.companyCsrf });
        void fetch(contact.dataset.companyTrack, { method: 'POST', body, keepalive: true }).catch(() => {});
    });
    const share = contact.querySelector('[data-company-share]');
    const status = contact.querySelector('[data-company-share-status]');
    share?.addEventListener('click', async () => {
        const url = document.querySelector('link[rel="canonical"]')?.href ?? window.location.href;
        try {
            if (navigator.share) await navigator.share({ title: document.title, url });
            else {
                await navigator.clipboard.writeText(url);
                status.textContent = 'Skopiowano adres wizytówki.';
            }
        } catch (error) {
            if (error.name !== 'AbortError') status.textContent = 'Adres wizytówki możesz skopiować z paska przeglądarki.';
        }
    });
}

for (const template of document.querySelectorAll('[data-company-template]')) {
    template.addEventListener('change', () => {
        const field = template.form?.elements.namedItem('body');
        if (template.value && field instanceof HTMLTextAreaElement) {
            field.value = [field.value, template.value].filter(Boolean).join('\n\n');
            template.value = '';
            field.focus();
        }
    });
}

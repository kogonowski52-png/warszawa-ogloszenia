const draft = document.querySelector('[data-listing-draft]');
if (draft) {
    const feedback = draft.querySelector('[data-draft-feedback]');
    const version = draft.elements.version;
    let pending = null;
    let timer;
    let dirty = false;
    let revision = 0;
    async function save(next) {
        clearTimeout(timer);
        if (!draft.checkValidity()) return;
        if (pending) {
            await pending;
            if (!next) return;
        }
        const snapshot = revision;
        const body = new FormData(draft);
        feedback.textContent = 'Zapisuję szkic…';
        draft.setAttribute('aria-busy', 'true');
        pending = (async () => {
            try {
                const result = await fetch(draft.action, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json' }, body });
                const data = await result.json();
                if (!result.ok) {
                    const messages = Object.values(data.errors ?? {}).flat();
                    feedback.textContent = messages[0] ?? 'Zapis nie powiódł się. Sprawdź formularz i spróbuj ponownie.';
                    return;
                }
                version.value = data.version;
                dirty = revision !== snapshot;
                feedback.textContent = dirty ? 'Są nowe zmiany do zapisania.' : 'Szkic zapisany.';
                if (next && !dirty) window.location.assign(data.next);
            } catch {
                feedback.textContent = 'Nie zapisano nowych danych. Sprawdź połączenie.';
            } finally {
                draft.removeAttribute('aria-busy');
                pending = null;
                if (dirty && revision !== snapshot && draft.hasAttribute('data-autosave')) timer = setTimeout(() => save(false), 1200);
            }
        })();
        await pending;
    }
    draft.addEventListener('input', () => {
        dirty = true;
        revision += 1;
        if (draft.hasAttribute('data-autosave')) {
            clearTimeout(timer);
            timer = setTimeout(() => save(false), 1100);
        }
    });
    draft.addEventListener('submit', event => { event.preventDefault(); save(true); });
    window.addEventListener('beforeunload', event => {
        if (dirty) { event.preventDefault(); event.returnValue = ''; }
    });
}

const category = document.querySelector('[data-listing-category]');
const kind = document.querySelector('[data-listing-kind]');
if (category && kind) {
    function filterTypes() {
        const types = (category.selectedOptions[0]?.dataset.types ?? '').split(',');
        for (const option of kind.options) {
            option.disabled = Boolean(option.value && category.value && !types.includes(option.value));
            option.hidden = option.disabled;
        }
        if (kind.selectedOptions[0]?.disabled) kind.value = '';
    }
    category.addEventListener('change', filterTypes);
    filterTypes();
}

const price = document.querySelector('[data-price-mode]');
if (price) {
    function changePrice() {
        const empty = ['free', 'quote', 'swap'].includes(price.value);
        const low = document.querySelector('[data-price-from]');
        const high = document.querySelector('[data-price-to]');
        low.disabled = empty;
        low.required = !empty;
        if (empty) low.value = '';
        high.disabled = price.value !== 'range';
        high.required = !high.disabled;
        if (high.disabled) high.value = '';
    }
    price.addEventListener('change', changePrice);
    changePrice();
}

const title = document.querySelector('[data-listing-title]');
const description = document.querySelector('[data-listing-description]');
if (title && description) {
    const previewTitle = document.querySelector('[data-preview-title]');
    const previewDescription = document.querySelector('[data-preview-description]');
    const count = document.querySelector('[data-listing-count]');
    function render() {
        previewTitle.textContent = title.value || 'Twój tytuł';
        previewDescription.textContent = description.value || 'Opis pojawi się podczas pisania.';
        count.textContent = `${[...description.value].length} z 10 000 znaków`;
    }
    title.addEventListener('input', render);
    description.addEventListener('input', render);
    render();
}

const upload = document.querySelector('[data-listing-upload]');
if (upload) {
    let queue = [];
    let busy = false;
    const input = upload.elements.image;
    const status = upload.querySelector('[data-upload-feedback]');
    const progress = upload.querySelector('progress');
    const action = upload.querySelector('button[type="submit"]');
    function selected(files) {
        queue = Array.from(files).slice(0, 30);
        status.textContent = queue.length ? `Wybrano zdjęcia · ${queue.length}` : '';
        action.textContent = 'Prześlij zdjęcia';
    }
    input.addEventListener('change', () => selected(input.files));
    upload.addEventListener('dragover', event => { event.preventDefault(); upload.classList.add('upload-over'); });
    upload.addEventListener('dragleave', () => upload.classList.remove('upload-over'));
    upload.addEventListener('drop', event => {
        event.preventDefault();
        upload.classList.remove('upload-over');
        if (busy) return;
        selected(event.dataTransfer.files);
        input.required = false;
    });
    function send(file, offset, total) {
        return new Promise(resolve => {
            const xhr = new XMLHttpRequest();
            xhr.open('POST', upload.action);
            xhr.setRequestHeader('Accept', 'application/json');
            const form = new FormData();
            form.set('_token', upload.elements._token.value);
            form.set('image', file);
            xhr.upload.onprogress = event => {
                if (event.lengthComputable) progress.value = Math.round(((offset + event.loaded / event.total) / total) * 100);
            };
            xhr.onerror = () => resolve('Przerwano połączenie.');
            xhr.onload = () => {
                if (xhr.status >= 200 && xhr.status < 300) return resolve(null);
                try { resolve(Object.values(JSON.parse(xhr.responseText).errors ?? {}).flat()[0] ?? 'Nie udało się dodać zdjęcia.'); }
                catch { resolve('Nie udało się dodać zdjęcia.'); }
            };
            xhr.send(form);
        });
    }
    upload.addEventListener('submit', async event => {
        event.preventDefault();
        if (busy || queue.length === 0) return;
        busy = true;
        action.disabled = true;
        upload.querySelector('[data-upload-progress]').hidden = false;
        progress.value = 0;
        const failed = [];
        const messages = [];
        for (const [index, file] of queue.entries()) {
            const error = await send(file, index, queue.length);
            if (error) { failed.push(file); messages.push(error); }
        }
        if (failed.length === 0) { window.location.reload(); return; }
        queue = failed;
        status.textContent = `Nie przesłano zdjęć · ${failed.length}. ${messages[0]}`;
        action.textContent = 'Ponów przesłanie';
        action.disabled = false;
        busy = false;
    });
}

const grid = document.querySelector('[data-media-grid]');
if (grid) {
    let dragged;
    const feedback = document.querySelector('[data-media-order-feedback]');
    function updated(tile) {
        const position = [...grid.children].indexOf(tile) + 1;
        feedback.textContent = `Pozycja zdjęcia · ${position}. Zapisz kolejność.`;
    }
    grid.addEventListener('click', event => {
        const button = event.target.closest('[data-move]');
        if (!button) return;
        const tile = button.closest('[data-media-tile]');
        if (button.dataset.move === 'up' && tile.previousElementSibling) tile.previousElementSibling.before(tile);
        if (button.dataset.move === 'down' && tile.nextElementSibling) tile.nextElementSibling.after(tile);
        button.focus();
        updated(tile);
    });
    grid.addEventListener('dragstart', event => { dragged = event.target.closest('[data-media-tile]'); });
    grid.addEventListener('dragover', event => { if (dragged) event.preventDefault(); });
    grid.addEventListener('drop', event => {
        event.preventDefault();
        const target = event.target.closest('[data-media-tile]');
        if (dragged && target && target !== dragged) {
            target.before(dragged);
            updated(dragged);
        }
        dragged = null;
    });
}

for (const gallery of document.querySelectorAll('[data-listing-gallery]')) {
    const slides = [...gallery.querySelectorAll('[data-gallery-photo]')];
    const dialog = gallery.querySelector('[data-gallery-dialog]');
    const full = gallery.querySelector('[data-gallery-full]');
    let position = 0;
    function open(index) {
        position = (index + slides.length) % slides.length;
        full.src = slides[position].dataset.galleryPhoto;
        if (!dialog.open) dialog.showModal();
    }
    slides.forEach((slide, index) => slide.addEventListener('click', () => open(index)));
    gallery.querySelector('[data-gallery-close]').addEventListener('click', () => dialog.close());
    gallery.querySelector('[data-gallery-previous]').addEventListener('click', () => open(position - 1));
    gallery.querySelector('[data-gallery-next]').addEventListener('click', () => open(position + 1));
    dialog.addEventListener('keydown', event => {
        if (event.key === 'ArrowLeft') open(position - 1);
        if (event.key === 'ArrowRight') open(position + 1);
    });
}

function track(button) {
    fetch(button.dataset.listingEngagement, { method: 'POST', keepalive: true, headers: { 'X-CSRF-TOKEN': button.dataset.token } }).catch(() => {});
}
for (const button of document.querySelectorAll('[data-listing-engagement]')) {
    button.addEventListener('click', async () => {
        if (!button.dataset.listingShare) { track(button); return; }
        const status = document.querySelector('[data-share-status]');
        try {
            if (navigator.share) await navigator.share({ url: button.dataset.listingShare });
            else await navigator.clipboard.writeText(button.dataset.listingShare);
            status.textContent = navigator.share ? 'Udostępniono adres.' : 'Skopiowano adres ogłoszenia.';
            track(button);
        } catch { status.textContent = 'Możesz udostępnić adres z paska przeglądarki.'; }
    });
}

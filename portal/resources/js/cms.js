const editor = document.querySelector('[data-cms-editor]');

if (editor) {
    const form = editor.closest('form');
    const storage = editor.querySelector('[name="blocks_json"]');
    const list = editor.querySelector('[data-cms-list]');
    const tools = editor.querySelector('[data-cms-block-tools]');
    const types = editor.querySelector('[data-cms-block-type]');
    const actions = editor.querySelector('[data-cms-actions]');
    const media = editor.querySelector('[data-cms-media-options]');
    const labels = new Map(Array.from(types.options, option => [option.value, option.textContent]));
    const lines = value => value.split(/\r?\n/).map(row => row.trim()).filter(Boolean);
    let blocks = [];
    let saveTimer;
    let saving = false;
    let changed = false;

    try {
        const value = JSON.parse(storage.value);
        if (Array.isArray(value)) blocks = value;
    } catch {
        // The text remains available for correction when the server could not parse it.
        throw new Error('Zapis bloków wymaga poprawy.');
    }

    storage.hidden = true;
    tools.hidden = false;

    function sync() {
        storage.value = JSON.stringify(blocks);
        changed = true;
        queueSave();
    }

    function field(container, item, name, label, options = {}) {
        const input = document.createElement(options.choices ? 'select' : options.multiline ? 'textarea' : 'input');
        const wrapper = document.createElement('label');
        wrapper.textContent = label;
        if (options.choices) {
            input.append(new Option(options.multiple ? 'Wybierz grafiki' : 'Wybierz', ''));
            for (const [value, text] of options.choices) input.append(new Option(text, value));
        }
        if (options.multiple) {
            input.multiple = true;
            input.size = 4;
            for (const option of input.options) option.selected = (item[name] ?? []).includes(option.value);
        } else {
            input.value = options.show ? options.show(item[name]) : (item[name] ?? '');
        }
        if (options.rows) input.rows = options.rows;
        if (options.max) input.maxLength = options.max;
        input.addEventListener('input', () => {
            const value = options.multiple ? Array.from(input.selectedOptions, option => option.value).filter(Boolean) : input.value;
            item[name] = options.read ? options.read(value) : value || null;
            sync();
        });
        wrapper.append(input);
        container.append(wrapper);
        return input;
    }

    function render(focus = null) {
        list.replaceChildren();
        blocks.forEach((item, index) => {
            const box = document.createElement('fieldset');
            const title = document.createElement('legend');
            title.textContent = (index + 1) + '. ' + labels.get(item.type);
            box.append(title);

            if (['paragraph', 'heading', 'quote', 'info', 'warning', 'cta'].includes(item.type)) {
                field(box, item, 'text', 'Tekst', { multiline: true, rows: item.type === 'paragraph' ? 5 : 2, max: 6000 });
            }
            if (item.type === 'heading') {
                const level = field(box, item, 'level', 'Poziom nagłówka', { choices: [['2', 'Nagłówek sekcji'], ['3', 'Podsekcja']], read: value => Number(value || 2) });
                if (!item.level) level.value = '2';
            }
            if (['quote', 'table', 'video'].includes(item.type)) field(box, item, 'caption', 'Podpis', { max: 240 });
            if (['list', 'faq'].includes(item.type)) {
                field(box, item, 'items', item.type === 'faq' ? 'Pytanie i odpowiedź, naprzemiennie w kolejnych wierszach' : 'Elementy, po jednym w wierszu',
                    { multiline: true, rows: 4, show: value => (value ?? []).join('\n'), read: lines });
            }
            if (item.type === 'table') {
                field(box, item, 'rows', 'Wiersze tabeli, kolumny oddzielone znakiem |',
                    { multiline: true, rows: 4, show: value => (value ?? []).map(row => row.join(' | ')).join('\n'), read: value => lines(value).map(row => row.split('|').map(cell => cell.trim())) });
            }
            if (['image', 'gallery'].includes(item.type)) {
                const choices = Array.from(media.content.querySelectorAll('option'), option => [option.value, option.textContent]);
                field(box, item, 'media', item.type === 'image' ? 'Zdjęcie' : 'Obrazy galerii',
                    { choices, multiple: item.type === 'gallery', show: value => value?.[0] ?? '', read: value => typeof value === 'string' ? (value ? [value] : []) : value });
            }
            if (item.type === 'cta') {
                field(box, item, 'url', 'Adres HTTPS lub ścieżka w portalu', { max: 500 });
                field(box, item, 'action', 'Działanie w portalu', { choices: Array.from(actions.content.querySelectorAll('option'), option => [option.value, option.textContent]) });
            }
            if (['company', 'listing', 'request'].includes(item.type)) field(box, item, 'reference', 'Identyfikator publiczny', { max: 26 });
            if (item.type === 'video') {
                field(box, item, 'provider', 'Dostawca filmu', { choices: [['youtube', 'YouTube'], ['vimeo', 'Vimeo']] });
                field(box, item, 'video_id', 'Identyfikator filmu', { max: 20 });
            }

            const controls = document.createElement('div');
            controls.className = 'cms-admin-actions';
            for (const [label, shift] of [['Przesuń w górę', -1], ['Przesuń w dół', 1], ['Usuń blok', 0]]) {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'btn secondary';
                button.textContent = label;
                button.disabled = shift !== 0 && (index + shift < 0 || index + shift >= blocks.length);
                button.addEventListener('click', () => {
                    const [moved] = blocks.splice(index, 1);
                    if (shift) blocks.splice(index + shift, 0, moved);
                    sync();
                    render(Math.max(0, Math.min(blocks.length - 1, index + shift)));
                });
                controls.append(button);
            }
            box.append(controls);
            list.append(box);
        });
        if (focus !== null) (list.children[focus]?.querySelector('button:not(:disabled)') ?? editor.querySelector('[data-cms-add]')).focus();
    }

    const status = form.querySelector('[data-cms-save-status]');
    async function saveDraft() {
        if (saving || !changed || !form.hasAttribute('data-cms-autosave') || !form.checkValidity()) return;
        saving = true;
        changed = false;
        status.textContent = 'Zapisuję szkic…';
        try {
            const response = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
            if (!response.ok) {
                status.textContent = response.status === 422 ? 'Uzupełnij pola lub wczytaj nowszą wersję.' : 'Zapis wstrzymany. Użyj przycisku Zapisz szkic.';
                return;
            }
            const result = await response.json();
            for (const field of document.querySelectorAll('input[name="version"]')) field.value = result.version;
            const preview = document.querySelector('[data-cms-preview-link]');
            if (preview) preview.href = preview.href.replace(/\/\d+$/, '/' + result.version);
            const state = document.querySelector('.cms-editor-status');
            if (state) state.textContent = result.label;
            status.textContent = 'Zapisano wersję ' + result.version + '.';
        } catch {
            status.textContent = 'Połączenie przerwane. Zapisz ponownie po odzyskaniu połączenia.';
        } finally {
            saving = false;
            if (changed) queueSave();
        }
    }

    function queueSave() {
        window.clearTimeout(saveTimer);
        if (form.hasAttribute('data-cms-autosave')) saveTimer = window.setTimeout(saveDraft, 2800);
    }

    tools.querySelector('[data-cms-add]').addEventListener('click', () => {
        if (blocks.length >= 70) return;
        blocks.push({ type: types.value });
        sync();
        render(blocks.length - 1);
    });
    form.addEventListener('input', () => {
        changed = true;
        queueSave();
    });
    form.addEventListener('submit', () => window.clearTimeout(saveTimer));
    render();
}

document.querySelector('[data-cms-type-select]')?.addEventListener('change', event => { window.location.assign(event.target.value); });

for (const node of document.querySelectorAll('[data-cms-video]')) {
    node.querySelector('button')?.addEventListener('click', event => {
        const iframe = document.createElement('iframe');
        iframe.src = node.dataset.cmsVideo;
        iframe.title = event.currentTarget.textContent.trim();
        iframe.referrerPolicy = 'no-referrer';
        iframe.allowFullscreen = true;
        iframe.sandbox = 'allow-scripts allow-same-origin allow-presentation';
        node.replaceChildren(iframe);
    }, { once: true });
}

for (const button of document.querySelectorAll('[data-cms-copy]')) {
    button.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(button.dataset.cmsCopy);
            button.textContent = 'Link skopiowany';
        } catch {
            button.textContent = 'Skopiuj adres z paska przeglądarki';
        }
    });
}

const seoTitle = document.querySelector('[data-cms-seo-title]');
const seoDescription = document.querySelector('[data-cms-seo-description]');
if (seoTitle && seoDescription) {
    const form = seoTitle.closest('form');
    form.addEventListener('input', () => {
        seoTitle.textContent = form.elements.meta_title.value || form.elements.title?.value || 'Tytuł materiału';
        seoDescription.textContent = form.elements.meta_description.value || form.elements.lead?.value || '';
    });
}

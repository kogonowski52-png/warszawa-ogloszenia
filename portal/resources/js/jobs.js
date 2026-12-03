for (const form of document.querySelectorAll('[data-job-autosave]')) {
    const status = form.querySelector('[data-save-status]');
    const version = form.querySelector('input[name=version]');
    let pending;
    let timeout;
    let submitting = false;
    const save = () => {
        if (submitting || pending || !form.checkValidity()) return;
        status.textContent = 'Zapisywanie…';
        const contents = new FormData(form);
        pending = fetch(form.action, {
            method: 'POST',
            headers: {Accept: 'application/json'},
            body: contents,
            credentials: 'same-origin',
        }).then(async (response) => {
            if (response.ok) {
                version.value = (await response.json()).version;
                status.textContent = 'Szkic zapisany';
            } else if (response.status === 409) {
                status.textContent = 'Wczytaj najnowszą wersję szkicu';
            } else {
                status.textContent = 'Sprawdź pola lub zapisz ręcznie';
            }
        }).catch(() => {
            status.textContent = 'Przerwane połączenie. Spróbuj zapisać ręcznie.';
        }).finally(() => { pending = null; });
    };
    form.addEventListener('input', () => {
        clearTimeout(timeout);
        timeout = setTimeout(async () => {
            if (pending) await pending;
            save();
        }, 1250);
    });
    form.addEventListener('submit', async (event) => {
        clearTimeout(timeout);
        if (submitting) return;
        submitting = true;
        if (pending) {
            event.preventDefault();
            await pending;
            form.requestSubmit(event.submitter);
        }
    });
}
for (const textarea of document.querySelectorAll('[data-job-count]')) {
    const label = textarea.closest('form').querySelector('[data-job-count-value]');
    const measure = () => { label.textContent = textarea.value.length + ' / ' + textarea.maxLength; };
    textarea.addEventListener('input', measure);
    measure();
}
for (const form of document.querySelectorAll('[data-job-upload]')) {
    const input = form.querySelector('input[type=file]');
    const zone = form.querySelector('[data-job-drop]');
    const progress = form.querySelector('[data-upload-progress]');
    const status = form.querySelector('[data-upload-status]');
    const submit = form.querySelector('button[type=submit]');
    zone.addEventListener('dragover', (event) => { event.preventDefault(); zone.classList.add('active'); });
    zone.addEventListener('dragleave', () => { zone.classList.remove('active'); });
    zone.addEventListener('drop', (event) => {
        event.preventDefault();
        zone.classList.remove('active');
        if (event.dataTransfer.files.length) input.files = event.dataTransfer.files;
    });
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        const task = new XMLHttpRequest();
        task.open('POST', form.action);
        task.setRequestHeader('Accept', 'application/json');
        task.timeout = 60_000;
        progress.hidden = false;
        submit.disabled = true;
        status.textContent = 'Wysyłanie zdjęć…';
        task.upload.addEventListener('progress', (update) => {
            if (update.lengthComputable) progress.value = Math.round(update.loaded * 100 / update.total);
        });
        const failure = (message) => {
            submit.disabled = false;
            status.textContent = message || 'Nie udało się przesłać zdjęć. Spróbuj ponownie.';
        };
        task.addEventListener('load', () => {
            if (task.status >= 200 && task.status < 300) {
                window.location.reload();
                return;
            }
            try { failure(JSON.parse(task.responseText).message); } catch { failure(); }
        });
        task.addEventListener('error', () => failure());
        task.addEventListener('timeout', () => failure());
        task.send(new FormData(form));
    });
}
for (const button of document.querySelectorAll('[data-job-share]')) {
    if (!navigator.share && !navigator.clipboard) continue;
    button.hidden = false;
    button.addEventListener('click', async () => {
        const status = document.querySelector('[data-share-status]');
        try {
            if (navigator.share) {
                await navigator.share({url: button.dataset.jobShare});
            } else {
                await navigator.clipboard.writeText(button.dataset.jobShare);
                status.textContent = 'Skopiowano odnośnik';
            }
        } catch (error) {
            if (error.name !== 'AbortError') status.textContent = 'Nie udało się udostępnić odnośnika';
        }
    });
}
for (const button of document.querySelectorAll('[data-job-print]')) {
    button.addEventListener('click', () => window.print());
}
for (const group of document.querySelectorAll('[data-estimate]')) {
    const rows = group.querySelector('[data-estimate-rows]');
    const template = group.querySelector('[data-estimate-template]');
    const add = group.querySelector('[data-estimate-add]');
    let next = Math.max(-1, ...Array.from(rows.querySelectorAll('input[name$="[name]"]'), (input) => Number(input.name.match(/\d+/)?.[0] ?? -1))) + 1;
    const bind = (row) => {
        const remove = row.querySelector('[data-estimate-remove]');
        remove.hidden = false;
        remove.addEventListener('click', () => {
            row.remove();
            add.disabled = false;
            add.focus();
        });
    };
    for (const row of rows.querySelectorAll('[data-estimate-row]')) bind(row);
    add.hidden = false;
    add.addEventListener('click', () => {
        if (rows.childElementCount >= 24) return;
        const fragment = template.content.cloneNode(true);
        const row = fragment.querySelector('[data-estimate-row]');
        for (const field of row.querySelectorAll('[name]')) field.name = field.name.replace('__INDEX__', String(next));
        next++;
        bind(row);
        rows.append(fragment);
        row.querySelector('input').focus();
        add.disabled = rows.childElementCount >= 24;
    });
}

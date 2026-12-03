const thread = document.querySelector('[data-thread]');
const header = document.querySelector('[data-communication-header]');
const inbox = document.querySelector('[data-inbox-poll]');
const timeline = thread?.querySelector('[data-timeline]');
const list = thread?.querySelector('[data-message-list]');
const feedback = thread?.querySelector('[data-chat-feedback]');
const composer = thread?.querySelector('[data-send-form]');
const csrf = thread?.dataset.csrf;
const scrollKey = 'warszawa.inbox-scroll';
let cursor = Number(thread?.dataset.cursor ?? 0);
let seen = Number(thread?.dataset.seenPosition ?? 0);
let unread = thread?.dataset.manualUnread === '1';
let acknowledging = false;

function element(tag, value = '', className = '') {
    const node = document.createElement(tag);
    node.textContent = value;
    if (className) node.className = className;
    return node;
}
function link(label, href, className = '') {
    const node = element('a', label, className);
    node.href = href;
    return node;
}
function button(label, attribute, value = '') {
    const node = element('button', label);
    node.type = 'button';
    node.dataset[attribute] = value;
    return node;
}
function badges(values) {
    if (!values) return;
    for (const badge of document.querySelectorAll('[data-communication-count]')) {
        const count = Number(values[badge.dataset.communicationCount]);
        if (!Number.isFinite(count)) continue;
        badge.hidden = count < 1;
        badge.textContent = count > 99 ? '99+' : String(count);
    }
}
function inboxRows(rows) {
    const section = document.querySelector('.message-thread-list');
    if (!section || !rows) return;
    const existing = new Map([...section.querySelectorAll('[data-inbox-id]')].map(node => [node.dataset.inboxId,node]));
    for (const row of [...rows].reverse()) {
        let tile = existing.get(row.id);
        if (!tile) {
            section.querySelector('.message-zero')?.remove();
            tile = link('',row.url,'message-row');
            tile.dataset.inboxId = row.id;
            tile.dataset.openThread = '';
            const preview = element('span', '', 'meta');
            preview.dataset.inboxPreview = '';
            const title = element('span', '', 'message-row-main');
            title.append(element('strong',row.peer),preview);
            const meta = element('span','','message-row-meta');
            const time = element('small');
            time.dataset.inboxDate = '';
            meta.append(time);
            tile.append(element('span',row.peer.slice(0,1),'message-thumb'),title,meta);
            const entry = element('li');
            entry.append(tile);
            section.prepend(entry);
        }
        tile.querySelector('[data-inbox-preview]').textContent = row.preview;
        tile.querySelector('[data-inbox-date]').textContent = row.date;
        let badge = tile.querySelector('.message-badge');
        if (!badge && row.count) {
            badge = element('span','','message-badge');
            badge.setAttribute('aria-label','Nieprzeczytane wiadomości');
            tile.querySelector('.message-row-meta').append(badge);
        }
        if (badge) {
            badge.hidden = !row.count;
            badge.textContent = row.count > 99 ? '99+' : String(row.count);
        }
        section.prepend(tile.closest('li'));
    }
    while (section.children.length > 16) section.lastElementChild.remove();
}
function bubble(item) {
    const node = element('li', '', 'message-bubble' + (item.mine ? ' is-mine' : ''));
    node.dataset.position = item.position;
    node.dataset.mine = item.mine ? '1' : '0';
    if (item.quote) node.append(element('blockquote', item.quote));
    if (item.warn) node.append(element('p','Zachowaj ostrożność. Nie udostępniaj danych karty ani kodów i sprawdź adres strony.','message-warning'));
    if (item.text) {
        const text = element('p', item.text, 'message-text');
        text.dataset.messageText = '';
        node.append(text);
    }
    if (item.attachments.length) {
        const photos = element('div','','message-photos');
        for (const image of item.attachments) {
            const box = element('div');
            const preview = link('',image.url);
            preview.setAttribute('aria-label','Powiększ zdjęcie');
            const img = element('img');
            img.src = image.thumb;
            img.alt = 'Zdjęcie w wiadomości';
            img.width = 120;
            img.height = 82;
            preview.append(img);
            box.append(preview,link('Pobierz', image.download, 'text-link'));
            photos.append(box);
        }
        node.append(photos);
    }
    const meta = element('div','','message-bubble-meta');
    meta.append(element('time', item.time));
    if (item.mine) {
        const state = element('span', 'Wysłano');
        state.dataset.receipt = '';
        meta.append(state);
    }
    const actions = element('div','','message-bubble-actions');
    if (composer) actions.append(button('Odpowiedz','reply'));
    if (item.text) actions.append(button('Kopiuj','copy'));
    if (!item.mine && thread.dataset.report) {
        const report = new URL(thread.dataset.report);
        report.searchParams.set('position', item.position);
        actions.append(link('Zgłoś wiadomość', report.href));
    }
    node.append(meta, actions);
    return node;
}
function atBottom() {
    return !timeline || timeline.scrollHeight - timeline.scrollTop - timeline.clientHeight < 75;
}
async function acknowledge() {
    if (!thread?.dataset.poll || document.hidden || !atBottom() || acknowledging || (!unread && cursor <= seen)) return;
    const position = cursor;
    acknowledging = true;
    try {
        const response = await fetch(thread.dataset.seen, {method:'POST', headers:{ Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf },
            body: JSON.stringify({ position }), signal:AbortSignal.timeout(10000)});
        if (response.ok) {
            seen = position;
            unread = false;
            badges(await response.json());
        }
    } catch { /* The next visible poll can confirm the read position. */ }
    finally { acknowledging = false; }
}
function consume(data) {
    badges(data.badges ?? (Array.isArray(data.messages) ? null : data));
    if (inbox) inboxRows(data.recent);
    if (!list || !Array.isArray(data.messages)) return;
    const wasAtBottom = atBottom();
    for (const item of data.messages) {
        if (item.position <= cursor) continue;
        thread.querySelector('[data-empty-thread]')?.remove();
        list.append(bubble(item));
        cursor = item.position;
    }
    for (const row of list.querySelectorAll('[data-receipt]')) {
        const read = Number(row.closest('[data-position]').dataset.position) <= data.read;
        row.textContent = read ? 'Przeczytano' : 'Wysłano';
    }
    if (wasAtBottom) timeline.scrollTop = timeline.scrollHeight;
    if (!data.more) void acknowledge();
}

const endpoint = thread?.dataset.poll || (!thread ? inbox?.dataset.inboxPoll ?? header?.dataset.communicationHeader : null);
const delay = Number(thread?.dataset.delay ?? inbox?.dataset.delay ?? header?.dataset.delay ?? 60) * 1000;
const maxBackoff = Number(thread?.dataset.backoff ?? inbox?.dataset.backoff ?? header?.dataset.backoff ?? 180) * 1000;
let timer;
let request;
let failure = 0;
let etag;
let etagUrl;
let refreshSoon = false;

function schedule(wait) {
    clearTimeout(timer);
    if (endpoint && !document.hidden && navigator.onLine) timer = setTimeout(poll, wait);
}
async function poll() {
    if (!endpoint || document.hidden || !navigator.onLine || request) return;
    request = new AbortController();
    const url = new URL(endpoint);
    if (thread) url.searchParams.set('after', cursor);
    let next = delay;
    try {
        const headers = { Accept:'application/json' };
        if (etag && etagUrl === url.href) headers['If-None-Match'] = etag;
        const response = await fetch(url,{headers,signal:AbortSignal.any([request.signal,AbortSignal.timeout(12000)])});
        if (response.status === 401 || response.status === 403 || response.status === 404 || response.redirected) {
            if (feedback) feedback.textContent = 'Zaloguj się ponownie lub wróć do skrzynki.';
            next = maxBackoff;
            return;
        }
        if (response.status === 304) {
            failure = 0;
            void acknowledge();
            return;
        }
        if (!response.ok) throw new Error('Poll');
        const data = await response.json();
        etag = response.headers.get('ETag');
        etagUrl = url.href;
        if (failure && feedback?.dataset.connection === '1') {
            feedback.textContent = 'Połączenie przywrócone.';
            feedback.dataset.connection = '0';
        }
        failure = 0;
        consume(data);
        if (data.more) next = 250;
    } catch (error) {
        if (error.name !== 'AbortError') {
            failure++;
            next = Math.min(maxBackoff,delay*Math.pow(2,Math.min(5,failure)) + Math.random()*700);
            if (feedback) { feedback.dataset.connection = '1'; feedback.textContent = 'Brak połączenia. Ponowię odświeżanie.'; }
        }
    } finally {
        request = null;
        schedule(refreshSoon ? 0 : next);
        refreshSoon = false;
    }
}
if (endpoint) {
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) { clearTimeout(timer); request?.abort(); }
        else schedule(0);
    });
    window.addEventListener('offline', () => { clearTimeout(timer); request?.abort(); });
    window.addEventListener('online', () => schedule(0));
    schedule(delay);
}
if (timeline && thread?.dataset.poll) {
    timeline.scrollTop = timeline.scrollHeight;
    timeline.addEventListener('scroll', () => void acknowledge(), {passive:true});
    void acknowledge();
}
const inboxList = document.querySelector('[data-inbox-list]');
if (inboxList && !thread) {
    const inboxLocation = new URL(location.href);
    inboxLocation.searchParams.sort();
    inboxList.addEventListener('click', event => {
        if (!(event.target instanceof Element) || !event.target.closest('[data-open-thread]')) return;
        try { sessionStorage.setItem(scrollKey,JSON.stringify([inboxLocation.href,scrollY,inboxList.scrollTop])); } catch { /* Browser storage is optional. */ }
    });
    try {
        const previous = JSON.parse(sessionStorage.getItem(scrollKey) || 'null');
        if (previous?.[0] === inboxLocation.href) {
            requestAnimationFrame(() => { window.scrollTo(0,previous[1]); inboxList.scrollTop = previous[2]; });
            sessionStorage.removeItem(scrollKey);
        }
    } catch { /* Browser storage is optional. */ }
}
if (thread && window.visualViewport) {
    const mobile = matchMedia('(max-width:740px)');
    const adjust = () => {
        if (mobile.matches) thread.style.setProperty('--chat-viewport',`${Math.round(window.visualViewport.height)}px`);
        else thread.style.removeProperty('--chat-viewport');
    };
    window.visualViewport.addEventListener('resize',adjust,{passive:true});
    mobile.addEventListener('change',adjust);
    adjust();
}
if (thread) {
    thread.addEventListener('click', async event => {
        if (!(event.target instanceof Element)) return;
        const control = event.target.closest('[data-reply],[data-copy]');
        if (!control) return;
        const row = control.closest('[data-position]');
        const text = row.querySelector('[data-message-text]')?.textContent ?? 'Zdjęcie';
        if ('copy' in control.dataset) {
            try { await navigator.clipboard.writeText(text); feedback.textContent = 'Skopiowano wiadomość.'; }
            catch { feedback.textContent = 'Zaznacz tekst, aby go skopiować.'; }
        } else if (composer && !composer.elements.body.readOnly) {
            composer.elements.reply.value = row.dataset.position;
            composer.querySelector('[data-reply-text]').textContent = text.slice(0,140);
            composer.querySelector('[data-reply-preview]').hidden = false;
            composer.elements.body.focus();
        }
    });
}

if (composer) {
    const picker = composer.querySelector('[data-image-picker]');
    const drafts = composer.querySelector('[data-drafts]');
    const send = composer.querySelector('button[type="submit"]');
    const reply = composer.querySelector('[data-reply-preview]');
    const cancelReply = composer.querySelector('[data-reply-cancel]');
    const quickMessage = composer.querySelector('[data-quick-message]');
    const originalButton = send.textContent.trim();
    let sending = false;
    let uploading = 0;
    let payload;

    function setBusy() {
        const locked = sending || Boolean(payload);
        send.disabled = sending || uploading > 0;
        picker.disabled = locked;
        cancelReply.disabled = locked;
        if (quickMessage) quickMessage.disabled = locked;
        composer.elements.body.readOnly = locked;
        for (const control of drafts.querySelectorAll('button')) control.disabled = locked;
        composer.setAttribute('aria-busy',String(sending || uploading > 0));
    }
    function clearReply() {
        composer.elements.reply.value = '';
        reply.hidden = true;
    }
    cancelReply.addEventListener('click',clearReply);
    quickMessage?.addEventListener('change', event => {
        if (event.target.value) composer.elements.body.value = event.target.value;
    });
    function uploadFile(file, uuid, card, progress) {
        uploading++;
        setBusy();
        feedback.textContent = 'Przesyłanie zdjęcia…';
        const data = new FormData();
        data.append('image',file);
        data.append('key',uuid);
        const upload = new XMLHttpRequest();
        upload.open('POST',composer.dataset.upload);
        upload.responseType = 'json';
        upload.timeout = 20000;
        upload.setRequestHeader('Accept','application/json');
        upload.setRequestHeader('X-CSRF-TOKEN',csrf);
        upload.upload.onprogress = event => {
            if (event.lengthComputable) progress.value = Math.round(event.loaded*100/event.total);
        };
        upload.onloadend = () => {
            uploading--;
            setBusy();
            const result = upload.response;
            if (upload.status >= 200 && upload.status < 300 && result?.id && result?.thumb) {
                const image = element('img');
                image.src = result.thumb;
                image.alt = 'Zdjęcie do wysłania';
                image.width = 60;
                image.height = 52;
                const input = element('input');
                input.type = 'hidden';
                input.name = 'attachments[]';
                input.value = result.id;
                const remove = button('Usuń zdjęcie','removeUpload',result.id);
                remove.className = 'text-link';
                card.replaceChildren(image,input,remove);
                feedback.textContent = 'Zdjęcie gotowe do wysłania.';
                return;
            }
            feedback.textContent = 'Zdjęcie nie zostało potwierdzone. Możesz ponowić próbę.';
            const retry = button('Ponów przesłanie','retryFile');
            retry.className = 'text-link';
            retry.addEventListener('click',() => { card.replaceChildren(progress); uploadFile(file,uuid,card,progress); });
            const discard = button('Usuń z wersji roboczej','removeLocal');
            discard.className = 'text-link';
            discard.addEventListener('click',() => card.remove());
            card.replaceChildren(retry,discard);
        };
        upload.send(data);
    }
    picker.addEventListener('change',() => {
        const batch = [...picker.files];
        picker.value = '';
        const occupied = drafts.children.length;
        if (batch.length + occupied > Number(composer.dataset.maxFiles)) {
            feedback.textContent = 'Przekroczono limit zdjęć w jednej wiadomości.';
            return;
        }
        for (const file of batch) {
            if (file.size > Number(composer.dataset.maxKib) * 1024) { feedback.textContent = 'Zdjęcie przekracza dozwolony rozmiar.'; continue; }
            const card = element('div','','message-draft');
            const progress = element('progress');
            progress.max = 100;
            progress.setAttribute('aria-label','Postęp przesyłania zdjęcia');
            card.append(progress);
            drafts.append(card);
            uploadFile(file,crypto.randomUUID(),card,progress);
        }
    });
    drafts.addEventListener('click',async event => {
        if (!(event.target instanceof Element) || !event.target.matches('[data-remove-upload]') || payload) return;
        const control = event.target;
        try {
            const response = await fetch(composer.dataset.discard.replace('FILEID',control.dataset.removeUpload),
                {method:'DELETE',headers:{ Accept:'application/json','X-CSRF-TOKEN':csrf },signal:AbortSignal.timeout(12000)});
            if (!response.ok) throw new Error('Remove');
            control.closest('.message-draft').remove();
        } catch { feedback.textContent = 'Nie udało się usunąć zdjęcia. Spróbuj ponownie.'; }
    });
    composer.addEventListener('submit',async event => {
        event.preventDefault();
        if (sending || uploading) return;
        if (drafts.querySelector('[data-retry-file]')) { feedback.textContent = 'Ponów przesyłanie zdjęcia lub usuń je przed wysłaniem.'; return; }
        const text = composer.elements.body.value;
        const attachments = [...drafts.querySelectorAll('input[name="attachments[]"]')].map(input => input.value);
        if (!text.trim() && !attachments.length) { feedback.textContent = 'Wpisz wiadomość lub dodaj zdjęcie.'; composer.elements.body.focus(); return; }
        const quote = composer.elements.reply.value ? Number(composer.elements.reply.value) : null;
        payload ??= { key:composer.elements.key.value, body:text, reply:quote, attachments };
        sending = true;
        setBusy();
        feedback.textContent = 'Wysyłanie wiadomości…';
        try {
            const response = await fetch(composer.action,{method:'POST',headers:{ Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf },
                body:JSON.stringify(payload),signal:AbortSignal.timeout(12000)});
            if (response.redirected || response.status === 401 || response.status === 419) {
                feedback.textContent = 'Sesja wygasła. Skopiuj wersję roboczą przed ponownym logowaniem.';
                return;
            }
            const result = await response.json();
            if (response.status >= 500) throw new Error('Server');
            if (!response.ok) {
                feedback.textContent = Object.values(result.errors ?? {}).flat()[0] ?? result.message ?? 'Wysyłka jest niedostępna.';
                payload = null;
                send.textContent = originalButton;
                return;
            }
            if (!Number.isInteger(result.position)) throw new Error('Missing receipt');
            payload = null;
            composer.elements.key.value = crypto.randomUUID();
            composer.elements.body.value = '';
            drafts.replaceChildren();
            clearReply();
            send.textContent = originalButton;
            feedback.textContent = 'Wiadomość została wysłana.';
            if (request) refreshSoon = true;
            else schedule(0);
        } catch {
            feedback.textContent = 'Brak potwierdzenia zapisu. Ponów tę samą próbę po odzyskaniu połączenia.';
            send.textContent = 'Ponów wysłanie';
        } finally {
            sending = false;
            setBusy();
        }
    });
}

import { eligibleTcf } from './tcf.js';

const slots = [...document.querySelectorAll('[data-adsense-ticket]')];
const cmpHost = document.querySelector('[data-cmp-script]');
const googleScript = 'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js';

let consent = false;
let consentRevision = 0;
let codeLoaded = false;
let providerScript;
let cmpListener;
let listening = false;
let requests = 0;

const local = slot => slot.dataset.adsenseConsent === 'yes' && navigator.globalPrivacyControl !== true && navigator.doNotTrack !== '1';

function restore(slot) {
    slot.querySelector('[data-adsense-unit]').replaceChildren();
    slot.querySelector('[data-adsense-placement]').hidden = true;
    const fallback = slot.querySelector('[data-adsense-fallback]');
    if (fallback) fallback.hidden = false;
}

function applyConsent(granted) {
    if (consent === granted) return;
    consent = granted;
    consentRevision += 1;
    if (granted) {
        slots.forEach(slot => {
            if (slot.dataset.adsenseVisible === 'yes') void requestAd(slot);
        });
    } else {
        slots.forEach(restore);
    }
}

if ('BroadcastChannel' in window) {
    const changes = new BroadcastChannel('warszawa-uslugi-privacy');
    if (document.querySelector('[data-privacy-changed]')) changes.postMessage('changed');
    changes.addEventListener('message', () => {
        slots.forEach(slot => { slot.dataset.adsenseConsent = 'no'; });
        applyConsent(false);
        slots.forEach(restore);
        if (codeLoaded) window.location.reload();
    });
}

function loadScript(src) {
    return new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.async = true;
        script.src = src;
        if (src.startsWith(googleScript)) script.crossOrigin = 'anonymous';
        script.addEventListener('load', resolve, { once: true });
        script.addEventListener('error', reject, { once: true });
        document.head.append(script);
    });
}

function checkTcf(data, ok) {
    if (Number.isInteger(data?.listenerId)) cmpListener = data.listenerId;
    const hasConsentString = typeof data?.tcString === 'string' && data.tcString.length > 0;
    const accepted = ok === true && eligibleTcf(data, Number(cmpHost.dataset.cmpId), hasConsentString);
    applyConsent(accepted);
}

function listenCmp() {
    if (!cmpHost?.dataset.cmpId || listening || typeof window.__tcfapi !== 'function') return;
    listening = true;
    try {
        window.__tcfapi('addEventListener', 2, checkTcf);
    } catch {
        applyConsent(false);
    }
}

if (cmpHost) {
    const error = () => {
        applyConsent(false);
        const status = cmpHost.querySelector('[data-cmp-status]');
        if (status) status.textContent = 'Dostawca zgód jest chwilowo niedostępny.';
    };
    void loadScript(cmpHost.dataset.cmpScript).then(listenCmp, error);
    window.addEventListener('load', listenCmp, { once: true });
    const timer = window.setInterval(listenCmp, 200);
    window.setTimeout(() => {
        window.clearInterval(timer);
        listenCmp();
        if (!listening && !window.googlefc) error();
    }, 5000);
    cmpHost.querySelector('[data-cmp-open]')?.addEventListener('click', () => {
        if (!window.googlefc) {
            error();
            return;
        }
        window.googlefc.callbackQueue ??= [];
        window.googlefc.callbackQueue.push({ CONSENT_API_READY: () => {
            if (typeof window.googlefc.showRevocationMessage === 'function') window.googlefc.showRevocationMessage();
            else error();
        } });
    });
}

function provider(client) {
    if (!providerScript) {
        codeLoaded = true;
        providerScript = loadScript(googleScript + '?client=' + encodeURIComponent(client));
    }
    return providerScript;
}

async function requestAd(slot) {
    const live = slot.dataset.adsenseMode === 'live';
    if (!local(slot) || (live && !consent) || slot.dataset.adsenseRequested || document.hidden || requests >= 3) return;
    slot.dataset.adsenseRequested = 'yes';
    requests += 1;
    const version = consentRevision;
    const stillAllowed = () => local(slot) && (!live || (consent && version === consentRevision));
    try {
        const reply = await fetch(slot.dataset.adsenseUrl, {
            method: 'POST', credentials: 'same-origin', cache: 'no-store',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': slot.dataset.adsenseCsrf },
            body: JSON.stringify({ ticket: slot.dataset.adsenseTicket }),
        });
        if (!reply.ok) return;
        const data = await reply.json();
        if (!stillAllowed()) return;
        const contents = slot.querySelector('[data-adsense-unit]');
        const placement = slot.querySelector('[data-adsense-placement]');
        const fallback = slot.querySelector('[data-adsense-fallback]');
        if (data.mode === 'empty') {
            slot.dataset.adsenseResult = 'empty';
            return;
        }
        if (data.mode === 'test' && !live) {
            contents.textContent = 'Miejsce reklamowe · tryb testowy';
            slot.dataset.adsenseResult = 'test';
        } else if (data.mode === 'live' && live && /^ca-pub-\d{16}$/.test(data.client) && /^\d{1,20}$/.test(data.unit)) {
            await provider(data.client);
            if (!stillAllowed()) return;
            const ad = document.createElement('ins');
            ad.className = 'adsbygoogle portal-adsense-unit';
            ad.dataset.adClient = data.client;
            ad.dataset.adSlot = data.unit;
            ad.dataset.adFormat = 'auto';
            ad.dataset.fullWidthResponsive = 'false';
            contents.replaceChildren(ad);
            const observer = new MutationObserver(() => {
                if (ad.dataset.adStatus === 'unfilled') {
                    observer.disconnect();
                    restore(slot);
                    slot.dataset.adsenseResult = 'empty';
                } else if (ad.dataset.adStatus === 'filled') {
                    observer.disconnect();
                    slot.dataset.adsenseResult = 'filled';
                }
            });
            observer.observe(ad, { attributes: true, attributeFilter: ['data-ad-status'] });
            window.setTimeout(() => {
                observer.disconnect();
                if (ad.dataset.adStatus !== 'filled') restore(slot);
            }, 12000);
            placement.hidden = false;
            if (fallback) fallback.hidden = true;
            (window.adsbygoogle ??= []).push({});
            return;
        } else {
            return;
        }
        placement.hidden = false;
        if (fallback) fallback.hidden = true;
    } catch {
        restore(slot);
    }
}

if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver(entries => {
        for (const entry of entries) {
            entry.target.dataset.adsenseVisible = entry.isIntersecting ? 'yes' : 'no';
            if (entry.isIntersecting) void requestAd(entry.target);
        }
    });
    slots.filter(local).forEach(slot => observer.observe(slot));
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) slots.filter(slot => slot.dataset.adsenseVisible === 'yes').forEach(slot => void requestAd(slot));
    });
    window.addEventListener('pagehide', () => {
        observer.disconnect();
        if (cmpListener !== undefined && typeof window.__tcfapi === 'function') {
            window.__tcfapi('removeEventListener', 2, () => {}, cmpListener);
        }
    }, { once: true });
    window.addEventListener('pageshow', event => { if (event.persisted && slots.length) window.location.reload(); });
}

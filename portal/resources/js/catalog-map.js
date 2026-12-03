import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

export function mount(container) {
    const companyMap = container.dataset.mapKind === 'company';
    const jobMap = container.dataset.mapKind === 'job';
    const groupNoun = jobMap ? 'zleceń' : (companyMap ? 'firm' : 'ofert');
    const singleNoun = jobMap ? 'zlecenie' : (companyMap ? 'firma' : 'oferta');
    const fewNoun = jobMap ? 'zlecenia' : (companyMap ? 'firmy' : 'oferty');
    const options = JSON.parse(container.dataset.mapOptions);
    const origin = JSON.parse(container.dataset.mapOrigin);
    const radius = Number(container.dataset.mapRadius);
    const initialZoom = radius >= 40 ? 9 : radius >= 15 ? 10 : 11;
    const references = JSON.parse(container.dataset.mapReferences);
    const canvas = container.querySelector('[data-map-canvas]');
    const heading = container.querySelector('[data-map-count]');
    const provider = container.querySelector('[data-map-provider]');
    const map = L.map(canvas, { minZoom: 9, maxZoom: options.maxZoom, scrollWheelZoom: false,
        maxBounds: L.latLngBounds([51.02, 19.05], [53.8, 23.75]), maxBoundsViscosity: 0.9 }).setView(origin, initialZoom);
    const referenceLayer = L.layerGroup().addTo(map);
    references.forEach(point => {
        const label = document.createElement('span');
        label.textContent = point.name;
        L.circleMarker([point.lat,point.lon], { radius: 3, fillOpacity: .8, opacity: .8, color: '#768ba8' })
            .bindTooltip(label, { permanent: false, direction: 'top' }).addTo(referenceLayer);
    });
    if (options.tiles) {
        const text = document.createElement(options.attributionUrl ? 'a' : 'span');
        text.textContent = options.attribution;
        if (options.attributionUrl) text.href = options.attributionUrl;
        const tiles = L.tileLayer(options.tiles, { attribution: text.outerHTML, maxZoom: options.maxZoom,
            referrerPolicy: 'strict-origin-when-cross-origin', keepBuffer: 1, updateWhenIdle: true });
        tiles.on('tileerror', () => {
            tiles.remove();
            provider.textContent = 'Kafelki są chwilowo niedostępne. Widoczne są punkty referencyjne i znaczniki ' + groupNoun + '.';
        });
        tiles.addTo(map);
    } else {
        provider.textContent = 'Mapa referencyjna bez kafelków. Pozycje oznaczają miejscowości i dzielnice.';
    }
    const group = L.layerGroup();
    group.addTo(map);
    let timer;
    let pending;
    async function update() {
        pending?.abort();
        pending = new AbortController();
        const signal = pending.signal;
        heading.textContent = jobMap ? 'Sprawdzam zlecenia w obszarze…' : (companyMap ? 'Sprawdzam firmy w obszarze…' : 'Sprawdzam oferty w obszarze…');
        const bounds = map.getBounds();
        const url = new URL(container.dataset.resultsMap);
        for (const [key,value] of Object.entries({ south:bounds.getSouth(),north:bounds.getNorth(),west:bounds.getWest(),east:bounds.getEast() })) {
            url.searchParams.set(key, value.toFixed(5));
        }
        try {
            const response = await fetch(url, { signal, headers:{ Accept:'application/json' } });
            if (response.status === 422) {
                group.clearLayers();
                heading.textContent = 'Przybliż mapę do Warszawy i okolic.';
                return;
            }
            if (!response.ok) throw new Error('Map requests failed');
            const result = await response.json();
            if (signal.aborted) return;
            group.clearLayers();
            const clusters = new Map();
            for (const point of result.points) {
                const projected = map.latLngToContainerPoint([point.lat,point.lon]);
                const cell = Math.floor(projected.x/42) + ':' + Math.floor(projected.y/42);
                const members = clusters.get(cell) ?? [];
                members.push(point);
                clusters.set(cell, members);
            }
            for (const members of clusters.values()) {
                const point = members[0];
                if (members.length > 1) {
                    const total = members.reduce((sum, member) => sum + member.count, 0);
                    const lat = members.reduce((sum, member) => sum + member.lat, 0) / members.length;
                    const lon = members.reduce((sum, member) => sum + member.lon, 0) / members.length;
                    const cluster = L.divIcon({ className:'catalog-pin catalog-cluster', html:String(total),
                        iconSize:[38,38], iconAnchor:[19,19] });
                    L.marker([lat,lon], { icon:cluster, title:total + ' ' + groupNoun + ' w pobliżu', alt:total + ' ' + groupNoun + ' w pobliżu' })
                        .on('click', () => map.setView([lat,lon],Math.min(options.maxZoom,map.getZoom()+2))).addTo(group);
                    continue;
                }
                const icon = L.divIcon({ className:'catalog-pin', html:String(Number(point.count)),
                    iconSize:[32,32], iconAnchor:[16,16] });
                const content = document.createElement('div');
                const title = document.createElement('strong');
                title.textContent = point.label;
                const count = document.createElement('p');
                count.textContent = point.count + (point.count === 1 ? ' ' + singleNoun : ' ' + groupNoun) + ' w tej lokalizacji';
                content.append(title,count);
                const link = document.createElement('a');
                if (point.url) {
                    link.textContent = point.title;
                    link.href = point.url;
                    content.append(link);
                    if (point.price) {
                        const price = document.createElement('p');
                        price.textContent = point.price;
                        content.append(price);
                    }
                } else {
                    link.textContent = 'Zobacz oferty w tej lokalizacji';
                    link.href = point.placeUrl;
                    content.append(link);
                }
                L.marker([point.lat,point.lon], { icon, title:point.label, alt:point.label }).bindPopup(content).addTo(group);
            }
            const plural = new Intl.PluralRules('pl').select(result.count);
            const noun = plural === 'one' ? singleNoun : plural === 'few' ? fewNoun : groupNoun;
            heading.textContent = (result.limited ? 'Co najmniej ' : '') + result.count + ' ' + noun + ' w widocznym obszarze';
        } catch (error) {
            if (error.name !== 'AbortError') heading.textContent = 'Dane mapy są chwilowo niedostępne. Skorzystaj z listy.';
        }
    }
    map.on('moveend', () => {
        clearTimeout(timer);
        timer = setTimeout(update,350);
    });
    container.querySelector('[data-map-refresh]').addEventListener('click', update);
    requestAnimationFrame(() => { map.invalidateSize(); update(); });
}

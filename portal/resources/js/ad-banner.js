const maximumFileBytes = 3 * 1024 * 1024;
const rasterTypes = ['image/jpeg', 'image/png', 'image/webp'];

async function bitmap(file) {
    if (!file) return null;
    if (file.size > maximumFileBytes || !rasterTypes.includes(file.type)) {
        throw new Error('Wybierz obraz JPG, PNG lub WebP do 3 MB.');
    }
    const image = await createImageBitmap(file);
    if (image.width * image.height > 5_000_000) {
        image.close();
        throw new Error('Wybierz zdjęcie do 5 megapikseli.');
    }
    return image;
}

function cover(context, image, x, y, width, height) {
    if (!image) return;
    const scale = Math.max(width / image.width, height / image.height);
    const cropWidth = width / scale;
    const cropHeight = height / scale;
    context.drawImage(image, (image.width - cropWidth) / 2, (image.height - cropHeight) / 2, cropWidth, cropHeight, x, y, width, height);
}

function text(context, value, x, y, width, fontSize, lines, weight) {
    context.font = weight + ' ' + fontSize + 'px Manrope, sans-serif';
    const words = value.trim().split(/\s+/);
    const rows = [''];
    for (const word of words) {
        const last = rows.length - 1;
        const candidate = (rows[last] + ' ' + word).trim();
        if (context.measureText(candidate).width > width && rows[last]) {
            if (rows.length >= lines) break;
            rows.push(word);
        } else {
            rows[last] = candidate;
        }
    }
    const lineHeight = fontSize * 1.18;
    rows.forEach((row, index) => context.fillText(row, x, y + index * lineHeight, width));
    return rows.length * lineHeight;
}

async function generate(form, canvas) {
    const format = form.elements.namedItem('format').selectedOptions[0];
    const width = Number(format.dataset.width);
    const height = Number(format.dataset.height);
    if (!width || !height) throw new Error('Wybierz format banera.');
    const generator = form.querySelector('[data-ad-generator]');
    const photo = await bitmap(generator.querySelector('[data-ad-photo]').files[0]);
    let logo;
    try {
        logo = await bitmap(generator.querySelector('[data-ad-logo]').files[0]);
        await document.fonts.ready;
        canvas.width = width;
        canvas.height = height;
        const context = canvas.getContext('2d');
        const edge = Math.min(width * .065, height * .13);
        const split = generator.querySelector('[data-ad-layout]').value === 'photo' && photo;
        const photoX = split ? Math.round(width * .60) : 0;
        const copyWidth = (split ? photoX : width) - 2 * edge;
        context.fillStyle = generator.querySelector('[data-ad-color]').value;
        context.fillRect(0, 0, width, height);
        cover(context, photo, photoX, 0, width - photoX, height);
        if (!split && photo) {
            context.fillStyle = 'rgba(7, 23, 41, .70)';
            context.fillRect(0, 0, width, height);
        }
        let top = edge;
        if (logo && height >= 150) {
            const ratio = Math.min(height * .16 / logo.height, copyWidth * .35 / logo.width);
            context.drawImage(logo, edge, top, logo.width * ratio, logo.height * ratio);
            top += logo.height * ratio + edge * .45;
        }
        const title = form.elements.namedItem('title').value;
        if (!title.trim()) throw new Error('Wpisz tytuł kreacji przed generowaniem.');
        context.textBaseline = 'top';
        context.fillStyle = '#fff';
        top += text(context, title, edge, top, copyWidth, Math.max(12, Math.min(height * .17, copyWidth * .12)), 2, '800');
        const description = form.elements.namedItem('description').value;
        if (description.trim() && height >= 180) {
            top += text(context, description, edge, top + edge * .15, copyWidth, Math.max(13, height * .073), 2, '600');
        }
        const cta = form.elements.namedItem('cta').value.trim();
        if (cta) {
            const fontSize = Math.max(11, Math.min(height * .13, 30));
            const buttonY = Math.max(top + edge * .36, height - edge - fontSize * 1.8);
            context.font = '800 ' + fontSize + 'px Manrope, sans-serif';
            const buttonWidth = Math.min(copyWidth, context.measureText(cta).width + edge);
            context.fillStyle = '#fff';
            context.fillRect(edge, buttonY, buttonWidth, fontSize * 1.55);
            context.fillStyle = '#163958';
            context.fillText(cta, edge * 1.45, buttonY + fontSize * .27, buttonWidth - edge * .8);
        }
        const image = await new Promise((resolve) => canvas.toBlob(resolve, 'image/webp', .88));
        if (!image || image.size > maximumFileBytes) throw new Error('Przeglądarka nie zapisała obrazu w wymaganym rozmiarze.');
        const file = new File([image], 'baner-warszawa.' + (image.type === 'image/webp' ? 'webp' : 'png'), { type: image.type });
        const transfer = new DataTransfer();
        transfer.items.add(file);
        form.elements.namedItem('image').files = transfer.files;
        canvas.hidden = false;
    } finally {
        photo?.close();
        logo?.close();
    }
}

document.querySelectorAll('[data-ad-generator-form]').forEach((form) => {
    const generator = form.querySelector('[data-ad-generator]');
    const button = generator.querySelector('button');
    const status = generator.querySelector('[role=status]');
    const canvas = generator.querySelector('canvas');
    generator.hidden = false;
    button.addEventListener('click', async () => {
        button.disabled = true;
        status.textContent = 'Przygotowuję obraz…';
        try {
            await generate(form, canvas);
            status.textContent = 'Baner został dodany w polu Plik kreacji. Sprawdź podgląd przed zgłoszeniem.';
        } catch (error) {
            status.textContent = error.message || 'Nie udało się przygotować obrazu.';
        } finally {
            button.disabled = false;
        }
    });
});

const sponsoredCards = document.querySelectorAll('[data-mon-view]');
if ('IntersectionObserver' in window && sponsoredCards.length) {
    const observer = new IntersectionObserver((entries) => {
        for (const entry of entries) {
            if (!entry.isIntersecting || entry.intersectionRatio < 0.5) continue;
            const card = entry.target;
            observer.unobserve(card);
            fetch(card.dataset.monView, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'X-CSRF-TOKEN': card.dataset.monCsrf, 'Accept': 'application/json' },
                keepalive: true
            }).catch(() => {});
        }
    }, { threshold: 0.5 });
    sponsoredCards.forEach((card) => observer.observe(card));
}

window.WarszawaConcept = {
  detailLayout: 'summary-first',
  home(ui) {
    return `<div class="shell c-home">
      <div class="c-fold">
        <aside id="kategorie" class="c-categories">${ui.categoryRail({ title: 'Kategorie' })}</aside>
        <section class="c-hero" aria-labelledby="hero-title">
          <div class="c-hero-photo">${ui.image('c-studio', '', { eager: true })}</div>
          <div class="c-hero-copy">
            <h1 id="hero-title">Dobry biznes<br>jest blisko.</h1>
            <p class="hero-description">Ogłoszenia i usługi z Warszawy i okolic.</p>
            ${ui.searchForm()}
          </div>
        </section>
        <div class="c-ad-column">
          ${ui.advertisement('display')}
          <a class="c-company-link" href="#firmy">${ui.icon('briefcase', 25)}<span><strong>Katalog firm</strong><small>Znajdź lokalnych wykonawców</small></span>${ui.icon('arrow-up', 18)}</a>
          <a class="c-company-link" href="#zlecenia">${ui.icon('list', 25)}<span><strong>Giełda zleceń</strong><small>Zobacz zapotrzebowanie</small></span>${ui.icon('arrow-up', 18)}</a>
        </div>
      </div>
      <div class="c-market section">${ui.featured(3)}${ui.recent('rows')}</div>
      ${ui.businessDirectory()}
      ${ui.advertisement('wide')}
      <div class="two-col section">${ui.popularServices()}${ui.jobBoard()}</div>
      ${ui.neighborhoods()}
      ${ui.guideArticles()}
    </div>`;
  },
};

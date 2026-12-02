window.WarszawaConcept = {
  defaultView: 'lista',
  detailLayout: 'editorial',
  home(ui) {
    return `<section class="b-hero" aria-labelledby="hero-title">
      <div class="b-hero-photo">${ui.image('b-city', '', { eager: true })}</div>
      <div class="shell b-hero-copy">
        <p class="b-edition"><span></span> Warszawa i okolice</p>
        <h1 id="hero-title">Warszawa.<br>Po sąsiedzku.</h1>
        <p class="hero-description">Ogłoszenia, firmy i zlecenia z całej metropolii.</p>
        ${ui.searchForm()}
      </div>
    </section>
    <div class="shell b-home">
      <div class="b-editorial section">
        <aside id="kategorie" class="b-category-panel">${ui.categoryRail({ title: 'Przeglądaj kategorie', promotional: true })}</aside>
        ${ui.featured(3)}
      </div>
      ${ui.neighborhoods()}
      ${ui.advertisement('wide')}
      <div class="b-market section">${ui.recent('rows')}${ui.popularServices()}</div>
      ${ui.businessDirectory()}
      ${ui.jobBoard()}
      ${ui.guideArticles()}
    </div>`;
  },
};

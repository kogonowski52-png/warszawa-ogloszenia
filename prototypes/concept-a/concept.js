window.WarszawaConcept = {
  home(ui) {
    return `<div class="shell a-home">
      <section class="a-hero" aria-labelledby="hero-title">
        <div class="a-hero-photo">${ui.image('a-city', '', { eager: true })}</div>
        <div class="a-hero-copy">
          <p class="a-location">${ui.icon('map-pin', 17)} Warszawa i okolice</p>
          <h1 id="hero-title">Odkryj, co jest<br>blisko Ciebie.</h1>
          <p class="hero-description">Znajdź usługi, rzeczy i miejsca w swojej okolicy.</p>
          ${ui.searchForm()}
        </div>
      </section>
      <section class="section a-categories" id="kategorie">
        ${ui.sectionHead('Odkrywaj kategorie', ui.linkArrow('lista.html', 'Wszystkie ogłoszenia'))}
        ${ui.categoryTiles()}
      </section>
      ${ui.featured()}
      ${ui.advertisement('wide')}
      ${ui.recent()}
      ${ui.businessDirectory()}
      <div class="two-col section">${ui.popularServices()}${ui.jobBoard()}</div>
      ${ui.neighborhoods()}
      ${ui.guideArticles()}
    </div>`;
  },
};

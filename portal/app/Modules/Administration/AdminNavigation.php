<?php

namespace App\Modules\Administration;

use App\Modules\Advertising\AdAdmin;
use App\Modules\Finance\FinanceAdminController;
use App\Modules\Monetization\MonetizationAdmin;
use App\Modules\Users\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * @phpstan-type Entry array{label: string, route: string, ability: string, icon: string, parameters: array<string, string>, matches: list<string>}
 */
final class AdminNavigation
{
    /** @var array<string, list<Entry>> */
    private array $groups = [];

    public function __construct()
    {
        $this->register('Przegląd', 'Pulpit', 'admin.home', 'portal-admin', 'grid');
        $this->register('Przegląd', 'Centrum operacyjne', 'admin.operations', 'portal-admin', 'clipboard', matches: ['admin.operations.show']);
        $this->register('Przegląd', 'Wyszukiwarka', 'admin.lookup', 'portal-admin', 'search', matches: ['admin.lookup.submit']);

        $this->register('Portal', 'Ogłoszenia', 'admin.listings.index', 'listings.manage', 'list', matches: ['admin.listings.show']);
        $this->register('Portal', 'Kategorie i podkategorie', 'admin.catalog.tree', 'catalog.categories', 'grid', ['surface' => 'category']);
        $this->register('Portal', 'Lokalizacje', 'admin.catalog.tree', 'catalog.locations', 'pin', ['surface' => 'location']);
        $this->register('Portal', 'Atrybuty i filtry', 'admin.catalog.attributes', 'catalog.attributes', 'sliders', matches: ['admin.catalog.dictionaries']);
        $this->register('Portal', 'Giełda zleceń', 'jobs.admin.index', 'requests.moderate', 'briefcase', matches: ['jobs.admin.show', 'jobs.admin.case']);
        $this->register('Portal', 'Ustawienia zleceń', 'jobs.admin.settings', 'requests.configure', 'sliders', matches: ['jobs.admin.stats']);
        $this->register('Portal', 'Kredyty zleceń', 'jobs.admin.credits', 'requests.credits', 'tag');
        $this->register('Portal', 'Katalog firm', 'admin.companies.index', 'companies.moderate', 'building', matches: ['admin.companies.show']);
        $this->register('Portal', 'Konfiguracja firm', 'admin.companies.settings', 'companies.manage', 'sliders', matches: ['admin.companies.report']);
        $this->register('Portal', 'Raporty wyszukiwania', 'admin.search', 'search.reports', 'chart');
        $this->register('Portal', 'Limity publikacji', 'admin.listings.policy', 'listings.rules', 'sliders');

        $this->register('CMS i redakcja', 'Pulpit redakcyjny', 'admin.cms.index', 'cms.access', 'grid');
        $this->register('CMS i redakcja', 'Wszystkie materiały', 'admin.cms.entries', 'cms.access', 'list', matches: ['admin.cms.edit', 'admin.cms.compare']);
        $this->register('CMS i redakcja', 'Dodaj materiał', 'admin.cms.create', 'cms.author', 'plus');
        foreach (['news' => 'Aktualności', 'guide' => 'Poradniki', 'event' => 'Wydarzenia', 'sponsored' => 'Artykuły sponsorowane', 'page' => 'Strony informacyjne', 'legal' => 'Dokumenty prawne'] as $type => $label) {
            $this->register('CMS i redakcja', $label, 'admin.cms.entries', 'cms.access', 'clipboard', ['type' => $type]);
        }
        $this->register('CMS i redakcja', 'Szkice', 'admin.cms.entries', 'cms.access', 'clipboard', ['state' => 'draft']);
        $this->register('CMS i redakcja', 'Moderacja materiałów', 'admin.cms.entries', 'cms.review', 'shield', ['state' => 'review']);
        $this->register('CMS i redakcja', 'Kalendarz', 'admin.cms.calendar', 'cms.access', 'clock');
        foreach (['kategorie' => 'Kategorie redakcyjne', 'tagi' => 'Tagi', 'autorzy' => 'Autorzy'] as $kind => $label) {
            $this->register('CMS i redakcja', $label, 'admin.cms.taxonomy', 'cms.taxonomy', 'tag', ['kind' => $kind]);
        }
        $this->register('CMS i redakcja', 'Biblioteka mediów', 'admin.media.index', 'portal.media', 'image');
        $this->register('CMS i redakcja', 'Briefy i pakiety', 'admin.cms.sponsorship', 'cms.edit', 'megaphone');
        $this->register('CMS i redakcja', 'Źródła i RSS', 'admin.cms.sources', 'cms.sources', 'list');
        $this->register('CMS i redakcja', 'Newsletter', 'admin.cms.newsletters', 'cms.newsletters', 'bell');
        $this->register('CMS i redakcja', 'Komentarze', 'admin.cms.comments', 'cms.comments', 'chat');
        $this->register('CMS i redakcja', 'Ustawienia i integracje', 'admin.cms.settings', 'cms.settings', 'sliders');

        $this->register('Użytkownicy', 'Konta prywatne', 'admin.users.index', 'users.read', 'user', ['type' => 'private'], ['admin.users.show']);
        $this->register('Użytkownicy', 'Konta firmowe', 'admin.users.index', 'users.read', 'building', ['type' => 'company']);
        $this->register('Użytkownicy', 'Konta zablokowane', 'admin.users.index', 'users.read', 'shield', ['status' => 'blocked']);
        $this->register('Użytkownicy', 'Podejrzane rejestracje', 'admin.registrations.index', 'users.registration-risk', 'shield', matches: ['admin.registrations.show']);
        $this->register('Użytkownicy', 'Weryfikacje firm', 'admin.companies.cases', 'companies.verify', 'check', ['kind' => 'verify']);

        $this->register('Moderacja', 'Ogłoszenia oczekujące', 'admin.listings.index', 'listings.manage', 'clipboard', ['status' => 'awaiting_moderation']);
        $this->register('Moderacja', 'Zgłoszenia ogłoszeń', 'admin.listings.reports', 'listings.reports', 'shield');
        $this->register('Moderacja', 'Opinie o firmach', 'admin.companies.reviews', 'companies.moderate', 'star', matches: ['admin.companies.review']);
        $this->register('Moderacja', 'Zgłoszenia wizytówek', 'admin.companies.cases', 'companies.moderate', 'building', ['kind' => 'profile_report']);
        $this->register('Moderacja', 'Zgłoszone rozmowy', 'admin.communications.reports', 'messages.moderate', 'chat', matches: ['admin.communications.evidence']);

        foreach (MonetizationAdmin::TABS as $tab => $ability) {
            $label = match ($tab) {
                'raporty' => 'Raporty monetyzacji',
                'promocje' => 'Promocje i widoczność',
                'uprawnienia' => 'Pakiety i abonamenty',
                'ustawienia' => 'Reguły sprzedaży',
                default => ucfirst($tab),
            };
            $this->register('Monetyzacja', $label, 'admin.monetization.index', 'monetization.'.$ability, 'tag', ['tab' => $tab]);
        }
        foreach (FinanceAdminController::TITLES as $section => $label) {
            $this->register('Finanse', $label, 'admin.finance.section', 'finance.'.FinanceAdminController::ABILITIES[$section], 'bag', ['section' => $section]);
        }

        foreach (AdAdmin::TABS as $tab => [$label, $ability]) {
            $this->register('Reklamy', $label, 'admin.ads.index', 'advertising.'.$ability, 'megaphone', ['tab' => $tab]);
        }
        $this->register('Reklamy', 'Raporty emisji', 'admin.ads.report', 'advertising.reports', 'chart');
        $this->register('Reklamy', 'AdSense i CMP', 'admin.adsense.index', 'adsense.configure|adsense.moderate|adsense.reports', 'shield');
        $this->register('Reklamy', 'Generator ads.txt', 'admin.adsense.ads-txt', 'adsense.configure', 'clipboard');

        $this->register('Wygląd', 'Wygląd portalu', 'admin.appearance', 'portal.appearance', 'image', matches: ['admin.appearance.preview']);
        $this->register('Wygląd', 'Sekcje strony głównej', 'admin.homepage', 'portal.appearance', 'home');
        $this->register('Wygląd', 'Menu i stopka', 'admin.menu', 'portal.appearance', 'list');
        $this->register('Wygląd', 'Biblioteka mediów', 'admin.media.index', 'portal.media', 'image');
        $this->register('Komunikacja', 'Zgłoszenia pomocy', 'admin.support.index', 'support.manage', 'clipboard', matches: ['admin.support.show']);
        $this->register('Komunikacja', 'Stan komunikacji', 'admin.communications.index', 'communications.monitor', 'chat');
        $this->register('Komunikacja', 'Komunikaty portalu', 'admin.communications.announcements', 'communications.announce', 'bell');
        $this->register('Komunikacja', 'Ustawienia komunikacji', 'admin.communications.settings', 'communications.configure', 'sliders');

        $this->register('System', 'Ustawienia systemu', 'admin.settings', 'admin.settings', 'sliders');
        $this->register('System', 'Publikacje bez konta', 'admin.guests.index', 'admin.settings', 'list');
        $this->register('System', 'Diagnostyka hostingu', 'admin.diagnostics', 'admin.settings', 'sliders');
        $this->register('System', 'Kolejka i CRON', 'admin.queues', 'admin.queue', 'clock', matches: ['admin.queues.detail']);
        $this->register('System', 'Kopie zapasowe', 'admin.backups', 'admin.backups', 'shield');
        $this->register('System', 'Dziennik audytu', 'admin.audit', 'admin.audit', 'clipboard');
        $this->register('System', 'Tryb konserwacji', 'admin.maintenance', 'admin.maintenance', 'clock');
    }

    /**
     * @param  array<string, string>  $parameters
     * @param  list<string>  $matches
     */
    public function register(string $group, string $label, string $route, string $ability, string $icon, array $parameters = [], array $matches = []): void
    {
        $this->groups[$group][] = compact('label', 'route', 'ability', 'icon', 'parameters', 'matches');
    }

    /** @return array<string, list<Entry>> */
    public function for(User $user): array
    {
        $groups = [];
        foreach ($this->groups as $section => $entries) {
            $allowed = array_values(array_filter($entries, static fn (array $entry): bool => Route::has($entry['route'])
                && $user->canAny(explode('|', $entry['ability']))));
            if ($allowed !== []) {
                $groups[$section] = $allowed;
            }
        }

        return $groups;
    }

    /** @param Entry $entry */
    public function active(array $entry, Request $request): bool
    {
        if ($request->routeIs(...$entry['matches'])) {
            return true;
        }
        if (! $request->routeIs($entry['route'])) {
            return false;
        }
        foreach ($entry['parameters'] as $name => $value) {
            if (($request->route($name) ?? $request->query($name)) !== $value) {
                return false;
            }
        }

        return true;
    }
}

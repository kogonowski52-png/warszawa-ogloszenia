<?php

namespace App\Modules\Core;

use InvalidArgumentException;

final readonly class InstallationProfile
{
    public string $area;

    public string $locativeArea;

    public string $genitiveArea;

    public string $basePath;

    public string $host;

    private function __construct(
        public string $id,
        public string $name,
        public string $shortName,
        public string $url,
        public string $city,
        public string $cityGenitive,
        public string $cityLocative,
        public string $citySlug,
        public string $region,
        public float $latitude,
        public float $longitude,
        public string $logo,
        public string $lightLogo,
        public string $favicon,
        public string $sessionCookie,
        public string $locale,
        public string $currency,
        public string $displayTimezone,
    ) {
        $parts = parse_url($this->url);
        $path = $parts['path'] ?? '';
        if (! in_array($parts['scheme'] ?? '', ['https', 'http'], true) || empty($parts['host'])
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
            || ! preg_match('#^(?:/[A-Za-z0-9_-]+)*$#D', $path)) {
            throw new InvalidArgumentException('APP_URL musi zawierać poprawny origin i opcjonalną ścieżkę instalacji.');
        }
        if ($this->latitude < -90 || $this->latitude > 90 || $this->longitude < -180 || $this->longitude > 180) {
            throw new InvalidArgumentException('Niepoprawne współrzędne obszaru portalu.');
        }

        $this->host = strtolower($parts['host']);
        $this->basePath = $path;
        $this->area = $this->city.' i okolice';
        $this->locativeArea = $this->cityLocative.' i okolicach';
        $this->genitiveArea = $this->cityGenitive.' i okolic';
    }

    public static function current(): self
    {
        return app(self::class);
    }

    public static function configured(): self
    {
        return new self(
            (string) config('installation.id'), (string) config('app.name'), (string) config('installation.short_name'),
            (string) config('app.url'), (string) config('installation.city'), (string) config('installation.city_genitive'),
            (string) config('installation.city_locative'), (string) config('installation.city_slug'), (string) config('installation.region'),
            (float) config('installation.latitude'), (float) config('installation.longitude'), (string) config('installation.logo'),
            (string) config('installation.light_logo'), (string) config('installation.favicon'), (string) config('session.cookie'),
            (string) config('app.locale'), (string) config('portal.currency'), (string) config('portal.display_timezone'),
        );
    }

    /** @return array{float, float} */
    public function center(): array
    {
        return [$this->latitude, $this->longitude];
    }
}

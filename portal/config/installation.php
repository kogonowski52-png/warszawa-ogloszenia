<?php

$id = env('PORTAL_PROFILE', 'warszawa');
$profile = match ($id) {
    'warszawa' => [
        'name' => 'Warszawa Usługi', 'short_name' => 'Warszawa Usługi',
        'url' => 'https://warszawa-uslugi.pl/ogloszenia', 'production_host' => 'warszawa-uslugi.pl',
        'city' => 'Warszawa', 'city_genitive' => 'Warszawy', 'city_locative' => 'Warszawie', 'city_slug' => 'warszawa',
        'region' => 'mazowieckie', 'latitude' => 52.22977, 'longitude' => 21.01178,
        'session_cookie' => 'warszawa_uslugi_session', 'logo' => 'assets/premium/logo.svg',
        'light_logo' => 'assets/premium/logo-light.svg', 'favicon' => 'assets/premium/mark.svg',
    ],
    'ostroleka' => [
        'name' => 'Xostroleka.pl', 'short_name' => 'Xostroleka.pl',
        'url' => 'https://xostroleka.pl', 'production_host' => 'xostroleka.pl',
        'city' => 'Ostrołęka', 'city_genitive' => 'Ostrołęki', 'city_locative' => 'Ostrołęce', 'city_slug' => 'ostroleka',
        'region' => 'mazowieckie', 'latitude' => 53.08621, 'longitude' => 21.57566,
        'session_cookie' => 'xostroleka_session', 'logo' => 'assets/ostroleka/logo.svg',
        'light_logo' => 'assets/ostroleka/logo-light.svg', 'favicon' => 'assets/ostroleka/mark.svg',
    ],
    default => throw new LogicException('Nieznany profil instalacji portalu.'),
};

$profile['id'] = $id;
$profile['name'] = env('APP_NAME', $profile['name']);
$profile['url'] = rtrim((string) env('APP_URL', $profile['url']), '/');
$profile['description'] = 'Ogłoszenia, usługi i kategorie z '.$profile['city_genitive'].' i okolic.';
$profile['display_timezone'] = 'Europe/Warsaw';
$profile['locale'] = 'pl';
$profile['currency'] = 'PLN';

return $profile;

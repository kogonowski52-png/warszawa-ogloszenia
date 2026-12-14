<?php

namespace App\Modules\Core;

final class HomepageSections
{
    public const LISTINGS = [
        'latest' => ['Najnowsze ogłoszenia', null],
        'services' => ['Popularne usługi', 'uslugi'],
        'properties' => ['Nieruchomości', 'nieruchomosci'],
        'cars' => ['Motoryzacja', 'motoryzacja'],
        'work' => ['Praca', 'praca'],
        'construction' => ['Budownictwo', 'budownictwo-i-remonty'],
        'house' => ['Dom i ogród', 'dom-i-ogrod'],
    ];

    public const LABELS = [
        'hero' => 'Hero', 'search' => 'Wyszukiwarka', 'categories' => 'Popularne kategorie',
        'recommendations' => 'Promowane ogłoszenia', 'latest' => 'Najnowsze ogłoszenia',
        'companies' => 'Polecane firmy', 'services' => 'Popularne usługi', 'jobs' => 'Aktualne zlecenia',
        'properties' => 'Nieruchomości', 'cars' => 'Motoryzacja', 'work' => 'Praca',
        'construction' => 'Budownictwo', 'house' => 'Dom i ogród', 'local-companies' => 'Lokalne firmy',
        'districts' => 'Lokalne obszary', 'banner' => 'Baner portalu', 'advertisers' => 'Dla reklamodawców',
        'benefits' => 'Pasek korzyści', 'local-business' => 'Firmy i zlecenia we wspólnej sekcji', 'more' => 'Więcej z okolicy',
        'cms-news' => 'Najnowsze aktualności', 'cms-articles' => 'Polecane artykuły', 'cms-guides' => 'Poradniki',
        'cms-events' => 'Nadchodzące wydarzenia', 'cms-companies' => 'Prezentacje firm',
        'cms-sponsored' => 'Artykuły sponsorowane', 'cms-newsletter' => 'Newsletter redakcji',
    ];

    public static function defaults(array $appearance): array
    {
        $order = array_merge(['hero', 'search'], $appearance['sections']);
        $rows = [];
        foreach ($order as $position => $key) {
            $rows[$key] = ['order' => $position + 1, 'enabled' => true];
        }

        return $rows;
    }
}

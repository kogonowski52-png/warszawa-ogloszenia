<?php

return [
    'types' => [
        'sell' => 'Sprzedam', 'buy' => 'Kupię', 'swap' => 'Zamienię', 'give' => 'Oddam za darmo',
        'rent' => 'Wynajmę', 'rent_wanted' => 'Szukam do wynajęcia', 'service' => 'Oferuję usługę',
        'service_wanted' => 'Szukam usługi', 'job' => 'Oferuję pracę', 'job_wanted' => 'Szukam pracy',
        'event' => 'Wydarzenie', 'other' => 'Pozostałe',
    ],
    'price_modes' => [
        'fixed' => 'Cena stała', 'negotiable' => 'Do negocjacji', 'from' => 'Cena od', 'range' => 'Zakres cenowy',
        'hour' => 'Za godzinę', 'day' => 'Za dzień', 'month' => 'Za miesiąc', 'm2' => 'Za m²',
        'piece' => 'Za sztukę', 'service' => 'Za usługę', 'quote' => 'Wycena indywidualna', 'free' => 'Za darmo', 'swap' => 'Zamiana',
    ],
    'conditions' => ['new' => 'Nowy', 'used' => 'Używany', 'refurbished' => 'Odnowiony', 'damaged' => 'Uszkodzony'],
    'policy' => [
        'allowed' => ['sell', 'buy', 'swap', 'give', 'other'], 'moderated' => true, 'fee_grosze' => 0,
        'free_per_month' => 20, 'active_limit' => 10, 'duration' => 30, 'renewals' => 3,
        'min_photos' => 0, 'photos' => 12, 'max_bytes' => 20971520, 'condition' => true,
        'accounts' => ['company' => ['active_limit' => 20, 'free_per_month' => 40]],
    ],
    'media' => [
        'file_kib' => (int) env('LISTING_IMAGE_KIB', 2048), 'edge' => (int) env('LISTING_IMAGE_EDGE', 4500),
        'pixels' => 10000000, 'user_bytes' => (int) env('LISTING_MEDIA_QUOTA_BYTES', 157286400),
        'sizes' => [360, 760, 1440], 'quality' => 82,
    ],
    'reasons' => [
        'fraud' => 'Podejrzenie oszustwa', 'prohibited' => 'Niedozwolony produkt', 'illegal' => 'Nielegalna treść',
        'spam' => 'Spam', 'duplicate' => 'Duplikat', 'false' => 'Fałszywe informacje', 'copyright' => 'Naruszenie praw autorskich',
        'images' => 'Nieodpowiednie zdjęcia', 'outdated' => 'Nieaktualna oferta', 'other' => 'Inny powód',
    ],
];

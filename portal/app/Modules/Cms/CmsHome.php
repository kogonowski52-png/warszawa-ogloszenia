<?php

namespace App\Modules\Cms;

use Illuminate\Support\Collection;

final class CmsHome
{
    public const SECTIONS = [
        'cms-news' => ['Najnowsze aktualności', 'news'], 'cms-articles' => ['Polecane artykuły', 'article'],
        'cms-guides' => ['Poradniki', 'guide'], 'cms-events' => ['Nadchodzące wydarzenia', 'event'],
        'cms-companies' => ['Prezentacje firm', 'company'], 'cms-sponsored' => ['Materiały reklamowe', 'sponsored'],
        'cms-newsletter' => ['Newsletter', null],
    ];

    public static function content(string $key, array $options): Collection
    {
        $type = self::SECTIONS[$key][1];
        $query = $type === 'event' ? CmsRead::upcoming() : CmsRead::publications()->where('p.type', $type);
        $query->when($options['editorial_category'] ?? null, fn ($q, $slug) => $q->where('c.slug', $slug));
        $query->when(! empty($options['featured_only']), fn ($q) => $q->where('p.featured', true)
            ->where(fn ($set) => $set->whereNull('p.featured_until')->orWhere('p.featured_until', '>', now())));
        if (! empty($options['editorial_pick'])) {
            $query->orderByRaw('(e.public_id = ?) DESC', [$options['editorial_pick']]);
        }

        return $query->orderByDesc('p.first_published_at')->orderByDesc('p.entry_id')->limit((int) ($options['limit'] ?? 4))->get();
    }
}

<?php

namespace App\Modules\Cms;

use App\Modules\Companies\CompanyData;
use App\Modules\Listings\Listing;
use App\Modules\ServiceRequests\RequestData;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

final class CmsRead
{
    public static function publications(): Builder
    {
        return DB::table('cms_publications as p')->join('cms_entries as e', 'e.id', '=', 'p.entry_id')
            ->leftJoin('cms_categories as c', 'c.id', '=', 'p.category_id')
            ->leftJoin('portal_media as m', 'm.id', '=', 'p.cover_id')
            ->where(fn ($query) => $query->whereNull('p.category_id')->orWhere('c.visible', true))
            ->when(! config('portal.demo'), fn ($query) => $query->where('p.is_demo', false))
            ->where(function ($query): void {
                $query->where('p.type', '<>', 'sponsored')->orWhereExists(fn ($paid) => CmsSponsored::settled($paid)->whereColumn('b.entry_id', 'p.entry_id'));
                if (config('portal.demo')) {
                    $query->orWhere('p.is_demo', true);
                }
            })
            ->select(['p.*', 'e.public_id', 'c.label as category', 'c.slug as category_slug', 'c.catalog_category_id',
                'm.public_id as cover', 'm.alt_text as cover_alt', 'm.width as cover_width', 'm.height as cover_height']);
    }

    public static function find(string $section, string $slug): ?stdClass
    {
        return self::publications()->where(['p.section' => $section, 'p.slug' => $slug])->first();
    }

    public static function filter(array $filters, ?string $section = null): Builder
    {
        $query = self::publications()->when($section, fn ($q) => $q->where('p.section', $section));
        foreach (['typ' => 'p.type', 'kategoria' => 'c.slug', 'lokalizacja' => 'p.location_id', 'autor' => 'p.author_id'] as $name => $column) {
            $query->when($filters[$name] ?? null, fn ($q, $value) => $q->where($column, $value));
        }
        if (! empty($filters['tag'])) {
            $query->whereExists(function (Builder $tag) use ($filters): void {
                $tag->from('cms_publication_tags as pt')->join('cms_tags as t', 't.id', '=', 'pt.tag_id')
                    ->whereColumn('pt.entry_id', 'p.entry_id')->where('t.slug', $filters['tag']);
            });
        }
        if (! empty($filters['q'])) {
            $query->whereFullText(['p.title', 'p.summary', 'p.search_text'], $filters['q'], ['mode' => 'natural']);
        }
        if (! empty($filters['od'])) {
            $query->where('p.first_published_at', '>=', $filters['od'].' 00:00:00');
        }
        if (! empty($filters['do'])) {
            $query->where('p.first_published_at', '<', CarbonImmutable::parse($filters['do'], 'UTC')->addDay()->toDateString());
        }
        if (($filters['sort'] ?? 'latest') === 'oldest') {
            return $query->orderBy('p.first_published_at')->orderBy('p.entry_id');
        }
        if (($filters['sort'] ?? 'latest') === 'event') {
            $query->whereNotNull('p.event_starts')->orderBy('p.event_starts');
        }

        return $query->orderByDesc('p.first_published_at')->orderByDesc('p.entry_id');
    }

    public static function upcoming(): Builder
    {
        return self::publications()->where('p.section', 'wydarzenia')->whereIn('p.event_state', ['upcoming', 'rescheduled'])
            ->where(fn ($q) => $q->where('p.event_starts', '>=', now())->orWhere('p.event_ends', '>=', now()))
            ->orderBy('p.event_starts')->orderBy('p.entry_id');
    }

    public static function url(stdClass $article): string
    {
        return route('cms.show', ['section' => $article->section, 'slug' => $article->slug]);
    }

    public static function localUrl(?string $link): ?string
    {
        if ($link === null || ! str_starts_with($link, '/')) {
            return $link;
        }
        $prefix = rtrim((string) parse_url((string) config('app.url'), PHP_URL_PATH), '/');
        if ($prefix !== '' && ($link === $prefix || str_starts_with($link, $prefix.'/'))) {
            $link = substr($link, strlen($prefix));
        }

        return rtrim((string) config('app.url'), '/').'/'.ltrim($link, '/');
    }

    /** @return array{listings:Collection,companies:Collection,requests:Collection} */
    public static function marketplace(array $body, ?int $category, ?int $location): array
    {
        $scope = ['listing' => [], 'company' => [], 'request' => []];
        foreach ($body['blocks'] as $block) {
            if (isset($scope[$block['type']], $block['reference'])) {
                $scope[$block['type']][] = $block['reference'];
            }
        }
        $local = ! empty($body['local_related']) && ($category || $location);
        $listings = Listing::publicCatalog()->whereIn('public_id', $scope['listing'])->get()->keyBy('public_id');
        $companies = CompanyData::publicQuery()->whereIn('c.public_id', $scope['company'])->get()->keyBy('public_id');
        $requests = RequestData::publicQuery()->where('j.state', 'active')->whereIn('j.public_id', $scope['request'])->get(['j.*'])->keyBy('public_id');
        if ($local) {
            $listings = $listings->union(Listing::publicCatalog()->when($category, fn ($q) => $q->where('category_id', $category))
                ->when($location, fn ($q) => $q->where('location_id', $location))->latest('published_at')->limit(4)->get()->keyBy('public_id'));
            $companies = $companies->union(CompanyData::publicQuery()->when($category, fn ($q) => $q->where('c.category_id', $category))
                ->when($location, fn ($q) => $q->where('c.location_id', $location))->latest('c.published_at')->limit(4)->get()->keyBy('public_id'));
            $requests = $requests->union(RequestData::publicQuery()->where('j.state', 'active')->when($category, fn ($q) => $q->where('j.category_id', $category))
                ->when($location, fn ($q) => $q->where('j.location_id', $location))->latest('j.published_at')->limit(4)->get(['j.*'])->keyBy('public_id'));
        }

        return compact('listings', 'companies', 'requests');
    }

    public static function media(array $body): Collection
    {
        return DB::table('portal_media')->whereIn('public_id', CmsData::media($body))->whereNull('removed_at')->get()->keyBy('public_id');
    }

    public static function eventLabel(stdClass $article): string
    {
        if (! $article->event_starts) {
            return '';
        }
        if (in_array($article->event_state, ['upcoming', 'rescheduled'], true)
            && ($article->event_ends ?? $article->event_starts) < now()->toDateTimeString()) {
            return CmsData::EVENT_STATES['finished'];
        }

        return CmsData::EVENT_STATES[$article->event_state] ?? '';
    }
}

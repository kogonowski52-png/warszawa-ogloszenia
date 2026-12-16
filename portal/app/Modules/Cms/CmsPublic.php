<?php

namespace App\Modules\Cms;

use App\Modules\Administration\PortalMediaController;
use App\Modules\Companies\CompanyData;
use App\Modules\Listings\Listing;
use App\Modules\ServiceRequests\RequestData;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class CmsPublic
{
    public function index(Request $request, string $section = 'aktualnosci'): View
    {
        $filters = $this->filters($request);
        if ($section === 'aktualnosci' && $filters === [] && ! $request->has('page')) {
            $featured = CmsRead::publications()->where('p.section', 'aktualnosci')->orderByDesc('p.featured')
                ->latest('p.first_published_at')->latest('p.entry_id')->limit(4)->get();
            $latest = CmsRead::filter([], 'aktualnosci')->whereNotIn('p.entry_id', $featured->pluck('entry_id'))->limit(6)->get();
            $guides = CmsRead::filter([], 'poradniki')->limit(4)->get();
            $events = CmsRead::upcoming()->limit(4)->get();
            $sponsors = CmsRead::filter(['typ' => 'sponsored'])->limit(4)->get();
            $companies = CompanyData::publicQuery()->latest('c.published_at')->limit(4)->get();
            $listings = Listing::publicCatalog()->latest('published_at')->limit(4)->get();
            $jobs = RequestData::publicQuery()->where('j.state', 'active')->latest('j.published_at')->limit(4)->get(['j.*']);
            $categories = DB::table('cms_categories')->where('visible', true)->whereNull('parent_id')->orderBy('position')->limit(18)->get();

            return view('cms.news', compact('featured', 'latest', 'guides', 'events', 'sponsors', 'companies', 'listings', 'jobs', 'categories'));
        }

        return $this->results(Cms::SECTIONS[$section], $filters, $section);
    }

    public function search(Request $request): View
    {
        return $this->results('Szukaj w redakcji', $this->filters($request), null);
    }

    public function guides(Request $request): View
    {
        return $this->results('Poradniki i pomoc', $this->filters($request), 'poradniki');
    }

    private function results(string $title, array $filters, ?string $section, ?object $topic = null): View
    {
        $articles = CmsRead::filter($filters, $section)->simplePaginate(15)->withQueryString();
        $categories = DB::table('cms_categories')->where('visible', true)->orderBy('position')->limit(180)->get(['id', 'slug', 'label', 'parent_id']);
        $authors = DB::table('cms_authors')->where('visible', true)->orderBy('display_name')->limit(120)->pluck('display_name', 'id');
        $locations = DB::table('locations')->where('is_active', true)->orderBy('name')->limit(250)->pluck('name', 'id');

        return view('cms.index', compact('title', 'filters', 'section', 'articles', 'categories', 'authors', 'locations', 'topic'));
    }

    private function filters(Request $request): array
    {
        return array_filter($request->validate([
            'q' => 'nullable|string|min:2|max:110', 'typ' => ['nullable', Rule::in(array_keys(Cms::TYPES))],
            'kategoria' => 'nullable|string|max:90', 'tag' => 'nullable|string|max:90',
            'autor' => 'nullable|integer|min:1', 'lokalizacja' => 'nullable|integer|min:1',
            'od' => 'nullable|date_format:Y-m-d', 'do' => 'nullable|date_format:Y-m-d',
            'sort' => 'nullable|in:latest,oldest,event',
        ]), static fn ($value) => $value !== null && $value !== '');
    }

    public function topic(Request $request, string $slug): View
    {
        $topic = DB::table('cms_categories as category')->leftJoin('portal_media as media', 'media.id', '=', 'category.media_id')
            ->where(['category.slug' => $slug, 'category.visible' => true])->firstOrFail(['category.*', 'media.public_id as cover', 'media.alt_text as cover_alt']);

        return $this->results($topic->label, ['kategoria' => $slug] + $this->filters($request), null, $topic);
    }

    public function tag(Request $request, string $slug): View
    {
        $tag = DB::table('cms_tags')->where('slug', $slug)->firstOrFail();

        return $this->results($tag->label, ['tag' => $slug] + $this->filters($request), null);
    }

    public function authors(): View
    {
        $authors = DB::table('cms_authors as a')->leftJoin('portal_media as m', 'm.id', '=', 'a.avatar_id')
            ->where('a.visible', true)->orderBy('a.display_name')->simplePaginate(24, ['a.display_name', 'a.slug', 'a.specialty', 'm.public_id as avatar']);

        return view('cms.authors', compact('authors'));
    }

    public function author(string $slug): View
    {
        $author = DB::table('cms_authors as a')->leftJoin('portal_media as m', 'm.id', '=', 'a.avatar_id')
            ->where(['a.slug' => $slug, 'a.visible' => true])->firstOrFail(['a.*', 'm.public_id as avatar', 'm.alt_text as avatar_alt']);
        $articles = CmsRead::filter(['autor' => $author->id])->simplePaginate(15);

        return view('cms.author', compact('author', 'articles'));
    }

    public function calendar(Request $request): View
    {
        $month = $request->validate(['miesiac' => 'nullable|date_format:Y-m'])['miesiac'] ?? now('Europe/Warsaw')->format('Y-m');
        $start = CarbonImmutable::createFromFormat('!Y-m', $month, 'Europe/Warsaw');
        $end = $start->addMonth();
        $articles = CmsRead::publications()->where('p.section', 'wydarzenia')->where('p.event_starts', '<', $end->utc())
            ->where(fn ($q) => $q->where('p.event_starts', '>=', $start->utc())->orWhere('p.event_ends', '>=', $start->utc()))
            ->orderBy('p.event_starts')->simplePaginate(35)->withQueryString();

        return view('cms.calendar', compact('articles', 'start'));
    }

    public function show(Request $request, string $section, string $slug): View|RedirectResponse
    {
        $article = CmsRead::find($section, $slug);
        if (! $article) {
            $entry = DB::table('cms_redirects')->where(['section' => $section, 'slug' => $slug])->value('entry_id');
            $moved = $entry ? CmsRead::publications()->where('p.entry_id', $entry)->first() : null;
            abort_unless($moved !== null, 404);

            return redirect()->to(CmsRead::url($moved), 301);
        }
        $body = Cms::decode(DB::table('cms_versions')->where('id', $article->revision_id)->value('body'));
        $media = CmsRead::media($body);
        $related = CmsRead::publications()->where('p.entry_id', '<>', $article->entry_id)
            ->where(function ($query) use ($body, $article): void {
                $query->whereIn('e.public_id', $body['related'] ?? []);
                if ($article->category_id !== null) {
                    $query->orWhere('p.category_id', $article->category_id);
                }
            })->latest('p.first_published_at')->limit(6)->get();
        $market = CmsRead::marketplace($body, $article->catalog_category_id, $article->location_id);
        $author = $article->author_id ? DB::table('cms_authors as a')->leftJoin('portal_media as m', 'm.id', '=', 'a.avatar_id')
            ->where(['a.id' => $article->author_id, 'a.visible' => true])->first(['a.*', 'm.public_id as avatar']) : null;
        $tags = DB::table('cms_tags as t')->join('cms_publication_tags as p', 'p.tag_id', '=', 't.id')
            ->where('p.entry_id', $article->entry_id)->orderBy('t.label')->get(['t.slug', 't.label']);
        $sponsor = $article->type === 'sponsored' ? CmsSponsored::label($article->entry_id) : null;
        $commentsEnabled = ! empty(Cms::settings()['comments']) && ! in_array($article->type, ['sponsored', 'legal'], true);
        $comments = $commentsEnabled ? DB::table('cms_comments as c')->join('users as u', 'u.id', '=', 'c.user_id')
            ->where(['c.entry_id' => $article->entry_id, 'c.state' => 'approved'])->where('u.status', 'active')
            ->orderByDesc('c.id')->simplePaginate(16, ['c.*', 'u.name as author_name'], 'komentarze') : null;
        $ads = (bool) $article->ads_allowed && ! $commentsEnabled;
        $seo = CmsSeo::article($article, $body, $author, $media);
        $request->attributes->set('cms.ad_eligible', $ads);
        $request->attributes->set('cms.presentation', $article);
        $request->attributes->set('cms.video', collect($body['blocks'])->contains('type', 'video'));
        $preview = false;

        return view('cms.show', compact('article', 'body', 'preview', 'media', 'related', 'market', 'author', 'tags', 'sponsor', 'comments', 'ads', 'seo'));
    }

    public function media(string $asset, int $size, PortalMediaController $library): BinaryFileResponse
    {
        $image = DB::table('portal_media')->where('public_id', $asset)->whereNull('removed_at')->value('id');
        abort_unless($image && (
            DB::table('cms_version_media as v')->join('cms_publications as p', 'p.revision_id', '=', 'v.version_id')->where('v.media_id', $image)->exists()
            || DB::table('cms_categories')->where(['media_id' => $image, 'visible' => true])->exists()
            || DB::table('cms_authors')->where(['avatar_id' => $image, 'visible' => true])->exists()
        ), 404);

        return $library->editorialFile($asset, $size);
    }

    public function sitemap(int $page = 0): Response
    {
        abort_unless(config('portal.seo.index'), 404);
        $query = CmsRead::publications()->where('p.is_indexable', true);
        if ($page === 0 && ($count = (clone $query)->count()) > 1000) {
            $maps = array_map(fn (int $number) => route('cms.sitemap.page', $number), range(1, (int) ceil($count / 1000)));

            return response()->view('market.sitemap-index', ['maps' => $maps, 'includeListingBase' => false], headers: ['Content-Type' => 'application/xml']);
        }
        $urls = $query->orderBy('p.entry_id')->forPage(max(1, $page), 1000)->get(['p.section', 'p.slug', 'p.updated_content_at'])
            ->map(static fn ($row) => ['loc' => CmsRead::url($row), 'lastmod' => substr($row->updated_content_at, 0, 10)]);

        return response()->view('cms.sitemap', compact('urls'), headers: ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}

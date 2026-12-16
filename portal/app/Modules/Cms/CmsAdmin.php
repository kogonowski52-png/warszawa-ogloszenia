<?php

namespace App\Modules\Cms;

use App\Modules\Administration\PortalMediaController;
use App\Modules\Users\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use stdClass;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class CmsAdmin
{
    private const ALL_ENTRIES = ['cms.edit', 'cms.review', 'cms.publish', 'cms.legal', 'cms.seo'];

    private function entries(User $actor): Builder
    {
        return DB::table('cms_entries')->when(! $actor->canAny(self::ALL_ENTRIES),
            fn ($query) => $query->where(fn ($scope) => $scope->where('owner_id', $actor->id)->orWhere('editor_id', $actor->id)));
    }

    public function dashboard(Request $request): View
    {
        $actor = Cms::operator($request);
        $entries = $this->entries($actor);
        $all = $actor->canAny(self::ALL_ENTRIES);
        $scope = $all ? 'all' : 'user.'.$actor->id;
        [$counts, $statistics] = Cache::remember('cms.dashboard.counts.'.$scope, 15, function () use ($entries, $all): array {
            $counts = (clone $entries)->selectRaw('state, COUNT(*) AS quantity')->groupBy('state')->pluck('quantity', 'state');
            $publications = DB::table('cms_publications')->when(! $all, fn ($query) => $query->whereIn('entry_id', (clone $entries)->select('id')));

            return [$counts, [
                'Wydarzenia' => (clone $entries)->where('type', 'event')->count(),
                'Opublikowane treści' => (clone $publications)->count(),
                'Publikacje sponsorowane' => $publications->where('type', 'sponsored')->count(),
            ]];
        });
        $recentStates = array_map(fn (string $state) => (clone $entries)->where('state', $state)
            ->select(['id', 'public_id', 'draft_title', 'type', 'state', 'updated_at', 'scheduled_at'])
            ->latest('updated_at')->orderByDesc('id')->limit(8), array_keys(Cms::STATES));
        $latest = array_shift($recentStates);
        foreach ($recentStates as $state) {
            $latest->unionAll($state);
        }
        $recent = DB::query()->fromSub($latest, 'recent_entries')->latest('updated_at')->orderByDesc('id')->limit(8)->get();
        if ($actor->can('cms.sources')) {
            $statistics['Tematy do opracowania'] = DB::table('cms_topics')->whereNull('entry_id')->count();
            $statistics['Błędy odczytu źródeł'] = DB::table('cms_sources')->whereNotNull('last_error')->count();
        }
        if ($actor->can('cms.newsletters')) {
            $statistics['Zaplanowane i aktywne newslettery'] = DB::table('cms_newsletters')->whereIn('state', ['scheduled', 'sending'])->count();
        }
        $activity = DB::table('cms_events as a')->joinSub((clone $entries)->select('id', 'public_id', 'draft_title'), 'visible',
            'visible.id', '=', 'a.entry_id')->latest('a.id')->limit(10)->get(['a.action', 'a.created_at', 'visible.public_id', 'visible.draft_title']);

        return view('cms.admin.dashboard', compact('counts', 'recent', 'statistics', 'activity'));
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'state' => ['nullable', Rule::in(array_keys(Cms::STATES))], 'type' => ['nullable', Rule::in(array_keys(Cms::TYPES))],
            'q' => 'nullable|string|max:100',
        ]);
        $entries = $this->entries(Cms::operator($request))
            ->when($filters['state'] ?? null, fn ($q, $state) => $q->where('state', $state))
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where('draft_title', 'like', addcslashes($term, '\\%_').'%'))
            ->latest('updated_at')->latest('id')->simplePaginate(25)->withQueryString();

        return view('cms.admin.entries', compact('entries', 'filters'));
    }

    public function create(Request $request): View
    {
        $type = $request->validate(['type' => ['nullable', Rule::in(array_diff(array_keys(Cms::TYPES), ['sponsored']))]])['type'] ?? 'article';

        return $this->editor(Cms::operator($request), $type, null, []);
    }

    public function store(Request $request, CmsWorkflow $workflow): RedirectResponse
    {
        $type = $request->validate(['type' => ['required', Rule::in(array_diff(array_keys(Cms::TYPES), ['sponsored']))]])['type'];
        $entry = $workflow->create(Cms::operator($request), $type, $this->input($request));

        return to_route('admin.cms.edit', $entry->public_id)->with('notice', 'Utworzono szkic.');
    }

    public function edit(Request $request, string $entry): View
    {
        $actor = Cms::operator($request);
        $item = Cms::entry($entry);
        Cms::readAccess($actor, $item);

        return $this->editor($actor, $item->type, $item, Cms::decode(Cms::revision($item)->body));
    }

    private function editor(User $actor, string $type, ?stdClass $entry, array $body): View
    {
        $authors = DB::table('cms_authors')->orderBy('display_name')->limit(250)->pluck('display_name', 'id');
        $categories = DB::table('cms_categories')->orderBy('position')->orderBy('label')->limit(250)->pluck('label', 'id');
        $tags = DB::table('cms_tags')->orderBy('label')->limit(250)->pluck('label', 'id');
        $locations = DB::table('locations')->where('is_active', true)->orderBy('name')->limit(350)->pluck('name', 'id');
        $media = DB::table('portal_media')->whereNull('removed_at')->latest('id')->limit(120)->pluck('label', 'public_id');
        $history = $entry ? DB::table('cms_versions as v')->leftJoin('users as u', 'u.id', '=', 'v.actor_id')->where('v.entry_id', $entry->id)
            ->orderByDesc('v.number')->limit(20)->get(['v.number', 'v.reason', 'v.created_at', 'u.name as author_name']) : collect();
        $activity = $entry ? DB::table('cms_events')->where('entry_id', $entry->id)->latest('id')->limit(20)->get() : collect();
        $editable = $entry === null || $actor->can('cms.edit') || ($actor->can('cms.author') && $actor->id === (int) $entry->owner_id);
        $seo = $actor->can('cms.seo');

        return view('cms.admin.editor', compact('type', 'entry', 'body', 'authors', 'categories', 'tags', 'locations', 'media', 'history', 'activity', 'editable', 'seo'));
    }

    public function update(Request $request, string $entry, CmsWorkflow $workflow): RedirectResponse|JsonResponse
    {
        $fields = $request->validate(['version' => 'required|integer|min:1', 'reason' => 'nullable|string|max:250']);
        $item = $workflow->save(Cms::operator($request), $entry, (int) $fields['version'], $this->input($request), $fields['reason'] ?? '');
        if ($request->expectsJson()) {
            return response()->json(['version' => $item->version, 'state' => $item->state, 'label' => Cms::STATES[$item->state]]);
        }

        return to_route('admin.cms.edit', $entry)->with('notice', 'Zapisano szkic.');
    }

    private function input(Request $request): array
    {
        $data = $request->only(['title', 'subtitle', 'lead', 'slug', 'category_id', 'author_id', 'location_id', 'cover', 'share_image', 'tags',
            'featured', 'local_related', 'ads', 'sensitive', 'robots', 'meta_title', 'meta_description', 'keywords', 'canonical', 'og_title', 'og_description', 'event', 'legal']);
        $encoded = $request->validate(['blocks_json' => 'nullable|string|max:120000', 'sources_text' => 'nullable|string|max:5000', 'related_text' => 'nullable|string|max:400']);
        if ($request->exists('blocks_json')) {
            try {
                $data['blocks'] = Cms::decode($encoded['blocks_json'] ?? '[]');
            } catch (\JsonException|\TypeError) {
                throw ValidationException::withMessages(['blocks_json' => 'Nie można odczytać bloków edytora.']);
            }
        }
        if ($request->exists('sources_text')) {
            $data['sources'] = [];
            foreach (preg_split('/\R/u', $encoded['sources_text'] ?? '') ?: [] as $line) {
                if (trim($line) !== '') {
                    [$name, $url] = array_pad(explode('|', $line, 2), 2, '');
                    $data['sources'][] = ['name' => trim($name), 'url' => trim($url)];
                }
            }
        }
        if ($request->exists('related_text')) {
            $data['related'] = preg_split('/[\s,]+/u', trim($encoded['related_text'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        }
        if ($request->exists('blocks_json') && ! $request->exists('tags')) {
            $data['tags'] = [];
        }

        return $data;
    }

    public function change(Request $request, string $entry, string $action, CmsWorkflow $workflow): RedirectResponse
    {
        $fields = $request->validate(['version' => 'required|integer|min:1', 'reason' => 'nullable|string|max:250',
            'at' => 'nullable|date_format:Y-m-d\TH:i', 'offset' => 'nullable|in:+01:00,+02:00']);
        $workflow->change(Cms::operator($request), $entry, (int) $fields['version'], $action,
            trim($fields['reason'] ?? ''), Cms::at($fields['at'] ?? null, $fields['offset'] ?? null));

        return to_route('admin.cms.edit', $entry)->with('notice', 'Zapisano decyzję redakcyjną.');
    }

    public function restore(Request $request, string $entry, int $source, CmsWorkflow $workflow): RedirectResponse
    {
        $fields = $request->validate(['version' => 'required|integer|min:1', 'reason' => 'required|string|max:160']);
        $workflow->restore(Cms::operator($request), $entry, (int) $fields['version'], $source, $fields['reason']);

        return to_route('admin.cms.edit', $entry)->with('notice', 'Przywrócono treść do nowej wersji szkicu.');
    }

    public function compare(Request $request, string $entry, int $version): View
    {
        $item = Cms::entry($entry);
        Cms::readAccess(Cms::operator($request), $item);
        $previous = Cms::decode(Cms::revision($item, $version)->body);
        $current = Cms::decode(Cms::revision($item)->body);
        $differences = [];
        foreach (array_unique(array_merge(array_keys($previous), array_keys($current))) as $key) {
            if (($previous[$key] ?? null) !== ($current[$key] ?? null)) {
                $differences[$key] = [$previous[$key] ?? null, $current[$key] ?? null];
            }
        }

        return view('cms.admin.compare', compact('item', 'version', 'differences'));
    }

    public function preview(Request $request, string $entry, int $version): View
    {
        $item = Cms::entry($entry);
        Cms::readAccess(Cms::operator($request), $item);
        $body = Cms::decode(Cms::revision($item, $version)->body);
        $article = (object) (Arr::only((array) $item, ['public_id', 'type']) + [
            'version' => $version, 'section' => Cms::TYPES[$item->type][1], 'slug' => $body['slug'], 'title' => $body['title'],
            'is_indexable' => false, 'category_slug' => null, 'catalog_category_id' => null, 'location_id' => $body['location_id'] ?? null,
            'event_starts' => $body['event']['starts_utc'] ?? null, 'event_ends' => $body['event']['ends_utc'] ?? null, 'event_state' => $body['event']['state'] ?? null,
        ]);

        return view('cms.show', ['article' => $article, 'body' => $body, 'preview' => true, 'media' => CmsRead::media($body),
            'related' => collect(), 'market' => CmsRead::marketplace($body, null, $article->location_id),
            'author' => null, 'tags' => collect(), 'sponsor' => null, 'comments' => null, 'ads' => false,
            'seo' => ['title' => 'Podgląd · '.$body['title'], 'description' => $body['lead'] ?? '', 'image' => null, 'canonical' => null]]);
    }

    public function media(Request $request, string $entry, int $version, string $asset, int $size, PortalMediaController $library): BinaryFileResponse
    {
        $item = Cms::entry($entry);
        Cms::readAccess(Cms::operator($request), $item);
        $revision = Cms::revision($item, $version);
        abort_unless(DB::table('cms_version_media as v')->join('portal_media as m', 'm.id', '=', 'v.media_id')
            ->where('v.version_id', $revision->id)->where('m.public_id', $asset)->exists(), 404);

        return $library->privateFile($asset, $size);
    }

    public function plan(Request $request, string $entry): RedirectResponse
    {
        $data = $request->validate(['editor' => 'nullable|ulid', 'correction' => 'nullable|date_format:Y-m-d\TH:i',
            'offset' => 'nullable|in:+01:00,+02:00', 'priority' => 'required|integer|between:1,3']);
        $actor = Cms::operator($request);
        $editor = isset($data['editor']) ? User::query()->where('public_id', $data['editor'])->where('status', 'active')->firstOrFail() : null;
        abort_if($editor && ! $editor->can('cms.edit'), 422);
        DB::transaction(function () use ($data, $entry, $editor, $actor): void {
            $item = Cms::entry($entry, true);
            Cms::readAccess($actor, $item);
            DB::table('cms_entries')->where('id', $item->id)->update([
                'editor_id' => $editor?->id, 'correction_at' => Cms::at($data['correction'] ?? null, $data['offset'] ?? null, 'correction'),
                'priority' => (int) $data['priority'], 'updated_at' => now(),
            ]);
            $item->editor_id = $editor?->id;
            $event = Cms::audit('workflow.assignment', $item, $actor);
            Cms::notify($item, $event, 'Zmieniono zadanie i terminy redakcyjne.', $actor->id);
        }, 3);

        return to_route('admin.cms.edit', $entry)->with('notice', 'Zapisano zadanie redakcyjne.');
    }

    public function calendar(Request $request): View
    {
        $values = $request->validate(['view' => 'nullable|in:day,week,month,list', 'date' => 'nullable|date_format:Y-m-d']);
        $mode = $values['view'] ?? 'month';
        $date = CarbonImmutable::parse($values['date'] ?? 'today', 'Europe/Warsaw');
        [$start, $end] = match ($mode) {
            'day' => [$date->startOfDay(), $date->addDay()->startOfDay()],
            'week' => [$date->startOfWeek(), $date->startOfWeek()->addWeek()],
            'list' => [$date->startOfDay(), $date->addDays(90)->startOfDay()],
            default => [$date->startOfMonth(), $date->startOfMonth()->addMonth()],
        };
        $entries = $this->entries(Cms::operator($request))
            ->where(fn ($query) => $query->whereBetween('scheduled_at', [$start->utc(), $end->utc()->subMicrosecond()])
                ->orWhereBetween('correction_at', [$start->utc(), $end->utc()->subMicrosecond()]))
            ->orderByRaw('COALESCE(scheduled_at,correction_at)')->orderBy('id')->simplePaginate(30)->withQueryString();
        $topics = $request->user()->can('cms.sources') ? DB::table('cms_topics')->whereNull('entry_id')
            ->whereBetween('correction_at', [$start->utc(), $end->utc()->subMicrosecond()])->orderBy('correction_at')->limit(30)->get() : collect();

        return view('cms.admin.calendar', compact('date', 'start', 'end', 'mode', 'entries', 'topics'));
    }
}

<?php

namespace App\Modules\Cms;

use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class CmsSources
{
    public function index(): View
    {
        $sources = DB::table('cms_sources')->orderByDesc('id')->simplePaginate(15, ['*'], 'zrodla');
        $topics = DB::table('cms_topics as t')->leftJoin('cms_entries as e', 'e.id', '=', 't.entry_id')->latest('t.id')
            ->simplePaginate(22, ['t.*', 'e.public_id as material_id'], 'tematy');
        $logs = DB::table('cms_events')->whereIn('action', ['feed.error', 'feed.read'])->latest('id')->limit(12)->get();

        return view('cms.admin.sources', compact('sources', 'topics', 'logs'));
    }

    public function save(Request $request): RedirectResponse
    {
        $fields = $request->validate(['id' => 'nullable|integer|exists:cms_sources,id', 'name' => 'required|string|max:120',
            'url' => 'required|string|max:500', 'kind' => 'required|in:feed,manual', 'licence' => 'required|string|max:250', 'usage_rules' => 'required|string|max:700',
            'excerpt_allowed' => 'required|boolean', 'active' => 'required|boolean', 'frequency' => 'required|integer|between:15,1440']);
        try {
            if ($fields['kind'] === 'feed') {
                CmsHttpsFeed::endpoint($fields['url']);
            } elseif (Cms::url($fields['url']) === null) {
                throw new RuntimeException('source_address_denied');
            }
        } catch (RuntimeException) {
            throw ValidationException::withMessages(['url' => 'Źródło musi mieć dozwolony publiczny adres HTTPS.']);
        }
        $query = DB::table('cms_sources');
        $id = $fields['id'] ?? null;
        unset($fields['id']);
        if ($id) {
            $query->where('id', $id)->update($fields + ['next_at' => null]);
        } else {
            $id = $query->insertGetId($fields);
        }
        Cms::audit('feed.configured', actor: Cms::operator($request), detail: (string) $id);

        return to_route('admin.cms.sources')->with('notice', 'Zapisano reguły źródła.');
    }

    public function pull(Request $request, int $source, CmsFeeds $feeds): RedirectResponse
    {
        abort_if(empty(Cms::settings()['import']), 422, 'Włącz import w ustawieniach redakcji.');
        $row = DB::table('cms_sources')->where(['id' => $source, 'active' => true, 'kind' => 'feed'])->firstOrFail();
        $count = $feeds->pull($row, 3500);

        return to_route('admin.cms.sources')->with('notice', 'Nowe tematy · '.$count);
    }

    public function plan(Request $request): RedirectResponse
    {
        $fields = $request->validate(['topic' => 'nullable|integer|exists:cms_topics,id', 'title' => 'required_without:topic|string|max:160',
            'editor' => 'nullable|ulid', 'correction' => 'nullable|date_format:Y-m-d\TH:i', 'offset' => 'nullable|in:+01:00,+02:00',
            'priority' => 'required|integer|between:1,3']);
        $user = isset($fields['editor']) ? User::query()->where('public_id', $fields['editor'])->where('status', 'active')->firstOrFail() : null;
        abort_if($user && ! $user->can('cms.author'), 422);
        $values = ['assigned_to' => $user?->id, 'correction_at' => Cms::at($fields['correction'] ?? null, $fields['offset'] ?? null, 'correction'), 'priority' => $fields['priority']];
        if (isset($fields['topic'])) {
            DB::table('cms_topics')->where('id', $fields['topic'])->whereNull('entry_id')->update($values);
        } else {
            DB::table('cms_topics')->insert($values + ['title' => $fields['title'], 'created_at' => now()]);
        }

        return to_route('admin.cms.sources')->with('notice', 'Zapisano plan tematu.');
    }

    public function draft(Request $request, int $topic, CmsWorkflow $workflow): RedirectResponse
    {
        $actor = Cms::operator($request);
        $identifier = DB::transaction(function () use ($topic, $workflow, $actor): string {
            $query = DB::table('cms_topics')->where('id', $topic)->whereNull('entry_id');
            $item = (clone $query)->lockForUpdate()->firstOrFail();
            $initial = ['title' => $item->title, 'lead' => '', 'blocks' => [], 'sources' => $item->source_url ? [['name' => 'Materiał źródłowy', 'url' => $item->source_url]] : []];
            $row = $workflow->create($actor, 'article', $initial, ['origin' => $item->source_id ? 'rss' : 'manual', 'topic_id' => $topic]);
            $query->update(['entry_id' => $row->id]);
            if ($item->assigned_to || $item->correction_at) {
                DB::table('cms_entries')->where('id', $row->id)->update(['editor_id' => $item->assigned_to, 'correction_at' => $item->correction_at, 'priority' => $item->priority]);
            }

            return $row->public_id;
        }, 3);

        return to_route('admin.cms.edit', $identifier)->with('notice', 'Utworzono szkic z odnośnikiem do źródła.');
    }
}

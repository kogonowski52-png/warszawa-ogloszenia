<?php

namespace App\Modules\Cms;

use App\Modules\Security\AbuseSignals;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CmsComments
{
    public function post(Request $request, string $entry): RedirectResponse
    {
        $actor = Cms::operator($request);
        $data = $request->validate(['message' => 'required|string|min:8|max:1600', 'parent' => 'nullable|ulid', 'terms' => 'accepted', 'website' => 'nullable|string|max:140']);
        abort_unless(! empty(Cms::settings()['comments']), 404);
        $article = CmsRead::publications()->where('e.public_id', $entry)->whereNotIn('p.type', ['sponsored', 'legal'])->firstOrFail();
        abort_if(DB::table('cms_comment_blocks')->where('user_id', $actor->id)->where('ends_at', '>', now())->exists(), 403);
        if (! empty($data['website'])) {
            app(AbuseSignals::class)->observe('cms-comment-honeypot', (string) $request->ip());

            return redirect()->to(CmsRead::url($article));
        }
        DB::transaction(function () use ($actor, $data, $article): void {
            DB::table('users')->where('id', $actor->id)->lockForUpdate()->firstOrFail();
            if (DB::table('cms_comments')->where('user_id', $actor->id)->where('created_at', '>', now()->subHour())->count() >= 5) {
                throw ValidationException::withMessages(['message' => 'Limit komentarzy na tę godzinę został wykorzystany.']);
            }
            $parent = isset($data['parent']) ? DB::table('cms_comments')->where(['public_id' => $data['parent'], 'entry_id' => $article->entry_id, 'state' => 'approved'])
                ->whereNull('parent_id')->firstOrFail() : null;
            DB::table('cms_comments')->insert(['public_id' => (string) Str::ulid(), 'entry_id' => $article->entry_id, 'parent_id' => $parent?->id,
                'user_id' => $actor->id, 'body' => $data['message'], 'created_at' => now()]);
        }, 3);

        return redirect()->to(CmsRead::url($article).'#komentarze')->with('notice', 'Komentarz oczekuje na moderację.');
    }

    public function report(Request $request, string $comment, string $kind): RedirectResponse
    {
        $actor = Cms::operator($request);
        $reason = $request->validate(['reason' => 'required|string|min:5|max:280'])['reason'];
        $row = DB::table('cms_comments')->where('public_id', $comment)->firstOrFail();
        $article = CmsRead::publications()->where('p.entry_id', $row->entry_id)->firstOrFail();
        abort_unless($kind === 'report' ? $row->state === 'approved' : ($row->state === 'rejected' && (int) $row->user_id === $actor->id), 404);
        DB::table('cms_comment_reports')->insertOrIgnore(['comment_id' => $row->id, 'user_id' => $actor->id, 'kind' => $kind, 'reason' => $reason, 'created_at' => now()]);

        return redirect()->to(CmsRead::url($article).'#komentarze')->with('notice', 'Zapisano sprawę do weryfikacji.');
    }

    public function index(Request $request): View
    {
        $state = $request->validate(['state' => 'nullable|in:pending,approved,rejected'])['state'] ?? 'pending';
        $comments = DB::table('cms_comments as c')->join('cms_entries as e', 'e.id', '=', 'c.entry_id')
            ->join('users as u', 'u.id', '=', 'c.user_id')->where('c.state', $state)->latest('c.id')
            ->simplePaginate(20, ['c.*', 'e.draft_title', 'u.name as author_name', 'u.public_id as user_key'], 'komentarze')->withQueryString();
        $reports = DB::table('cms_comment_reports as r')->join('cms_comments as c', 'c.id', '=', 'r.comment_id')->whereNull('r.closed_at')
            ->latest('r.created_at')->simplePaginate(20, ['r.*', 'c.public_id', 'c.body', 'c.state'], 'zgloszenia')->withQueryString();

        return view('cms.admin.comments', compact('comments', 'reports', 'state'));
    }

    public function decide(Request $request, string $comment): RedirectResponse
    {
        $actor = Cms::operator($request);
        $input = $request->validate(['state' => 'required|in:approved,rejected', 'reason' => 'required|string|max:250', 'block' => 'nullable|boolean']);
        DB::transaction(function () use ($comment, $actor, $input): void {
            $query = DB::table('cms_comments')->where('public_id', $comment);
            $row = (clone $query)->lockForUpdate()->firstOrFail();
            $query->update(['state' => $input['state'], 'decided_at' => now()]);
            DB::table('cms_comment_reports')->where('comment_id', $row->id)->whereNull('closed_at')->update(['closed_at' => now()]);
            if (! empty($input['block'])) {
                DB::table('cms_comment_blocks')->updateOrInsert(['user_id' => $row->user_id], ['reason' => $input['reason'], 'ends_at' => now()->addWeek()]);
            }
            Cms::audit('comments.'.$input['state'], actor: $actor, detail: $comment.' · '.$input['reason']);
        }, 3);

        return to_route('admin.cms.comments')->with('notice', 'Zapisano decyzję moderatorską.');
    }

    public function own(Request $request): View
    {
        $actor = Cms::operator($request);
        $comments = DB::table('cms_comments as c')->join('cms_entries as e', 'e.id', '=', 'c.entry_id')->where('c.user_id', $actor->id)
            ->latest('c.id')->simplePaginate(20, ['c.public_id', 'c.body', 'c.state', 'e.draft_title']);

        return view('cms.comment-history', compact('comments'));
    }

    public function prune(): void
    {
        DB::table('cms_comments')->where('state', 'rejected')->where('decided_at', '<', now()->subDays(90))
            ->whereNotExists(fn ($q) => $q->from('cms_comment_reports')->whereColumn('comment_id', 'cms_comments.id')->whereNull('closed_at'))
            ->orderBy('id')->limit(25)->delete();
        DB::table('cms_comment_blocks')->where('ends_at', '<', now())->limit(25)->delete();
    }
}

<?php

namespace App\Modules\Messaging;

use App\Modules\Identity\AccountAudit;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class MessageTools
{
    public const REASONS = ['fraud' => 'Podejrzenie oszustwa', 'spam' => 'Spam', 'harassment' => 'Nękanie', 'content' => 'Niedozwolona treść'];

    public function __construct(private Conversations $conversations, private MessageFiles $files) {}

    public function reportForm(Request $request, string $threadId): View
    {
        $actor = $request->user();
        $thread = $this->conversations->find($threadId, $actor);
        $input = $request->validate(['position' => ['nullable', 'integer', 'min:1', 'max:4294967295']]);
        $position = isset($input['position']) ? (int) $input['position'] : null;
        if ($position !== null) {
            abort_unless(DB::table('messages')->where(['thread_id' => $thread->id, 'position' => $position, 'sender_id' => Conversations::peer($thread, $actor->id)])->exists(), 404);
        }

        return view('messages.report', ['thread' => $thread, 'position' => $position, 'reasons' => self::REASONS]);
    }

    public function report(Request $request, string $threadId): RedirectResponse
    {
        $actor = $request->user();
        $thread = $this->conversations->find($threadId, $actor);
        $data = $request->validate(['surface' => ['required', 'in:message,thread,user'], 'reason' => ['required', 'in:'.implode(',', array_keys(self::REASONS))],
            'position' => ['required_if:surface,message', 'nullable', 'integer', 'min:1', 'max:4294967295'], 'note' => ['nullable', 'string', 'max:600']]);
        $peer = Conversations::peer($thread, $actor->id);
        $position = $data['surface'] === 'message' ? (int) $data['position'] : 0;
        DB::transaction(function () use ($thread, $actor, $peer, $data, $position): void {
            $current = $this->conversations->lockThread($thread->id);
            if ($position > 0) {
                abort_unless(DB::table('messages')->where(['thread_id' => $thread->id, 'position' => $position, 'sender_id' => $peer])->exists(), 404);
            }
            DB::table('message_reports')->insertOrIgnore(['public_id' => (string) Str::ulid(), 'thread_id' => $thread->id, 'reporter_id' => $actor->id,
                'peer_id' => $peer, 'surface' => $data['surface'], 'position' => $position, 'evidence_through' => $current->last_position, 'reason' => $data['reason'],
                'note' => $data['note'] ?? null, 'created_at' => now()]);
        });

        return to_route('messages.show', $threadId)->with('notice', 'Zgłoszenie jest w kolejce moderacji.');
    }

    public function blocked(Request $request): View
    {
        $people = DB::table('message_blocks as b')->join('users as u', 'u.id', '=', 'b.peer_id')->where('b.user_id', $request->user()->id)
            ->select('u.name', 'u.public_id')->orderByDesc('b.created_at')->simplePaginate(25);

        return view('messages.blocked', compact('people'));
    }

    public function unblock(Request $request, string $peer): RedirectResponse
    {
        $this->conversations->unblock($request->user(), $peer);

        return to_route('messages.blocked')->with('notice', 'Rozmówca został odblokowany.');
    }

    public function templates(Request $request): View
    {
        $actor = $request->user();
        abort_unless($actor->account_type === 'company', 403);
        $templates = DB::table('message_templates')->where('user_id', $actor->id)->orderBy('name')->limit(25)->get();
        $data = DB::table('message_threads')->where('owner_id', $actor->id)->where('last_position', '>', 0)->where('created_at', '>=', now()->subDays(30));
        $offers = (clone $data)->join('listings', 'listings.id', '=', 'message_threads.listing_id')->groupBy('listings.id', 'listings.title')
            ->selectRaw('listings.title, COUNT(*) AS quantity')->orderByDesc('quantity')->limit(12)->get();
        $stats = $data->selectRaw('COUNT(*) AS inquiries,COUNT(first_reply_seconds) AS replies,AVG(first_reply_seconds) AS seconds')->first();

        return view('messages.templates', compact('templates', 'offers', 'stats'));
    }

    public function saveTemplate(Request $request): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->account_type === 'company', 403);
        $data = $request->validate(['id' => ['nullable', 'integer', 'min:1'], 'name' => ['required', 'string', 'max:60'], 'body' => ['required', 'string', 'max:1000']]);
        DB::transaction(static function () use ($actor, $data): void {
            DB::table('users')->where('id', $actor->id)->lockForUpdate()->first();
            $query = DB::table('message_templates')->where('user_id', $actor->id);
            $name = $data['name'];
            abort_if((clone $query)->where('name', $name)->when(isset($data['id']), fn ($row) => $row->where('id', '<>', $data['id']))->exists(), 409, 'Ta nazwa jest już używana.');
            if (isset($data['id'])) {
                $query->where('id', $data['id']);
                abort_unless((clone $query)->exists(), 404);
                $query->update(['name' => $name, 'body' => $data['body']]);
            } else {
                abort_if($query->count() >= 25, 409, 'Osiągnięto limit szablonów.');
                DB::table('message_templates')->insert(['user_id' => $actor->id, 'name' => $name, 'body' => $data['body']]);
            }
        });

        return to_route('messages.templates')->with('notice', 'Szablon został zapisany.');
    }

    public function deleteTemplate(Request $request, int $template): RedirectResponse
    {
        abort_unless($request->user()->account_type === 'company', 403);
        abort_unless(DB::table('message_templates')->where(['id' => $template, 'user_id' => $request->user()->id])->delete() > 0, 404);

        return to_route('messages.templates')->with('notice', 'Szablon został usunięty.');
    }

    public function moderation(Request $request): View
    {
        $input = $request->validate(['stan' => ['nullable', 'in:open,confirmed,dismissed']]);
        $state = $input['stan'] ?? 'open';
        $reports = DB::table('message_reports as r')->join('users as u', 'u.id', '=', 'r.peer_id')->where('r.state', $state)
            ->select('r.public_id', 'r.reason', 'r.surface', 'r.created_at', 'r.state', 'u.name')->orderByDesc('r.id')->simplePaginate(25)->withQueryString();
        AccountAudit::record('admin.messages.list', null, $request->user(), ['state' => $state]);

        return view('admin.communications.moderation', ['reports' => $reports, 'state' => $state, 'reasons' => self::REASONS]);
    }

    public function evidence(Request $request, string $reportId): View
    {
        $report = $this->findReport($reportId);
        AccountAudit::record('admin.messages.evidence', null, $request->user(), ['report' => $reportId]);
        $evidence = $this->evidenceQuery($report)->get(['id', 'body', 'position', 'created_at']);
        $photos = DB::table('message_attachments')->whereIn('message_id', $evidence->pluck('id'))->orderBy('public_id')
            ->get(['message_id', 'public_id'])->groupBy('message_id');
        $reasons = self::REASONS;

        return view('admin.communications.evidence', compact('report', 'evidence', 'photos', 'reasons'));
    }

    public function evidenceFile(Request $request, string $reportId, string $fileId): BinaryFileResponse
    {
        $report = $this->findReport($reportId);
        $messageIds = $this->evidenceQuery($report)->pluck('id');
        $key = DB::table('message_attachments')->whereIn('message_id', $messageIds)->where('public_id', $fileId)->value('file_key');
        abort_unless(is_string($key), 404);
        AccountAudit::record('admin.messages.evidence_file', null, $request->user(), ['report' => $reportId, 'file' => $fileId]);

        return $this->files->respond($key, 'podglad');
    }

    private function findReport(string $publicId): stdClass
    {
        $report = DB::table('message_reports')->where('public_id', $publicId)->first();
        abort_unless($report !== null, 404);

        return $report;
    }

    private function evidenceQuery(stdClass $report): Builder
    {
        return DB::table('messages')->where(['thread_id' => $report->thread_id, 'sender_id' => $report->peer_id])
            ->when($report->surface === 'message',
                fn ($query) => $query->where('position', $report->position),
                fn ($query) => $query->where('position', '<=', $report->evidence_through))
            ->orderByDesc('position')->limit($report->surface === 'message' ? 1 : 3);
    }

    public function resolve(Request $request, string $reportId): RedirectResponse
    {
        $data = $request->validate(['state' => ['required', 'in:confirmed,dismissed'], 'resolution' => ['required', 'string', 'min:4', 'max:600']]);
        DB::transaction(static function () use ($request, $data, $reportId): void {
            $affected = DB::table('message_reports')->where(['public_id' => $reportId, 'state' => 'open'])->update($data + ['moderator_id' => $request->user()->id, 'resolved_at' => now()]);
            abort_unless($affected > 0, 409);
            AccountAudit::record('admin.messages.resolved', null, $request->user(), ['report' => $reportId, 'state' => $data['state']]);
        });

        return to_route('admin.communications.reports')->with('notice', 'Decyzja została zapisana.');
    }
}

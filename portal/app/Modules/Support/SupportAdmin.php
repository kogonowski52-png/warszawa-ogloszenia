<?php

namespace App\Modules\Support;

use App\Modules\Administration\AdminAudit;
use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class SupportAdmin
{
    public function __construct(private Tickets $tickets) {}

    public function index(Request $request): View
    {
        $filter = $request->validate(['state' => ['nullable', Rule::in(array_keys(Tickets::STATES))],
            'category' => ['nullable', Rule::in(array_keys(Tickets::CATEGORIES))], 'mine' => 'nullable|boolean',
            'number' => 'nullable|string|max:28', 'page' => 'nullable|integer|between:1,500']);
        $rows = DB::table('support_tickets')->whereNotNull('verified_at')
            ->when($filter['state'] ?? null, fn ($query, $state) => $query->where('state', $state))
            ->when($filter['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
            ->when($filter['mine'] ?? false, fn ($query) => $query->where('assignee_id', $request->user()->id))
            ->when($filter['number'] ?? null, fn ($query, $number) => $query->where('public_id', strtoupper(preg_replace('/^P-/i', '', $number) ?? '')))
            ->latest('id')->simplePaginate(25)->withQueryString();

        return view('admin.support', compact('rows'));
    }

    public function show(string $ticket): View
    {
        $row = Tickets::entry($ticket)->firstOrFail();
        $assignee = $row->assignee_id === null ? null : User::query()->find($row->assignee_id, ['id', 'public_id', 'name']);
        $posts = DB::table('support_posts')->where('ticket_id', $row->id)->latest('id')->simplePaginate(20);
        $history = DB::table('support_events as e')->leftJoin('users as u', 'u.id', '=', 'e.actor_id')
            ->where('e.ticket_id', $row->id)->latest('e.id')->simplePaginate(20, ['e.*', 'u.name as operator'], 'history');

        return view('admin.support-ticket', ['row' => $row, 'posts' => $posts, 'history' => $history, 'assignee' => $assignee, 'staff' => true]);
    }

    public function file(string $ticket, string $post): BinaryFileResponse
    {
        return Tickets::file(Tickets::entry($ticket)->firstOrFail(['id'])->id, $post, true);
    }

    public function reply(Request $request, string $ticket): RedirectResponse
    {
        Tickets::entry($ticket)->firstOrFail(['id']);
        $input = $request->validate(['kind' => 'required|in:reply,note', 'body' => 'required|string|min:2|max:5000', 'image' => Tickets::IMAGE_RULES]);
        /** @var User $actor */
        $actor = $request->user();
        $this->tickets->withImage($request->file('image'), static function ($image) use ($ticket, $actor, $input): void {
            $query = Tickets::entry($ticket);
            $row = (clone $query)->lockForUpdate()->firstOrFail();
            $kind = $input['kind'];
            abort_if($kind === 'reply' && $row->state === 'closed', 409, 'Otwórz sprawę ponownie przed odpowiedzią.');
            $id = Tickets::post($row, $actor->id, $kind, $input['body'], $image);
            $query->update(['updated_at' => now()]);
            Tickets::event($row, $actor->id, $kind, $row->state);
            AdminAudit::record($actor, 'support.'.$kind, 'support', $ticket, ['post_id' => $id]);
            if ($kind === 'reply') {
                Tickets::notifyCustomer($row, 'support-post:'.$id);
            }
        });

        return to_route('admin.support.show', $ticket)->with('notice', 'Zapisano wpis w sprawie.');
    }

    public function update(Request $request, string $ticket): RedirectResponse
    {
        $input = $request->validate(['state' => ['required', Rule::in(array_keys(Tickets::STATES))],
            'priority' => ['required', Rule::in(array_keys(Tickets::PRIORITIES))], 'assignee' => 'nullable|ulid',
            'due' => 'nullable|date_format:Y-m-d\TH:i', 'reason' => 'required|string|min:8|max:500']);
        $due = isset($input['due']) ? Carbon::createFromFormat('Y-m-d\TH:i', $input['due'], config('portal.display_timezone'))->utc() : null;
        /** @var User $actor */
        $actor = $request->user();
        DB::transaction(static function () use ($ticket, $input, $due, $actor): void {
            $assignee = null;
            if (isset($input['assignee'])) {
                $assignee = User::query()->where('public_id', $input['assignee'])->where('status', 'active')
                    ->whereNotNull('email_verified_at')->whereNotNull('two_factor_secret')->first();
                if ($assignee === null || ! $assignee->can('portal-admin') || ! $assignee->can('support.manage')) {
                    throw ValidationException::withMessages(['assignee' => 'Wybierz aktywnego pracownika z dostępem do pomocy i 2FA.']);
                }
            }
            $query = Tickets::entry($ticket);
            $row = (clone $query)->lockForUpdate()->firstOrFail();
            $state = $input['state'];
            $changed = $state !== $row->state;
            abort_if($changed && ! in_array($state, Tickets::STAFF_TRANSITIONS[$row->state], true), 409, 'Niedozwolona zmiana stanu.');
            if ($state === 'assigned' && $assignee === null) {
                throw ValidationException::withMessages(['assignee' => 'Wybierz osobę odpowiedzialną.']);
            }
            $fields = ['priority' => $input['priority'], 'assignee_id' => $assignee?->id, 'due_at' => $due?->format('Y-m-d H:i:s')];
            $query->update($fields + ['state' => $state, 'updated_at' => now()]);
            $id = Tickets::event($row, $actor->id, $changed ? 'state' : 'changed', $state, $fields);
            AdminAudit::record($actor, 'support.update', 'support', $ticket, $fields + ['state' => $state, 'previous_state' => $row->state], $input['reason']);
            if ($changed) {
                Tickets::notifyCustomer($row, 'support-state:'.$id);
            }
        }, 3);

        return to_route('admin.support.show', $ticket)->with('notice', 'Zapisano stan zgłoszenia.');
    }
}

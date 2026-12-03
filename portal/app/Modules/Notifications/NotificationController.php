<?php

namespace App\Modules\Notifications;

use App\Modules\Identity\AccountAudit;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class NotificationController
{
    public function __construct(private NotificationPreferences $preferences) {}

    public function index(Request $request): View
    {
        $filters = $request->validate(['stan' => ['nullable', 'in:new,archived,all'], 'temat' => ['nullable', Rule::in([...array_keys(NotificationPreferences::TOPICS), 'security'])]]);
        $state = $filters['stan'] ?? 'all';
        $query = $this->scope($request);
        if ($state === 'archived') {
            $query->whereNotNull('archived_at');
        } else {
            $query->whereNull('archived_at');
        }
        if ($state === 'new') {
            $query->whereNull('read_at');
        }
        if (! empty($filters['temat'])) {
            $types = array_filter(NotificationType::cases(), static fn ($type) => $type->topic() === $filters['temat']);
            $query->whereIn('type', array_map(static fn ($type) => $type->value, $types));
        }
        $notices = $query->orderByDesc('id')->cursorPaginate(24)->appends($filters);
        $refs = collect($notices->items())->whereIn('type', [NotificationType::Announcement->value, NotificationType::SecurityAnnouncement->value])->pluck('reference');
        $announcements = DB::table('portal_announcements')->whereIn('public_id', $refs)->get(['public_id', 'title', 'body'])->keyBy('public_id');

        return view('notifications.index', compact('notices', 'filters', 'announcements', 'state'));
    }

    public function open(Request $request, string $noticeId): RedirectResponse
    {
        $notice = $this->scope($request)->where('public_id', $noticeId)->first();
        abort_unless($notice !== null, 404);
        $type = NotificationType::from($notice->type);
        $this->scope($request)->where('id', $notice->id)->whereNull('read_at')->update(['read_at' => now()]);
        if ($type === NotificationType::Message && ! DB::table('message_threads')->where('public_id', $notice->reference)->exists()) {
            return to_route('messages.index');
        }

        return redirect()->to($type->url($notice->reference));
    }

    public function markAll(Request $request): RedirectResponse
    {
        $this->scope($request)->whereNull('archived_at')->whereNull('read_at')->update(['read_at' => now()]);

        return to_route('notifications.index')->with('notice', 'Powiadomienia oznaczono jako przeczytane.');
    }

    public function archive(Request $request, string $noticeId): RedirectResponse
    {
        $query = $this->scope($request)->where('public_id', $noticeId);
        abort_unless((clone $query)->exists(), 404);
        $archive = ! $request->boolean('restore');
        $query->update(['archived_at' => $archive ? now() : null]);

        return to_route('notifications.index', $archive ? [] : ['stan' => 'archived']);
    }

    public function preferences(Request $request): View
    {
        return view('notifications.preferences', ['settings' => $this->preferences->forUser($request->user()->id)]);
    }

    public function save(Request $request): RedirectResponse
    {
        $rules = ['topics' => ['required', 'array:'.implode(',', array_keys(NotificationPreferences::TOPICS))]];
        foreach (array_keys(NotificationPreferences::TOPICS) as $topic) {
            $rules['topics.'.$topic] = ['sometimes', 'array:in_app,email'];
            $rules['topics.'.$topic.'.in_app'] = ['sometimes', 'boolean'];
            $rules['topics.'.$topic.'.email'] = ['required_with:topics.'.$topic, Rule::in(array_keys(NotificationPreferences::FREQUENCIES))];
        }
        $actor = $request->user();
        $this->preferences->save($actor, $request->validate($rules)['topics']);
        AccountAudit::record('notifications.preferences', $actor, $actor);

        return to_route('notifications.preferences')->with('notice', 'Ustawienia powiadomień zostały zapisane.');
    }

    private function scope(Request $request): Builder
    {
        return DB::table('notifications')->where(['user_id' => $request->user()->id, 'in_app' => true]);
    }
}

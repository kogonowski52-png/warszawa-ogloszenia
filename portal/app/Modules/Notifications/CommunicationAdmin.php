<?php

namespace App\Modules\Notifications;

use App\Modules\Identity\AccountAudit;
use App\Modules\Messaging\CommunicationSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class CommunicationAdmin
{
    public function __construct(private PortalAnnouncements $announcements) {}

    public function index(Request $request): View
    {
        $since = now()->subDays(30);
        $opened = DB::table('message_threads')->where('created_at', '>=', $since)->where('last_position', '>', 0)
            ->selectRaw('COUNT(*) AS threads,COUNT(first_reply_seconds) AS replies,AVG(first_reply_seconds) AS seconds')->first();
        $messages = DB::table('messages')->where('created_at', '>=', $since)->count();
        $reports = DB::table('message_reports')->where('state', 'open')->count();
        $spam = DB::table('message_reports')->where('reason', 'spam')->where('created_at', '>=', $since)->count();
        $notices = DB::table('notifications')->where('in_app', true)->where('created_at', '>=', $since)->count();
        $counts = DB::table('notification_deliveries')->where('updated_at', '>=', $since)->groupBy('state')->selectRaw('state,COUNT(*) AS amount')->pluck('amount', 'state');
        $deliveries = DB::table('notification_deliveries')->select('id', 'state', 'attempts', 'updated_at')->orderByDesc('id')->simplePaginate(20);
        $queue = ['ready' => DB::table('jobs')->where('queue', 'default')->whereNull('reserved_at')->where('available_at', '<=', now()->timestamp)->count(),
            'failed' => DB::table('failed_jobs')->where('failed_at', '>=', $since)->count(),
            'due' => DB::table('notifications')->whereNull('delivery_id')->where('mail_due_at', '<=', now())->count()];
        AccountAudit::record('admin.communications.monitor', null, $request->user());

        return view('admin.communications.index', compact('opened', 'messages', 'reports', 'spam', 'notices', 'counts', 'deliveries', 'queue'));
    }

    public function settings(Request $request): View
    {
        AccountAudit::record('admin.communications.settings_read', null, $request->user());

        return view('admin.communications.settings', ['settings' => CommunicationSettings::all(), 'definitions' => CommunicationSettings::VALUES,
            'types' => NotificationType::cases(), 'templates' => DB::table('notification_templates')->get()->keyBy('type')]);
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        $validation = [];
        foreach (CommunicationSettings::VALUES as $key => [$default, $min, $max]) {
            $validation[$key] = ['required', 'integer', "between:$min,$max"];
        }
        $values = array_map('intval', $request->validate($validation));
        DB::transaction(static function () use ($request, $values): void {
            DB::table('communication_settings')->where('id', 1)->update(['settings' => json_encode($values, JSON_THROW_ON_ERROR)]);
            AccountAudit::record('admin.communications.settings', null, $request->user(), ['settings' => $values]);
        });
        Cache::forget('communications.settings');

        return to_route('admin.communications.settings')->with('notice', 'Limity i ustawienia zostały zapisane.');
    }

    public function template(Request $request): RedirectResponse
    {
        $data = $request->validate(['type' => ['required', Rule::enum(NotificationType::class)],
            'heading' => ['required', 'string', 'max:100', 'not_regex:/[\r\n]/'], 'body' => ['required', 'string', 'max:700']]);
        DB::transaction(static function () use ($request, $data): void {
            DB::table('notification_templates')->upsert([$data], ['type'], ['heading', 'body']);
            AccountAudit::record('admin.communications.template', null, $request->user(), ['type' => $data['type']]);
        });

        return to_route('admin.communications.settings')->with('notice', 'Szablon został zapisany.');
    }

    public function announcements(Request $request): View
    {
        $input = $request->validate(['podglad' => ['nullable', 'ulid']]);
        $preview = isset($input['podglad']) ? $this->announcements->get($input['podglad']) : null;
        $items = DB::table('portal_announcements')->orderByDesc('id')->simplePaginate(20);
        AccountAudit::record('admin.communications.announcements_read', null, $request->user(), $preview ? ['ref' => $preview->public_id] : []);

        return view('admin.communications.announcements', compact('items', 'preview'));
    }

    public function draft(Request $request): RedirectResponse
    {
        $data = $request->validate(['kind' => ['required', 'in:technical,security,maintenance,notice'],
            'title' => ['required', 'string', 'max:140', 'not_regex:/[\r\n]/'], 'body' => ['required', 'string', 'max:1600'],
            'audience' => ['required', 'in:user,verified,company,private'], 'target' => ['required_if:audience,user', 'nullable', 'ulid', 'exists:users,public_id']]);
        $target = $data['audience'] === 'user' ? DB::table('users')->where('public_id', $data['target'])->value('id') : null;
        $audience = $this->announcements->audience($data['audience'], $target);
        $max = (int) (clone $audience)->max('id');
        $count = $audience->where('id', '<=', $max)->count();
        $actor = $request->user();
        $publicId = (string) Str::ulid();
        DB::transaction(static function () use ($actor, $publicId, $data, $target, $max, $count): void {
            DB::table('portal_announcements')->insert(['public_id' => $publicId, 'kind' => $data['kind'], 'title' => $data['title'], 'body' => $data['body'],
                'audience' => $data['audience'], 'target_id' => $target, 'author_id' => $actor->id, 'audience_ceiling' => $max,
                'audience_count' => $count, 'created_at' => now()]);
            AccountAudit::record('admin.communications.announcement_draft', null, $actor, ['ref' => $publicId, 'recipients' => $count]);
        });

        return to_route('admin.communications.announcements', ['podglad' => $publicId]);
    }

    public function dispatch(Request $request, string $announcement): RedirectResponse
    {
        $data = $request->validate(['action' => ['required', 'in:start,cancel'], 'confirm' => ['required', 'accepted']]);
        DB::transaction(function () use ($request, $announcement, $data): void {
            $row = $this->announcements->get($announcement, lock: true);
            $state = $data['action'] === 'start' ? 'active' : 'cancelled';
            if ($state === 'active') {
                abort_unless($row->state === 'draft' && $row->audience_count > 0, 409);
            } else {
                abort_unless(in_array($row->state, ['draft', 'active', 'finished'], true), 409);
            }
            DB::table('portal_announcements')->where('id', $row->id)->update(['state' => $state]);
            AccountAudit::record('admin.communications.announcement_'.$state, null, $request->user(), ['ref' => $announcement]);
        }, 3);

        return to_route('admin.communications.announcements', ['podglad' => $announcement])->with('notice', 'Stan komunikatu został zapisany.');
    }
}

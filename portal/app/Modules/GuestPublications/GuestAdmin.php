<?php

namespace App\Modules\GuestPublications;

use App\Modules\Administration\AdminAudit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class GuestAdmin
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['tab' => ['nullable', Rule::in(['listings', 'requests', 'drafts', 'request-drafts', 'audit'])]]);
        $tab = $filters['tab'] ?? 'listings';
        $options = GuestSettings::get();
        $categories = DB::table('categories')->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $rows = match ($tab) {
            'audit' => DB::table('guest_publication_audit')->latest('id')->simplePaginate(25),
            'requests' => DB::table('service_requests')->whereNotNull('guest_owner_id')->whereNotNull('guest_verified_at')
                ->latest('id')->simplePaginate(25, ['public_id', 'title', 'state as status', 'updated_at']),
            'drafts' => DB::table('listings')->whereNotNull('guest_pending_at')->latest('guest_pending_at')
                ->simplePaginate(25, ['public_id', 'title', 'status', 'updated_at']),
            'request-drafts' => DB::table('service_requests')->whereNotNull('guest_pending_at')->latest('guest_pending_at')
                ->simplePaginate(25, ['public_id', 'title', 'state as status', 'updated_at']),
            default => DB::table('listings')->whereNotNull('guest_owner_id')->whereNotNull('guest_verified_at')
                ->latest('id')->simplePaginate(25, ['public_id', 'title', 'status', 'updated_at']),
        };
        $stats = DB::table('guest_publication_audit')->where('created_at', '>=', now()->subDay())
            ->whereIn('action', ['open.verify', 'claim.completed', 'listing.publish'])
            ->groupBy('action')->selectRaw('action, COUNT(*) AS aggregate')->pluck('aggregate', 'action');

        return view('guest.admin', ['tab' => $tab, 'options' => $options, 'categories' => $categories, 'rows' => $rows->withQueryString(), 'stats' => $stats]);
    }

    public function save(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'listings' => ['required', 'boolean'], 'requests' => ['required', 'boolean'],
            'contact' => ['required', 'boolean'], 'payments' => ['required', 'boolean'], 'captcha' => ['required', 'boolean'],
            'daily' => ['required', 'integer', 'between:1,50'], 'monthly' => ['required', 'integer', 'between:1,500', 'gte:daily'],
            'drafts' => ['required', 'integer', 'between:1,30'], 'images' => ['required', 'integer', 'between:1,20'],
            'link_minutes' => ['required', 'integer', 'between:5,120'], 'draft_hours' => ['required', 'integer', 'between:12,168'],
            'technical_days' => ['required', 'integer', 'between:7,90'], 'mail_per_hour' => ['required', 'integer', 'between:3,24'],
            'categories' => ['nullable', 'array', 'max:500'],
            'categories.*' => ['integer', 'distinct', Rule::exists('categories', 'id')->where('is_active', true)],
        ]);
        if ($data['captcha'] && ! GuestCaptcha::configured()) {
            throw ValidationException::withMessages(['captcha' => 'Uzupełnij klucze Turnstile w prywatnej konfiguracji instalacji.']);
        }
        $options = [];
        foreach (GuestSettings::DEFAULTS as $field => $default) {
            $options[$field] = match (true) {
                is_bool($default) => (bool) $data[$field],
                is_int($default) => (int) $data[$field],
                default => array_map('intval', $data[$field] ?? []),
            };
        }
        DB::transaction(static function () use ($request, $options): void {
            DB::table('guest_publication_settings')->where('id', 1)->update(['options' => json_encode($options, JSON_THROW_ON_ERROR)]);
            AdminAudit::record($request->user(), 'guest.settings.updated', 'guest-settings', '1', [
                'listings' => $options['listings'], 'requests' => $options['requests'], 'payments' => $options['payments'],
                'categories' => count($options['categories']), 'captcha' => $options['captcha'],
            ]);
        }, 3);

        return to_route('admin.guests.index')->with('notice', 'Ustawienia publikacji gości zapisane.');
    }

    public function reports(): View
    {
        $threads = DB::table('guest_publication_threads')->whereNotNull('reported_at')->whereNull('reviewed_at')->oldest('reported_at')->simplePaginate(25);

        return view('guest.admin-reports', compact('threads'));
    }

    public function review(string $thread): View
    {
        $row = DB::table('guest_publication_threads')->where('public_id', $thread)->whereNotNull('reported_at')->firstOrFail();

        return view('guest.admin-reports', ['thread' => $row, 'messages' => GuestConversations::messages($row->id)]);
    }

    public function resolve(Request $request, string $thread): RedirectResponse
    {
        $data = $request->validate(['action' => ['required', 'in:open,closed'], 'reason' => ['required', 'string', 'min:5', 'max:500']]);
        DB::transaction(static function () use ($request, $thread, $data): void {
            $query = DB::table('guest_publication_threads')->where('public_id', $thread)->whereNotNull('reported_at')->whereNull('reviewed_at');
            $row = (clone $query)->lockForUpdate()->firstOrFail();
            $query->update(['state' => $data['action'], 'reviewed_at' => now(), 'updated_at' => now()]);
            AdminAudit::record($request->user(), 'guest.conversation.reviewed', 'guest-thread', $row->public_id, ['state' => $data['action']], $data['reason']);
        }, 3);

        return to_route('admin.guests.reports')->with('notice', 'Decyzja została zapisana.');
    }
}

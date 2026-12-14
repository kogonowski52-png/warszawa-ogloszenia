<?php

namespace App\Modules\Support;

use App\Modules\Security\AbuseSignals;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class SupportController
{
    public function __construct(private Tickets $tickets) {}

    public function index(Request $request): View
    {
        $owner = Tickets::customer($request);
        $rows = $owner ? DB::table('support_tickets')->where('owner_id', $owner->id)->latest('id')->simplePaginate(15) : null;

        return view('support.index', compact('owner', 'rows'));
    }

    public function create(Request $request, AbuseSignals $signals): RedirectResponse
    {
        $owner = Tickets::customer($request);
        if ($request->filled('website')) {
            $signals->observe('support-trap', (string) $request->ip());

            return to_route('support.index')->with('notice', 'Jeżeli zgłoszenie zostało przyjęte, wyślemy dalsze instrukcje.');
        }
        $input = $request->validate([
            'email' => $owner ? 'prohibited' : 'required|email:rfc|max:254',
            'subject' => 'required|string|min:6|max:140', 'body' => 'required|string|min:12|max:5000',
            'category' => ['required', Rule::in(array_keys(Tickets::CATEGORIES))],
            'related_type' => $owner ? ['nullable', 'required_with:related_key', Rule::in(array_keys(Tickets::REFERENCES))] : 'prohibited',
            'related_key' => $owner ? 'nullable|required_with:related_type|ulid' : 'prohibited',
            'image' => $owner ? Tickets::IMAGE_RULES : 'prohibited',
        ]);
        if ($owner && isset($input['related_type'])) {
            Tickets::ownReference($input['related_type'], $input['related_key'], $owner);
        }
        $key = (string) Str::ulid();
        $this->tickets->withImage($request->file('image'), static function ($image) use ($owner, $input, $key): void {
            $email = $owner ? null : Str::lower($input['email']);
            $id = DB::table('support_tickets')->insertGetId(['public_id' => $key, 'owner_id' => $owner?->id,
                'guest_email' => $email === null ? null : Crypt::encryptString($email),
                'guest_email_key' => $email === null ? null : AbuseSignals::key('support-email', $email),
                'subject' => $input['subject'], 'category' => $input['category'], 'state' => 'new',
                'related_type' => $input['related_type'] ?? null, 'related_key' => $input['related_key'] ?? null,
                'verified_at' => $owner ? now() : null, 'created_at' => now(), 'updated_at' => now()]);
            $ticket = DB::table('support_tickets')->where('id', $id)->firstOrFail();
            Tickets::post($ticket, $owner?->id, 'customer', $input['body'], $image);
            Tickets::event((object) ['id' => $id], $owner?->id, 'created', 'new');
            if ($owner === null) {
                Tickets::issueAccess($ticket);
            }
        });

        return $owner ? to_route('support.show', $key)->with('notice', 'Zgłoszenie zostało przyjęte.')
            : to_route('support.access', $key)->with('notice', 'Otwórz wiadomość i potwierdź adres, aby przekazać zgłoszenie do obsługi.');
    }

    public function access(string $ticket): View
    {
        return view('support.access', compact('ticket'));
    }

    public function resend(Request $request, string $ticket): RedirectResponse
    {
        $email = Str::lower($request->validate(['email' => 'required|email:rfc|max:254'])['email']);
        DB::transaction(static function () use ($ticket, $email): void {
            $row = DB::table('support_tickets')->where(['public_id' => $ticket, 'guest_email_key' => AbuseSignals::key('support-email', $email)])
                ->lockForUpdate()->first();
            if ($row !== null) {
                Tickets::issueAccess($row);
            }
        }, 3);

        return to_route('support.access', $ticket)->with('notice', 'Jeżeli dane się zgadzają, wyślemy nową wiadomość.');
    }

    public function confirm(Request $request, string $ticket): RedirectResponse
    {
        $secret = $request->validate(['token' => 'required|string|regex:/\A[a-zA-Z0-9]{48}\z/'])['token'];
        $verified = DB::transaction(static function () use ($ticket, $secret): bool {
            $query = DB::table('support_tickets')->where('public_id', $ticket)->whereNotNull('guest_email');
            $row = (clone $query)->lockForUpdate()->first();
            if (! $row?->token_digest || $row->token_expires_at <= now()->format('Y-m-d H:i:s.u')
                || ! hash_equals($row->token_digest, hash('sha256', $secret))) {
                return false;
            }
            $query->update(['verified_at' => $row->verified_at ?? now(), 'token_digest' => null, 'token_expires_at' => null]);
            if ($row->verified_at === null) {
                Tickets::event($row, null, 'verified', $row->state);
            }

            return true;
        }, 3);
        if (! $verified) {
            return to_route('support.access', $ticket)->withErrors(['token' => 'Kod jest nieprawidłowy, wykorzystany lub wygasł.']);
        }
        $request->session()->regenerate(true);
        $request->session()->put('support.access', ['ticket' => $ticket, 'until' => now()->addHours(2)->timestamp]);

        return to_route('support.show', $ticket);
    }

    public function show(Request $request, string $ticket): View
    {
        $row = Tickets::scope($request, $ticket)->firstOrFail();
        $posts = DB::table('support_posts')->where('ticket_id', $row->id)->where('kind', '<>', 'note')->latest('id')->simplePaginate(20);
        $history = DB::table('support_events')->where('ticket_id', $row->id)->whereNotIn('operation', ['note', 'changed'])
            ->latest('id')->limit(20)->get(['state', 'occurred_at', 'operation']);

        return view('support.thread', ['row' => $row, 'posts' => $posts, 'history' => $history, 'staff' => false]);
    }

    public function reply(Request $request, string $ticket): RedirectResponse
    {
        Tickets::scope($request, $ticket)->firstOrFail(['id']);
        $input = $request->validate(['body' => 'required|string|min:2|max:5000', 'image' => Tickets::IMAGE_RULES]);
        $this->tickets->withImage($request->file('image'), static function ($image) use ($request, $ticket, $input): void {
            $query = Tickets::scope($request, $ticket);
            $row = (clone $query)->lockForUpdate()->firstOrFail();
            abort_if(in_array($row->state, ['resolved', 'closed'], true), 409, 'Otwórz sprawę ponownie przed odpowiedzią.');
            $actor = (int) $row->owner_id === Tickets::customer($request)?->id ? $row->owner_id : null;
            Tickets::post($row, $actor, 'customer', $input['body'], $image);
            $state = $row->state === 'waiting_user' ? 'working' : $row->state;
            $query->update(['state' => $state, 'updated_at' => now()]);
            Tickets::event($row, $actor, 'reply', $state);
        });

        return to_route('support.show', $ticket)->with('notice', 'Zapisano odpowiedź.');
    }

    public function transition(Request $request, string $ticket): RedirectResponse
    {
        $action = $request->validate(['action' => 'required|in:close,reopen'])['action'];
        DB::transaction(static function () use ($request, $ticket, $action): void {
            $query = Tickets::scope($request, $ticket);
            $row = (clone $query)->lockForUpdate()->firstOrFail();
            abort_unless($action === 'close' ? $row->state !== 'closed' : in_array($row->state, ['resolved', 'closed'], true), 409);
            $state = $action === 'close' ? 'closed' : 'reopened';
            $query->update(['state' => $state, 'updated_at' => now()]);
            Tickets::event($row, $row->owner_id, $action, $state);
        }, 3);

        return to_route('support.show', $ticket)->with('notice', 'Zmieniono status sprawy.');
    }

    public function file(Request $request, string $ticket, string $post): BinaryFileResponse
    {
        return Tickets::file(Tickets::scope($request, $ticket)->firstOrFail(['id'])->id, $post, false);
    }
}

<?php

namespace App\Modules\Messaging;

use App\Modules\Companies\CompanyData;
use App\Modules\Listings\Listing;
use App\Modules\Monetization\PromotionAnalytics;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

final class MessagingController
{
    public function __construct(private Conversations $conversations, private MessageViews $views, private MessageFiles $files) {}

    public function index(Request $request): View
    {
        $filters = $this->filters($request);

        return view('messages.inbox', $this->views->inbox($request->user(), $filters) + ['filters' => $filters, 'thread' => null]);
    }

    public function compose(Request $request, string $offer): View|RedirectResponse
    {
        $actor = $request->user();
        $listing = $this->conversations->offer($offer, $actor);
        if ($existing = $this->conversations->existing($listing, $actor)) {
            return to_route('messages.show', $existing);
        }
        $this->conversations->assertUnblocked($actor->id, $listing->owner_id);

        return view('messages.compose', ['listing' => $listing]);
    }

    public function start(Request $request, string $offer): RedirectResponse
    {
        $actor = $request->user();
        $listing = $this->conversations->offer($offer, $actor);

        $existing = $this->conversations->existing($listing, $actor);
        $thread = $this->conversations->start($listing, $actor);
        if (! $existing) {
            PromotionAnalytics::attribute($request, 'threads', listing: $listing->id);
        }

        return to_route('messages.show', $thread);
    }

    public function show(Request $request, string $threadId): View
    {
        $actor = $request->user();
        $thread = $this->conversations->find($threadId, $actor);
        $data = $request->validate(['before' => ['nullable', 'integer', 'min:1', 'max:4294967295']]);
        $before = isset($data['before']) ? (int) $data['before'] : null;
        $peerId = Conversations::peer($thread, $actor->id);
        $peer = DB::table('users as u')->leftJoin('company_profiles as co', 'co.user_id', '=', 'u.id')
            ->leftJoin('user_profiles as p', 'p.user_id', '=', 'u.id')->where('u.id', $peerId)
            ->first(['u.public_id', 'u.status', 'u.email_verified_at', 'p.is_public', DB::raw('COALESCE(co.name,u.name) AS name')]);
        $companySite = $thread->company_site_id === null ? null : CompanyData::publicQuery()->where('c.id', $thread->company_site_id)->first();
        if ($thread->company_site_id !== null && $peer !== null) {
            $peer->name = $companySite->name ?? $thread->listing_title;
            $peer->is_public = false;
        }
        $offer = $thread->listing_id === null ? null : Listing::publicCatalog()->whereKey($thread->listing_id)->first();
        $status = $offer->status ?? DB::table('listings')->where('id', $thread->listing_id)->value('status');
        $jobOffer = $thread->request_offer_id === null ? null : DB::table('request_offers as o')
            ->join('service_requests as j', 'j.id', '=', 'o.request_id')
            ->where(['o.id' => $thread->request_offer_id, 'j.id' => $thread->service_request_id, 'j.owner_id' => $actor->id])
            ->first(['o.public_id as offer_id', 'j.public_id as job_id']);
        $blocks = $this->conversations->blocks($actor->id, $peerId)->pluck('user_id');
        $templates = $actor->account_type === 'company' ? DB::table('message_templates')->where('user_id', $actor->id)->orderBy('name')->limit(25)->get() : collect();
        $history = $this->views->history($thread, $actor, $before);
        $filters = $this->filters($request);

        return view('messages.inbox', $this->views->inbox($actor, $filters) + compact('thread', 'peer', 'offer', 'status', 'companySite', 'jobOffer', 'templates', 'history', 'filters', 'before') + [
            'blockedByMe' => $blocks->contains($actor->id), 'canSend' => $peer?->status === 'active' && $peer->email_verified_at && $blocks->isEmpty() && $thread->company_state !== 'closed',
            'sendKey' => (string) Str::uuid(), 'settings' => CommunicationSettings::all(),
            'pending' => DB::table('message_attachments')->where(['thread_id' => $thread->id, 'user_id' => $actor->id])->whereNull('message_id')
                ->where('created_at', '>=', now()->subDay())->limit(8)->pluck('public_id')->map(fn ($id) => MessageViews::attachment($threadId, $id))->all(),
        ]);
    }

    public function poll(Request $request, string $threadId): HttpResponse
    {
        $actor = $request->user();
        $thread = $this->conversations->find($threadId, $actor);
        $values = $request->validate(['after' => ['required', 'integer', 'min:0', 'max:4294967295']]);
        $body = $this->views->history($thread, $actor, after: (int) $values['after']) + ['badges' => MessageViews::badges($actor->id)];
        $response = response()->json($body)->header('Cache-Control', 'private, no-store');
        $response->setEtag(hash('sha256', (string) $response->getContent()));
        $response->isNotModified($request);

        return $response;
    }

    public function send(Request $request, string $threadId): JsonResponse|RedirectResponse
    {
        $actor = $request->user();
        $thread = $this->conversations->find($threadId, $actor);
        $data = $request->validate(['key' => ['required', 'uuid'], 'body' => ['nullable', 'string', 'max:3000'],
            'reply' => ['nullable', 'integer', 'min:1', 'max:4294967295'], 'attachments' => ['nullable', 'list', 'max:'.CommunicationSettings::get('files_per_message')],
            'attachments.*' => ['ulid', 'distinct']]);
        $position = $this->conversations->send($thread, $actor, strtolower($data['key']), $data['body'] ?? '',
            isset($data['reply']) ? (int) $data['reply'] : null, $data['attachments'] ?? []);
        PromotionAnalytics::attribute($request, 'contacts', $thread->listing_id, $thread->company_site_id);
        if ($request->expectsJson()) {
            return response()->json(['position' => $position]);
        }

        return to_route('messages.show', $threadId)->with('notice', 'Wiadomość została wysłana.');
    }

    public function seen(Request $request, string $threadId): JsonResponse|RedirectResponse
    {
        $actor = $request->user();
        $thread = $this->conversations->find($threadId, $actor);
        $data = $request->validate(['position' => ['required', 'integer', 'min:0', 'max:4294967295']]);
        $this->conversations->seen($thread, $actor, (int) $data['position']);

        return $request->expectsJson() ? response()->json(MessageViews::badges($actor->id)) : to_route('messages.show', $threadId);
    }

    public function settings(Request $request, string $threadId): RedirectResponse
    {
        $actor = $request->user();
        $thread = $this->conversations->find($threadId, $actor);
        $action = $request->validate(['action' => ['required', 'in:archive,restore,mute,unmute,important,unimportant,unread,block,unblock']])['action'];
        $this->conversations->change($thread, $actor, $action);

        return in_array($action, ['archive', 'unread'], true) ? to_route('messages.index') : to_route('messages.show', $threadId);
    }

    public function upload(Request $request, string $threadId): JsonResponse
    {
        $actor = $request->user();
        $thread = $this->conversations->find($threadId, $actor);
        abort_if($thread->company_state === 'closed', 409);
        $data = $request->validate(['key' => ['required', 'uuid'], 'image' => ['required', 'file', 'max:'.CommunicationSettings::get('image_kib')]]);
        $file = $request->file('image');
        abort_unless($file instanceof UploadedFile && $file->isValid(), 422);
        $id = $this->files->store($thread, $actor, $file, strtolower($data['key']));

        return response()->json(MessageViews::attachment($threadId, $id));
    }

    public function file(Request $request, string $threadId, string $fileId, string $variant): BinaryFileResponse
    {
        return $this->files->delivery($this->conversations->find($threadId, $request->user()), $request->user(), $fileId, $variant);
    }

    public function discard(Request $request, string $threadId, string $fileId): Response
    {
        $actor = $request->user();
        $this->files->discard($this->conversations->find($threadId, $actor), $actor, $fileId);

        return response()->noContent();
    }

    public function updates(Request $request): HttpResponse
    {
        $actor = $request->user();
        $response = response()->json(['recent' => $this->views->latest($actor), 'badges' => MessageViews::badges($actor->id)]);
        $response->setEtag(hash('sha256', (string) $response->getContent()));
        $response->isNotModified($request);

        return $response;
    }

    public function badges(Request $request): JsonResponse
    {
        return response()->json(MessageViews::badges($request->user()->id));
    }

    /** @return array{q?:string,filter?:string,cursor?:string} */
    private function filters(Request $request): array
    {
        return array_filter($request->validate(['q' => ['nullable', 'string', 'min:3', 'max:70'],
            'filter' => ['nullable', 'in:active,unread,important,archived'], 'cursor' => ['nullable', 'string', 'max:1024']]));
    }
}

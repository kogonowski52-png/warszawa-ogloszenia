<?php

namespace App\Modules\Companies;

use App\Modules\Listings\ListingPrice;
use App\Modules\Messaging\CommunicationSettings;
use App\Modules\Messaging\Conversations;
use App\Modules\Messaging\MessageFiles;
use App\Modules\Messaging\MessageViews;
use App\Modules\Monetization\PromotionAnalytics;
use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Ramsey\Uuid\Uuid;
use stdClass;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class CompanyInbox
{
    public const STATES = ['new' => 'Nowa', 'working' => 'W obsłudze', 'answered' => 'Z odpowiedzią', 'closed' => 'Zamknięta'];

    public function __construct(private Conversations $conversations, private MessageViews $views, private MessageFiles $files) {}

    public function form(Request $request, string $company): View
    {
        $site = CompanyData::published($company);
        abort_if(CompanyAccess::conflict($site->id, $request->user()->id), 403, 'To Twoja firma.');
        $input = $request->validate(['service' => ['nullable', 'ulid'], 'mode' => ['nullable', 'in:quote,chat']]);
        $services = DB::table('company_entries')->where(['company_id' => $site->id, 'kind' => 'service'])->whereNotNull('public_data')
            ->orderBy('position')->limit(100)->get(['public_id', 'public_data']);
        $locations = CompanyData::locations();

        return view('companies.inquiry', compact('site', 'services', 'locations', 'input'));
    }

    public function contact(Request $request, string $company): RedirectResponse
    {
        $actor = $request->user();
        $site = CompanyData::published($company);
        $input = $request->validate(['service' => ['nullable', 'ulid'], 'mode' => ['required', 'in:chat,quote'], 'key' => ['required', 'uuid'],
            'body' => ['required', 'string', 'min:5', 'max:2200'], 'location_id' => ['nullable', 'integer', Rule::exists('locations', 'id')->where('is_active', true)],
            'budget' => ['nullable', 'string', 'max:16'], 'requested_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'images' => ['nullable', 'list', 'max:'.CommunicationSettings::get('files_per_message')],
            'images.*' => ['file', 'max:'.CommunicationSettings::get('image_kib')]]);
        $budget = isset($input['budget']) ? ListingPrice::parse($input['budget']) : null;
        if (isset($input['budget']) && $budget === null) {
            throw ValidationException::withMessages(['budget' => 'Podaj poprawny budżet w PLN.']);
        }
        $id = DB::transaction(function () use ($site, $actor, $input, $budget): string {
            DB::table('company_sites')->where('id', $site->id)->lockForUpdate()->first();
            $site = CompanyData::published($site->public_id);
            abort_if(CompanyAccess::conflict($site->id, $actor->id), 403);
            $this->conversations->lockPair($actor->id, $site->owner_id);
            $this->conversations->assertUnblocked($actor->id, $site->owner_id);
            $entry = isset($input['service']) ? DB::table('company_entries')->where(['company_id' => $site->id, 'kind' => 'service', 'public_id' => $input['service']])
                ->whereNotNull('public_data')->first(['id', 'public_data']) : null;
            abort_if(isset($input['service']) && $entry === null, 404);
            $keys = ['company_site_id' => $site->id, 'owner_id' => $site->owner_id, 'initiator_id' => $actor->id, 'company_service_key' => $entry->id ?? 0];
            $previous = DB::table('message_threads')->where($keys)->whereNull('service_request_id')->first();
            if ($previous === null) {
                $this->conversations->assertStartLimit($actor->id);
                $id = (string) Str::ulid();
                $subject = $entry === null ? $site->name : $site->name.' · '.CompanyData::decode($entry->public_data)['title'];
                $thread = DB::table('message_threads')->insertGetId($keys + ['public_id' => $id, 'company_service_id' => $entry->id ?? null,
                    'company_state' => 'new', 'listing_title' => mb_substr($subject, 0, 180), 'activity_at' => now(), 'created_at' => now()]);
                DB::table('message_members')->insert([
                    ['thread_id' => $thread, 'user_id' => $actor->id, 'activity_at' => now()],
                    ['thread_id' => $thread, 'user_id' => $site->owner_id, 'activity_at' => now()],
                ]);
            } else {
                $id = $previous->public_id;
                $thread = $previous->id;
            }
            $context = $this->conversations->find($id, $actor);
            abort_if($context->company_state === 'closed', 409, 'Firma zamknęła obsługę tej rozmowy.');
            $photos = [];
            foreach ($input['images'] ?? [] as $index => $image) {
                if ($image instanceof UploadedFile && $image->isValid()) {
                    $photos[] = $this->files->store($context, $actor, $image, Uuid::uuid5(Uuid::NAMESPACE_URL, $input['key'].':'.$index)->toString());
                }
            }
            $body = $input['body'];
            if ($input['mode'] === 'quote') {
                $fields = ['Zapytanie o wycenę'];
                if (isset($input['location_id'])) {
                    $fields[] = 'Miejsce · '.(CompanyData::locations()[$input['location_id']] ?? '');
                }
                if ($budget !== null) {
                    $fields[] = 'Budżet · '.ListingPrice::format($budget);
                }
                if (isset($input['requested_on'])) {
                    $fields[] = 'Preferowany termin · '.$input['requested_on'];
                }
                $body = implode("\n", $fields)."\n\n".$body;
                DB::table('company_inquiries')->insertOrIgnore(['company_id' => $site->id, 'thread_id' => $thread, 'customer_id' => $actor->id,
                    'client_key' => strtolower($input['key']), 'location_id' => $input['location_id'] ?? null, 'budget_grosze' => $budget,
                    'requested_on' => $input['requested_on'] ?? null, 'created_at' => now()]);
            }
            $this->conversations->send($context, $actor, strtolower($input['key']), $body, null, $photos);

            return $id;
        }, 3);

        PromotionAnalytics::attribute($request, 'contacts', company: $site->id);

        return to_route('messages.show', $id);
    }

    public function index(Request $request, string $company, ?string $thread = null): View
    {
        $actor = $request->user();
        $site = CompanyAccess::site($company, $actor);
        $capabilities = CompanyAccess::capabilities($site, $actor);
        $canMessage = in_array('messages', $capabilities, true);
        $canHandle = in_array('inquiries', $capabilities, true);
        abort_unless($canMessage || $canHandle, 404);
        $filters = $request->validate(['status' => ['nullable', Rule::in(array_keys(self::STATES))], 'pracownik' => ['nullable', 'ulid'],
            'usluga' => ['nullable', 'ulid'], 'wazna' => ['nullable', 'boolean'], 'before' => ['nullable', 'integer', 'min:1']]);
        $query = $this->threads($site)->join('users as u', 'u.id', '=', 't.initiator_id')
            ->leftJoin('users as assignee', 'assignee.id', '=', 't.company_assignee_id')->leftJoin('company_entries as service', 'service.id', '=', 't.company_service_id')
            ->join('message_members as owner_member', static fn ($on) => $on->on('owner_member.thread_id', '=', 't.id')->on('owner_member.user_id', '=', 't.owner_id'));
        if (isset($filters['status'])) {
            $query->where('t.company_state', $filters['status']);
        }
        if (isset($filters['pracownik'])) {
            $query->where('assignee.public_id', $filters['pracownik']);
        }
        if (isset($filters['usluga'])) {
            $query->where('service.public_id', $filters['usluga']);
        }
        if (! empty($filters['wazna'])) {
            $query->where('t.company_important', true);
        }
        $rows = $query->orderByDesc('t.activity_at')->orderByDesc('t.id')->simplePaginate(18,
            ['t.public_id', 't.listing_title', 't.company_state', 't.company_important', 't.activity_at', 'u.name as customer', 'assignee.name as assigned', 'owner_member.unread_count'])
            ->withQueryString();
        $people = DB::table('company_members as m')->join('users as u', 'u.id', '=', 'm.user_id')->where('m.company_id', $site->id)
            ->whereNull('m.revoked_at')->where('u.status', 'active')->orderBy('m.joined_at')->orderBy('m.user_id')->limit(CompanyPlans::limit($site->id, 'members'))
            ->get(['u.id', 'u.public_id', 'u.name', 'm.role', 'm.capabilities'])->filter(static fn ($member) => in_array('messages', CompanyAccess::ROLES[$member->role][1], true)
                && ($member->capabilities === null ? $member->role !== 'employee' : in_array('messages', CompanyData::decode($member->capabilities), true)));
        $services = DB::table('company_entries')->where(['company_id' => $site->id, 'kind' => 'service'])->limit(100)->pluck('title', 'public_id');
        $record = $thread === null ? null : $this->thread($site, $thread);
        $jobId = $record?->service_request_id ? DB::table('service_requests')->where('id', $record->service_request_id)->value('public_id') : null;
        $history = null;
        $notes = $inquiries = $assignments = collect();
        $templates = $canMessage ? DB::table('company_reply_templates')->where('company_id', $site->id)
            ->orderBy('name')->limit(25)->get(['name', 'body']) : collect();
        if ($record !== null && $canMessage) {
            $party = User::query()->findOrFail($site->owner_id);
            $history = $this->views->history($record, $party, before: isset($filters['before']) ? (int) $filters['before'] : null);
            if (! isset($filters['before'])) {
                DB::transaction(function () use ($company, $actor, $party, $record, $history): void {
                    $locked = CompanyAccess::site($company, $actor, 'messages', lock: true);
                    $this->thread($locked, $record->public_id);
                    $this->conversations->seen($record, $party, $history['position']);
                });
            }
        }
        if ($record !== null && $canHandle) {
            $notes = DB::table('company_notes as n')->join('users as u', 'u.id', '=', 'n.author_id')->where('n.thread_id', $record->id)
                ->orderByDesc('n.id')->limit(25)->get(['n.body', 'n.created_at', 'u.name']);
            $inquiries = DB::table('company_inquiries')->where('thread_id', $record->id)->orderByDesc('id')->limit(8)->get();
            $assignments = DB::table('company_changes as log')->leftJoin('users as operator', 'operator.id', '=', 'log.actor_id')
                ->leftJoin('users as assignee', 'assignee.id', '=', DB::raw("JSON_EXTRACT(log.detail, '$.company_assignee_id')"))
                ->where(['log.company_id' => $site->id, 'log.action' => 'conversation_assign', 'log.detail->thread' => $thread])
                ->orderByDesc('log.id')->limit(25)->get(['log.created_at', 'operator.name as operator', 'assignee.name as assignee']);
        }
        $places = CompanyData::locations();
        $states = self::STATES;

        return view('business.inbox', compact('site', 'rows', 'record', 'history', 'notes', 'inquiries', 'people', 'services', 'filters',
            'places', 'states', 'templates', 'assignments', 'capabilities', 'canMessage', 'canHandle', 'jobId'));
    }

    public function template(Request $request, string $company): RedirectResponse
    {
        $input = $request->validate(['action' => ['required', 'in:save,remove'], 'name' => ['required', 'string', 'max:60'],
            'body' => ['required_if:action,save', 'nullable', 'string', 'max:1000']]);
        $actor = $request->user();
        DB::transaction(static function () use ($company, $actor, $input): void {
            $site = CompanyAccess::site($company, $actor, 'messages', lock: true);
            abort_unless(CompanyAccess::permitted($site, $actor, 'inquiries'), 404);
            $templates = DB::table('company_reply_templates')->where('company_id', $site->id);
            $keys = ['company_id' => $site->id, 'name' => $input['name']];
            if ($input['action'] === 'remove') {
                $templates->where('name', $input['name'])->delete();
            } else {
                if ($templates->count() >= 25 && ! (clone $templates)->where('name', $input['name'])->exists()) {
                    throw ValidationException::withMessages(['name' => 'Osiągnięto limit 25 szablonów.']);
                }
                DB::table('company_reply_templates')->updateOrInsert($keys, ['body' => $input['body']]);
            }
            CompanyData::audit($site->id, $actor, 'template_'.$input['action']);
        }, 3);

        return back()->with('notice', 'Zapisano szablony firmy.');
    }

    public function reply(Request $request, string $company, string $thread): RedirectResponse
    {
        $actor = $request->user();
        $input = $request->validate(['body' => ['required', 'string', 'min:1', 'max:3000'], 'key' => ['required', 'uuid'],
            'images' => ['nullable', 'list', 'max:'.CommunicationSettings::get('files_per_message')],
            'images.*' => ['file', 'max:'.CommunicationSettings::get('image_kib')]]);
        DB::transaction(function () use ($company, $thread, $actor, $input): void {
            $site = CompanyAccess::site($company, $actor, 'messages', lock: true);
            $context = $this->thread($site, $thread);
            $party = User::query()->findOrFail($site->owner_id);
            $photos = [];
            foreach ($input['images'] ?? [] as $index => $image) {
                $photos[] = $this->files->store($context, $party, $image, Uuid::uuid5(Uuid::NAMESPACE_URL, $input['key'].':'.$index)->toString());
            }
            $this->conversations->send($context, $party, strtolower($input['key']), $input['body'], null, $photos, $actor);
        }, 3);

        return to_route('business.inbox.show', [$company, $thread])->with('notice', 'Wiadomość została wysłana.');
    }

    public function actions(Request $request, string $company, string $thread): RedirectResponse
    {
        $actor = $request->user();
        $input = $request->validate(['action' => ['required', 'in:assign,status,note,important'], 'state' => ['nullable', Rule::in(array_keys(self::STATES))],
            'assignee' => ['nullable', 'ulid'], 'note' => ['required_if:action,note', 'nullable', 'string', 'max:1000']]);
        DB::transaction(function () use ($company, $thread, $actor, $input): void {
            $site = CompanyAccess::site($company, $actor, 'inquiries', lock: true);
            $record = $this->thread($site, $thread);
            $updates = [];
            if ($input['action'] === 'assign') {
                $member = isset($input['assignee']) ? User::query()->where('public_id', $input['assignee'])->where('status', 'active')->whereNotNull('email_verified_at')->firstOrFail() : null;
                abort_if($member && ! CompanyAccess::permitted($site, $member, 'messages'), 422, 'Odbiorca nie ma dostępu do tej skrzynki.');
                $updates['company_assignee_id'] = $member?->id;
            } elseif ($input['action'] === 'status') {
                abort_unless(isset($input['state']), 422);
                $updates['company_state'] = $input['state'];
            } elseif ($input['action'] === 'important') {
                $updates['company_important'] = ! $record->company_important;
            } else {
                DB::table('company_notes')->insert(['thread_id' => $record->id, 'author_id' => $actor->id, 'body' => $input['note'], 'created_at' => now()]);
            }
            if ($updates !== []) {
                DB::table('message_threads')->where('id', $record->id)->update($updates);
            }
            CompanyData::audit($site->id, $actor, 'conversation_'.$input['action'], ['thread' => $thread, ...$updates]);
        }, 3);

        return to_route('business.inbox.show', [$company, $thread]);
    }

    public function poll(Request $request, string $company, string $thread): JsonResponse
    {
        $site = CompanyAccess::site($company, $request->user(), 'messages');
        $after = $request->validate(['after' => ['required', 'integer', 'min:0', 'max:4294967295']])['after'];
        $record = $this->thread($site, $thread);
        $body = $this->views->history($record, User::query()->findOrFail($site->owner_id), after: (int) $after);
        foreach ($body['messages'] as &$message) {
            foreach ($message['attachments'] as &$file) {
                $file = self::asset($site->public_id, $thread, $file['id']);
            }
            unset($file);
        }
        unset($message);

        return response()->json($body)->header('Cache-Control', 'private,no-store');
    }

    public function seen(Request $request, string $company, string $thread): JsonResponse
    {
        $position = $request->validate(['position' => ['required', 'integer', 'between:0,4294967295']])['position'];
        DB::transaction(function () use ($request, $company, $thread, $position): void {
            $site = CompanyAccess::site($company, $request->user(), 'messages', lock: true);
            $this->conversations->seen($this->thread($site, $thread), User::query()->findOrFail($site->owner_id), (int) $position);
        });

        return response()->json([]);
    }

    public function file(Request $request, string $company, string $thread, string $asset, string $size): BinaryFileResponse
    {
        $site = CompanyAccess::site($company, $request->user(), 'messages');

        return $this->files->delivery($this->thread($site, $thread), User::query()->findOrFail($site->owner_id), $asset, $size);
    }

    /** @return array{id:string,thumb:string,url:string,download:string} */
    public static function asset(string $company, string $thread, string $id): array
    {
        return ['id' => $id, 'thumb' => route('business.inbox.file', [$company, $thread, $id, 'miniatura']),
            'url' => route('business.inbox.file', [$company, $thread, $id, 'podglad']), 'download' => route('business.inbox.file', [$company, $thread, $id, 'pobierz'])];
    }

    private function threads(stdClass $site): Builder
    {
        return DB::table('message_threads as t')->where(['t.company_site_id' => $site->id, 't.owner_id' => $site->owner_id])
            ->whereNull('t.retiring_at')->where(static fn ($query) => $query->where('t.last_position', '>', 0)->orWhereNotNull('t.service_request_id'));
    }

    private function thread(stdClass $site, string $thread): stdClass
    {
        $record = $this->threads($site)->join('message_members as participant', static fn ($join) => $join->on('participant.thread_id', '=', 't.id')
            ->on('participant.user_id', '=', 't.owner_id'))->where('t.public_id', $thread)
            ->first(['t.*', 'participant.read_position', 'participant.manual_unread', 'participant.unread_count']);
        abort_unless($record !== null, 404);

        return $record;
    }
}

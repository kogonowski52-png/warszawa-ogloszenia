<?php

namespace App\Modules\ServiceRequests;

use App\Modules\GuestPublications\GuestOwner;
use App\Modules\GuestPublications\GuestSettings;
use App\Modules\Identity\AccountAudit;
use App\Modules\Notifications\Notify;
use App\Modules\Search\SearchText;
use App\Modules\Users\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

final class RequestWorkflow
{
    public const OWNER_ACTIONS = [
        'pause' => [['active'], 'paused', 'Wstrzymaj publikację'],
        'close' => [['active', 'paused'], 'closed', 'Zakończ przyjmowanie ofert'],
        'reopen' => [['paused', 'closed', 'expired'], 'active', 'Otwórz ponownie'],
        'cancel' => [['draft', 'pending', 'changes', 'rejected', 'active', 'paused', 'closed'], 'cancelled', 'Anuluj zlecenie'],
        'archive' => [['completed', 'cancelled', 'expired', 'closed', 'rejected'], 'archived', 'Archiwizuj'],
    ];

    public function __construct(private RequestForms $forms, private Notify $notify) {}

    /** @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    public function snapshot(array $input): array
    {
        $snapshot = Arr::only($input, ['title', 'description', 'category_id', 'location_id', 'remote_work', 'area_note', 'schedule',
            'start_on', 'end_on', 'duration', 'verified_only', 'public_listing']);
        $snapshot['properties'] = $this->forms->display((int) ($input['category_id'] ?? 0), $input['parameters'] ?? []);
        if (! empty($input['budget_visible'])) {
            $snapshot['budget'] = ['mode' => $input['budget_mode'], 'low' => $input['budget_low'], 'high' => $input['budget_high']];
        }

        return $snapshot;
    }

    public function submit(stdClass $job, User|GuestOwner $actor, int $version): void
    {
        abort_unless((int) $job->draft_version === $version, 409);
        if ($job->review_state === 'pending') {
            return;
        }
        abort_if($job->published_version === $version, 409, 'Ta wersja jest już opublikowana.');
        $data = RequestData::decode($job->draft_data);
        if (! isset($data['title'], $data['description'], $data['category_id'], $data['schedule'], $data['budget_mode'], $data['public_listing'])
            || ! $this->forms->categories()->has((int) $data['category_id']) || (empty($data['remote_work']) && empty($data['location_id']))) {
            throw ValidationException::withMessages(['job' => 'Dokończ opis, kategorię, lokalizację, budżet, termin i ustawienia dostępu.']);
        }
        if ($actor instanceof GuestOwner) {
            abort_unless($job->guest_owner_id === $actor->id && $job->guest_verified_at !== null
                && $job->guest_terms_version === GuestSettings::TERMS, 404);
            abort_unless(GuestSettings::categoryAllowed((int) $data['category_id'], 'requests', true), 409, 'W tej branży publikacja wymaga konta.');
        }
        $this->forms->input((int) $data['category_id'], $data['parameters'] ?? []);
        $snapshot = $this->snapshot($data);
        $textFields = [$snapshot['title'], $snapshot['description'], $snapshot['area_note'] ?? '', $snapshot['duration'] ?? ''];
        foreach ($snapshot['properties'] as $entry) {
            $textFields[] = (string) $entry['value'];
        }
        $text = implode(' ', $textFields);
        if (RequestEditor::containsContact($text)) {
            throw ValidationException::withMessages(['job' => 'Usuń kontakt z opisu, parametrów lub wskazówek dojazdu i użyj prywatnych pól.']);
        }
        $fingerprint = hash('sha256', SearchText::fold($data['title'].' '.$data['description']));
        $similar = DB::table('service_requests')->where('fingerprint', $fingerprint)->where('id', '<>', $job->id)
            ->where('created_at', '>=', now()->subDays(30))->whereNotIn('state', ['cancelled', 'archived', 'expired']);
        abort_if((clone $similar)->where(GuestOwner::key($actor))->exists(), 409, 'Takie zlecenie znajduje się już na Twoim koncie.');
        $flags = [];
        if ($similar->exists()) {
            $flags[] = 'Treść zgodna z innym zleceniem';
        }
        if (preg_match('/https?:\/\/|www\./i', $text)) {
            $flags[] = 'Odnośniki wymagają sprawdzenia';
        }
        if (preg_match('/\b(?:ul\.|aleja|al\.|ulica)\s+\S+(?:\s+\S+){0,3}\s+[0-9]/iu', $text)) {
            $flags[] = 'Możliwy dokładny adres w treści';
        }
        if (preg_match('/\b(?:zaliczka przed kontaktem|praca bez umowy|fałszywe dokumenty|sprzedaż kont)\b/iu', $text)) {
            $flags[] = 'Fraza wymagająca sprawdzenia zasad';
        }
        $rapid = DB::table('service_requests')->where(GuestOwner::key($actor))->whereNotNull('published_at')
            ->where('published_at', '>=', now()->subDay())->offset(4)->limit(1)->exists();
        if ($rapid) {
            $flags[] = 'Wiele niedawnych zleceń z jednego konta';
        }
        DB::table('request_revisions')->insert(GuestOwner::key($actor, 'author_id') + ['request_id' => $job->id, 'version' => $version,
            'snapshot' => RequestData::json($snapshot), 'created_at' => now()]);
        $state = $job->published_version === 0 ? 'pending' : $job->state;
        RequestData::update($job->id, ['state' => $state, 'review_state' => 'pending', 'flags' => RequestData::json($flags), 'fingerprint' => $fingerprint]);
        RequestData::event($job, $actor, 'submitted', $state, ['version' => $version]);
    }

    public function moderate(stdClass $job, User $actor, string $action, int $version, string $reason): void
    {
        abort_unless(in_array($action, ['approve', 'changes', 'reject', 'pause'], true), 422);
        if ($action === 'pause') {
            abort_unless(in_array($job->state, ['active', 'closed'], true), 409);
            RequestData::update($job->id, ['state' => 'paused']);
            DB::table('request_match_work')->where('request_id', $job->id)->delete();
            $state = 'paused';
        } else {
            abort_unless(in_array($job->state, ['pending', 'active', 'paused', 'closed'], true) && $job->review_state === 'pending' && (int) $job->draft_version === $version, 409, 'Otwórz aktualną rewizję.');
            if ($action === 'approve') {
                $this->publish($job, $version);
                $state = $job->published_version === 0 ? 'active' : $job->state;
            } else {
                $decision = $action === 'changes' ? 'changes' : 'rejected';
                $state = $job->published_version === 0 ? $decision : $job->state;
                RequestData::update($job->id, ['state' => $state, 'review_state' => $decision, 'draft_version' => $version + 1]);
            }
        }
        RequestData::event($job, $actor, 'moderation.'.$action, $state, ['version' => $version, 'reason' => $reason]);
        AccountAudit::record('admin.request.'.$action, null, $actor, ['request' => $job->public_id, 'version' => $version]);
        RequestData::notice($this->notify, $job, "request-moderation:{$job->id}:$version:$action", 'Nowa decyzja dotycząca zlecenia');
    }

    private function publish(stdClass $job, int $version): void
    {
        $snapshot = RequestData::decode(DB::table('request_revisions')->where(['request_id' => $job->id, 'version' => $version])->value('snapshot'));
        abort_unless(isset($snapshot['title'], $snapshot['category_id']) && $this->forms->categories()->has((int) $snapshot['category_id']), 409);
        if ($job->guest_owner_id !== null && $job->published_at === null) {
            $owner = GuestOwner::query()->lockForUpdate()->findOrFail($job->guest_owner_id);
            abort_unless($owner->isAvailable() && $owner->email_verified_at && $job->guest_verified_at
                && $job->guest_terms_version === GuestSettings::TERMS, 409);
            abort_unless(GuestSettings::categoryAllowed((int) $snapshot['category_id'], 'requests', true)
                && GuestSettings::hasPublicationCapacity($owner, true), 409, 'Publikacja przekracza bieżący limit albo jest niedostępna w tej branży.');
        }
        $place = isset($snapshot['location_id']) ? DB::table('locations')->where('is_active', true)->where('id', $snapshot['location_id'])->first() : null;
        abort_if(empty($snapshot['remote_work']) && $place === null, 409, 'Lokalizacja zlecenia jest niedostępna.');
        $images = DB::table('request_images')->where('request_id', $job->id);
        (clone $images)->where(static fn ($q) => $q->whereNotNull('removed_at')->orWhere('private', true))->update(['public_position' => null]);
        (clone $images)->whereNull('removed_at')->where('private', false)->update(['public_position' => DB::raw('position')]);
        $cover = (clone $images)->whereNotNull('public_position')->orderByDesc('cover')->orderBy('public_position')->orderBy('id')->value('public_id');
        $now = now();
        $state = $job->published_version === 0 ? 'active' : $job->state;
        RequestData::update($job->id, ['state' => $state, 'review_state' => 'editing', 'published_version' => $version,
            'public_data' => RequestData::json($snapshot), 'title' => $snapshot['title'], 'slug' => RequestData::slug($snapshot['title']),
            'category_id' => $snapshot['category_id'], 'location_id' => $place?->id, 'lat' => $place?->reference_latitude, 'lng' => $place?->reference_longitude,
            'search_text' => SearchText::fold($snapshot['title'].' '.$snapshot['description']),
            'budget_public_low' => $snapshot['budget']['low'] ?? null, 'budget_public_high' => $snapshot['budget']['high'] ?? null,
            'schedule' => $snapshot['schedule'], 'remote_work' => $snapshot['remote_work'], 'public_listing' => $snapshot['public_listing'],
            'public_cover' => $cover, 'published_at' => $job->published_at ?? $now, 'closes_at' => $job->closes_at ?? $now->copy()->addDays((int) RequestData::options()['request_days'])]);
        if ($state === 'active') {
            self::queueMatches($job->id, $version);
        }
    }

    public static function queueMatches(int $job, int $version): void
    {
        DB::table('request_match_work')->updateOrInsert(['request_id' => $job], ['revision' => $version, 'cursor_company' => 0, 'notified' => 0, 'queued_at' => now()]);
    }

    public function ownerChange(stdClass $job, User|GuestOwner $actor, string $action): void
    {
        [$from, $next] = self::OWNER_ACTIONS[$action];
        abort_unless(in_array($job->state, $from, true), 409);
        $changes = ['state' => $next];
        if ($next === 'cancelled' || $next === 'archived') {
            $changes['review_state'] = 'editing';
        }
        if ($action === 'reopen') {
            abort_unless($job->published_version > 0 && $job->active_award_id === null, 409);
            $changes['closes_at'] = now()->addDays((int) RequestData::options()['request_days']);
            self::queueMatches($job->id, $job->published_version);
        } else {
            DB::table('request_match_work')->where('request_id', $job->id)->delete();
        }
        if (in_array($next, ['cancelled', 'archived'], true)) {
            DB::table('request_contact_permissions')->where('request_id', $job->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
            DB::table('message_threads')->where('service_request_id', $job->id)->update(['company_state' => 'closed']);
        }
        RequestData::update($job->id, $changes);
        RequestData::event($job, $actor, 'customer.'.$action, $next);
    }
}

<?php

namespace App\Modules\GuestPublications;

use App\Modules\Security\AbuseSignals;
use App\Modules\ServiceRequests\RequestCustomer;
use App\Modules\ServiceRequests\RequestData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use stdClass;

final class GuestJobs
{
    public function begin(Request $request): RedirectResponse
    {
        abort_unless(GuestSettings::get()['requests'], 404);
        $key = $request->validate(['key' => ['required', 'uuid']])['key'];
        abort_unless($key === $request->session()->get('guest_job_key'), 419);
        GuestCaptcha::verify($request, 'publication');
        $owner = GuestAccess::address(GuestForms::email($request, terms: true));
        app(AbuseSignals::class)->observe('guest-volume', (string) $request->ip());
        $row = DB::transaction(static function () use ($key, $owner): stdClass {
            $current = GuestOwner::lock($owner, verified: false);
            $drafts = DB::table('service_requests')->where('guest_owner_id', $current->id)->where('state', 'draft');
            $existing = (clone $drafts)->where('creation_key', $key)->first();
            if ($existing) {
                return $existing;
            }
            if ($drafts->count() >= (int) GuestSettings::get(true)['drafts']) {
                throw ValidationException::withMessages(['email' => 'Osiągnięto limit szkiców. Wróć do zapisanej publikacji.']);
            }
            $publicId = (string) Str::ulid();
            DB::table('service_requests')->insert([
                'public_id' => $publicId, 'guest_owner_id' => $current->id, 'guest_terms_version' => GuestSettings::TERMS,
                'creation_key' => $key, 'draft_data' => '{}', 'search_text' => '', 'created_at' => now(), 'updated_at' => now(),
            ]);

            return RequestData::row($publicId);
        }, 3);
        GuestAccess::rememberDraft($request, $owner, 'request:'.$row->id);

        return to_route('jobs.editor', [$row->public_id, 1]);
    }

    public function panel(Request $request, string $id, RequestCustomer $customer): View
    {
        $job = RequestData::row($id);
        self::actor($request, $job, true);

        return $job->guest_verified_at === null
            ? view('guest.job-pending', ['job' => $job, 'draft' => RequestData::decode($job->draft_data)])
            : $customer->show($request, $id);
    }

    public function send(Request $request, string $id): RedirectResponse
    {
        $job = RequestData::row($id);
        $owner = self::actor($request, $job, true);
        $draft = RequestData::decode($job->draft_data);
        abort_unless($job->state === 'draft' && $job->guest_verified_at === null
            && isset($draft['title'], $draft['description'], $draft['category_id'], $draft['budget_mode'], $draft['schedule'], $draft['public_listing']), 409);
        GuestAccess::issue($owner, 'verify', 'request:'.$job->id);

        return to_route('guest.job.panel', $id)->with('notice', 'Sprawdź pocztę i potwierdź adres e-mail.');
    }

    public function correct(Request $request, string $id): RedirectResponse
    {
        $job = RequestData::row($id);
        $previous = self::actor($request, $job, true);
        abort_unless($job->state === 'draft' && $job->guest_verified_at === null, 409);
        $next = GuestAccess::address(GuestForms::email($request));
        if ($previous->id !== $next->id) {
            DB::transaction(function () use ($job, $previous, $next): void {
                $owners = GuestOwner::query()->whereKey([$previous->id, $next->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $current = RequestData::row($job->public_id, lock: true);
                abort_unless($current->guest_owner_id === $previous->id && $current->state === 'draft'
                    && $current->guest_verified_at === null && $owners[$next->id]->isAvailable(), 409);
                abort_if(DB::table('service_requests')->where('guest_owner_id', $next->id)->where('state', 'draft')->count() >= GuestSettings::get(true)['drafts'], 409);
                RequestData::update($current->id, ['guest_owner_id' => $next->id]);
                DB::table('guest_publication_tokens')->where(['guest_owner_id' => $previous->id, 'scope' => 'request:'.$job->id])
                    ->whereNull('closed_at')->update(['closed_at' => now()]);
            }, 3);
            GuestAccess::rememberDraft($request, $next, 'request:'.$job->id);
        }

        return to_route('guest.job.panel', $id)->with('notice', 'Zapisano adres. Wyślij nowy link potwierdzający.');
    }

    public static function actor(Request $request, stdClass $job, bool $allowDraft = false): GuestOwner
    {
        abort_unless($job->guest_owner_id !== null, 404);

        return GuestAccess::actor($request, 'request:'.$job->id, $job->guest_owner_id, $job->guest_verified_at !== null, $allowDraft);
    }
}

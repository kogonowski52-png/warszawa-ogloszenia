<?php

namespace App\Modules\ServiceRequests;

use App\Modules\Catalog\CatalogTree;
use App\Modules\GuestPublications\GuestJobs;
use App\Modules\GuestPublications\GuestSettings;
use App\Modules\Listings\ListingPrice;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use stdClass;

final class RequestEditor
{
    public const EDITABLE = ['draft', 'pending', 'changes', 'rejected', 'active', 'paused'];

    public function __construct(private RequestForms $forms, private CatalogTree $tree) {}

    public function begin(Request $request, string $key): string
    {
        $actor = $request->user();
        $proof = $actor === null ? $this->proof($request, create: true) : null;

        return DB::transaction(static function () use ($key, $actor, $proof): string {
            if ($proof !== null) {
                $known = DB::table('service_requests')->where('guest_digest', $proof)->value('public_id');
                if ($known !== null) {
                    return $known;
                }
            }
            $id = (string) Str::ulid();
            $now = now();
            DB::table('service_requests')->insertOrIgnore(['public_id' => $id, 'owner_id' => $actor?->id, 'guest_digest' => $proof,
                'creation_key' => $key, 'draft_data' => '{}', 'search_text' => '', 'created_at' => $now, 'updated_at' => $now]);
            $known = DB::table('service_requests')->where('creation_key', $key)->first(['public_id', 'guest_digest', 'owner_id']);
            if ($known === null && $proof !== null) {
                $known = DB::table('service_requests')->where('guest_digest', $proof)->first(['public_id', 'guest_digest', 'owner_id']);
            }
            abort_unless($known && $known->owner_id === $actor?->id
                && ($actor || ($known->guest_digest !== null && hash_equals($known->guest_digest, (string) $proof))), 404);

            return $known->public_id;
        }, 3);
    }

    private function proof(Request $request, bool $create = false): ?string
    {
        $key = $request->session()->get('jobs.guest');
        if ($key === null && $create) {
            $key = Str::random(48);
            $request->session()->put('jobs.guest', $key);
        }

        return $key === null ? null : hash('sha256', $key);
    }

    public function draft(Request $request, string $id, bool $lock = false): stdClass
    {
        $job = RequestData::row($id, $lock);
        $actor = $request->user();
        if ($job->owner_id !== null) {
            abort_unless($job->owner_id === $actor?->id, 404);
        } elseif ($job->guest_owner_id !== null) {
            GuestJobs::actor($request, $job, true);
        } else {
            $proof = $this->proof($request);
            abort_unless($proof && $job->guest_digest && hash_equals($job->guest_digest, $proof), 404);
            if ($actor && $lock) {
                RequestData::update($job->id, ['owner_id' => $actor->id, 'guest_digest' => null]);
                $job->owner_id = $actor->id;
            }
        }
        abort_unless(in_array($job->state, self::EDITABLE, true), 409, 'Edycja jest dostępna dla otwartego zlecenia.');

        return $job;
    }

    /** @return array{changed:bool,version:int} */
    public function save(Request $request, string $id, int $step): array
    {
        $version = $request->validate(['version' => ['required', 'integer', 'min:1']])['version'];

        return DB::transaction(function () use ($request, $id, $step, $version): array {
            $job = $this->draft($request, $id, lock: true);
            $current = RequestData::decode($job->draft_data);
            $parameters = $this->validateStep($request, $current, $step);
            if ($step === 2 && $job->guest_owner_id !== null && ! GuestSettings::categoryAllowed((int) $parameters['category_id'], 'requests')) {
                throw ValidationException::withMessages(['category_id' => 'W tej branży publikacja wymaga konta.']);
            }
            if ($step === 1 && (int) ($current['service_group'] ?? 0) !== (int) $parameters['service_group']) {
                $current = Arr::except($current, ['category_id', 'parameters']);
            }
            if ($step === 2 && (int) ($current['category_id'] ?? 0) !== (int) $parameters['category_id']) {
                unset($current['parameters']);
            }
            $details = RequestData::privateContact($job->id);
            $nextDetails = array_replace($details, array_filter(Arr::only($parameters, ['address', 'email', 'phone']), static fn ($value) => $value !== null));
            foreach (Arr::only($parameters, ['address', 'email', 'phone']) as $field => $value) {
                if ($value === null || $value === '') {
                    unset($nextDetails[$field]);
                }
            }
            $next = array_replace($current, Arr::except($parameters, ['address', 'email', 'phone']));
            if ($next == RequestData::decode($job->draft_data) && $nextDetails == $details) {
                return ['changed' => false, 'version' => (int) $job->draft_version];
            }
            abort_unless((int) $job->draft_version === (int) $version, 409, 'Wczytaj najnowszą wersję szkicu przed zmianą.');
            if ($nextDetails != $details) {
                $cipher = Crypt::encryptString(RequestData::json($nextDetails));
                $private = DB::table('request_private_details')->where('request_id', $job->id);
                if ($private->exists()) {
                    $private->increment('contact_version', 1, ['cipher' => $cipher, 'changed_at' => now()]);
                } else {
                    DB::table('request_private_details')->insert(['request_id' => $job->id, 'cipher' => $cipher, 'changed_at' => now()]);
                }
                DB::table('request_contact_permissions')->where('request_id', $job->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
            }
            $nextVersion = $this->touch($job, ['draft_data' => RequestData::json($next)]);

            return ['changed' => true, 'version' => $nextVersion];
        }, 3);
    }

    /** @param array<string,mixed> $patch */
    public function touch(stdClass $job, array $patch = []): int
    {
        $version = (int) $job->draft_version + 1;
        RequestData::update($job->id, $patch + ['draft_version' => $version, 'review_state' => 'editing',
            'state' => $job->published_version === 0 && $job->state === 'pending' ? 'draft' : $job->state]);

        return $version;
    }

    /** @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    private function validateStep(Request $request, array $data, int $step): array
    {
        return match ($step) {
            1 => $request->validate(['service_group' => ['required', 'integer', Rule::in($this->forms->groups()->keys()->all())]]),
            2 => $request->validate(['category_id' => ['required', 'integer', Rule::in(array_intersect($this->forms->categories()->keys()->all(),
                $this->tree->descendants('category', (int) ($data['service_group'] ?? 0))))]]),
            3 => ['parameters' => $this->forms->input((int) ($data['category_id'] ?? 0),
                $request->validate(['parameters' => ['nullable', 'array', 'max:90']])['parameters'] ?? [])],
            4 => $this->description($request),
            6 => $request->validate(['remote_work' => ['required', 'boolean'], 'location_id' => ['nullable', 'required_if:remote_work,0', 'integer',
                Rule::exists('locations', 'id')->where('is_active', true)], 'area_note' => ['nullable', 'string', 'max:150'],
                'address' => ['nullable', 'string', 'max:220']]) + ['location_id' => null, 'address' => null, 'area_note' => null],
            7 => $this->budget($request),
            8 => $this->schedule($request),
            9 => $request->validate(['verified_only' => ['required', 'boolean'], 'public_listing' => ['required', 'boolean'],
                'email' => ['nullable', 'email:rfc', 'max:254'], 'phone' => ['nullable', 'regex:/\A\+?[0-9]{9,15}\z/D']])
                + ['phone' => null, 'email' => null],
            default => abort(404),
        };
    }

    /** @return array<string,mixed> */
    private function description(Request $request): array
    {
        $input = $request->validate(['title' => ['required', 'string', 'min:8', 'max:150'], 'description' => ['required', 'string', 'min:35', 'max:4500']]);
        if (self::containsContact($input['title'].' '.$input['description'])) {
            throw ValidationException::withMessages(['description' => 'W opisie pomiń adresy e-mail i numery telefonów. Wpisz je w osobnym kroku kontaktu.']);
        }

        return $input;
    }

    public static function containsContact(string $value): bool
    {
        return (bool) preg_match('/[\pL\pN._%+-]+@[\pL\pN.-]+\.[\pL]{2,}|(?<!\d)(?:\+?48[ .-]?)?(?:\d[ .-]?){8}\d(?!\d)/u', $value);
    }

    /** @return array<string,mixed> */
    private function budget(Request $request): array
    {
        $values = $request->validate(['budget_mode' => ['required', Rule::in(array_keys(RequestData::PRICES))],
            'budget_from' => ['nullable', 'string', 'max:18'], 'budget_to' => ['nullable', 'string', 'max:18'],
            'budget_visible' => ['required', 'boolean']]);
        $mode = $values['budget_mode'];
        $low = isset($values['budget_from']) ? ListingPrice::parse($values['budget_from']) : null;
        $high = isset($values['budget_to']) ? ListingPrice::parse($values['budget_to']) : null;
        if ($mode === 'max') {
            $high ??= $low;
        }
        if (($mode !== 'quote' && $mode !== 'max' && ($low ?? 0) < 1)
            || (in_array($mode, ['max', 'range'], true) && ($high ?? 0) < 1)
            || ($mode === 'range' && $high < $low)) {
            throw ValidationException::withMessages(['budget_from' => 'Podaj poprawny budżet w PLN i rosnący przedział kwot.']);
        }

        return ['budget_mode' => $mode, 'budget_low' => in_array($mode, ['quote', 'max'], true) ? null : $low,
            'budget_high' => match ($mode) {
                'range', 'max' => $high, 'quote' => null, default => $low
            },
            'budget_visible' => (bool) $values['budget_visible']];
    }

    /** @return array<string,mixed> */
    private function schedule(Request $request): array
    {
        $today = now()->setTimezone(config('portal.display_timezone'))->toDateString();
        $input = $request->validate(['schedule' => ['required', Rule::in(array_keys(RequestData::SCHEDULES))],
            'start_on' => ['nullable', 'required_if:schedule,specific,range', 'date_format:Y-m-d', 'after_or_equal:'.$today],
            'end_on' => ['nullable', 'required_if:schedule,range', 'date_format:Y-m-d', 'after_or_equal:start_on'],
            'duration' => ['nullable', 'string', 'max:90']]);
        $input['start_on'] = in_array($input['schedule'], ['specific', 'range'], true) ? $input['start_on'] ?? null : null;
        $input['end_on'] = $input['schedule'] === 'range' ? $input['end_on'] ?? null : null;

        return $input + ['duration' => null];
    }
}

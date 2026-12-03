<?php

namespace App\Modules\Companies;

use App\Modules\Listings\Listing;
use App\Modules\Listings\ListingDrafts;
use App\Modules\Listings\ListingInput;
use App\Modules\Users\CompanyRegistration;
use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class BusinessController
{
    public function __construct(private CompanyProfiles $profiles, private CompanyEntries $entries, private CompanyImages $images,
        private CompanyTeams $teams, private CompanyMetrics $metrics) {}

    public function index(Request $request): View
    {
        $actor = $request->user();
        $sites = DB::table('company_sites as c')->where('c.owner_id', $actor->id)->orWhereExists(static fn ($q) => $q
            ->from('company_members as m')->selectRaw('1')->whereColumn('m.company_id', 'c.id')->where('m.user_id', $actor->id)->whereNull('m.revoked_at'))
            ->orderBy('c.name')->limit(40)->get()->filter(static fn ($site) => CompanyAccess::permitted($site, $actor, 'access'));
        $registration = $actor->company;

        return view('business.index', compact('sites', 'registration'));
    }

    public function start(Request $request): RedirectResponse
    {
        $actor = $request->user();
        $fields = $actor->company === null ? $request->validate(CompanyRegistration::rules()) : [];

        return to_route('business.wizard', [$this->profiles->start($actor, $fields), 1]);
    }

    public function dashboard(Request $request, string $company): View
    {
        $site = CompanyAccess::site($company, $request->user());
        $capabilities = CompanyAccess::capabilities($site, $request->user());
        $plan = CompanyPlans::active($site->id);
        $changes = DB::table('company_changes')->where('company_id', $site->id)->whereIn('action', ['profile_approve', 'profile_changes', 'profile_suspend', 'profile_restore'])
            ->orderByDesc('id')->limit(5)->get(['action', 'detail', 'created_at']);
        $count = DB::table('company_entries')->where('company_id', $site->id)->whereNull('removed_at')->selectRaw('kind,COUNT(*) AS total')->groupBy('kind')->pluck('total', 'kind');
        $inquiries = in_array('messages', $capabilities, true) ? DB::table('message_threads as t')->join('message_members as m', 'm.thread_id', '=', 't.id')
            ->where(['t.company_site_id' => $site->id, 'm.user_id' => $site->owner_id])->whereNull('t.retiring_at')->sum('m.unread_count') : null;

        return view('business.dashboard', compact('site', 'capabilities', 'plan', 'changes', 'count', 'inquiries'));
    }

    public function wizard(Request $request, string $company, int $step): View
    {
        abort_unless(isset(CompanyProfiles::STEPS[$step]), 404);
        $site = CompanyAccess::site($company, $request->user(), $step === 2 ? 'ownership' : 'profile');
        $capabilities = CompanyAccess::capabilities($site, $request->user());
        $data = CompanyData::decode($site->draft_data);
        $registry = CompanyData::decode($site->registry);
        $topics = CompanyData::categories();
        $locations = CompanyData::locations();
        $files = $step === 6 ? DB::table('company_assets')->where('company_id', $site->id)
            ->whereNull('removed_at')->whereIn('kind', ['logo', 'cover', 'gallery'])->orderBy('position')->get() : collect();
        $counts = $step === 10 ? DB::table('company_entries')->where('company_id', $site->id)->whereNull('removed_at')
            ->selectRaw('kind,COUNT(*) AS total')->groupBy('kind')->pluck('total', 'kind') : collect();

        return view('business.wizard', compact('site', 'capabilities', 'step', 'data', 'registry', 'topics', 'locations', 'files', 'counts'));
    }

    public function save(CompanyProfileRequest $request, string $company, int $step): RedirectResponse
    {
        abort_unless(in_array($step, [1, 2, 3, 4, 5, 7, 9, 10], true), 404);
        $actor = $request->user();
        DB::transaction(function () use ($request, $company, $step, $actor): void {
            $site = CompanyAccess::site($company, $actor, $step === 2 ? 'ownership' : 'profile', lock: true);
            if ($step === 10) {
                $this->profiles->submit($site, $actor);
            } else {
                $this->profiles->update($site, $actor, $step, $request->validated());
            }
        }, 3);

        return to_route('business.wizard', [$company, min(10, $step + 1)])->with('notice',
            $step === 10 ? 'Wizytówka czeka na decyzję moderatora.' : 'Zapisano krok wizytówki.');
    }

    public function entries(Request $request, string $company, string $kind, ?string $entry = null): View
    {
        $capability = CompanyEntries::KINDS[$kind][1];
        $site = CompanyAccess::site($company, $request->user(), $capability);
        $capabilities = CompanyAccess::capabilities($site, $request->user());
        $query = DB::table('company_entries')->where(['company_id' => $site->id, 'kind' => $kind])->whereNull('removed_at');
        $rows = (clone $query)->orderBy('position')->orderBy('id')->simplePaginate(20);
        $edit = $entry === null ? null : $query->where('public_id', $entry)->first();
        abort_if($entry !== null && $edit === null, 404);
        $data = CompanyData::decode($edit->draft_data ?? null);
        $photos = $edit === null ? collect() : DB::table('company_assets')->where('entry_id', $edit->id)->whereNull('removed_at')->orderBy('position')->get();
        $services = DB::table('company_entries')->where(['company_id' => $site->id, 'kind' => 'service'])->whereNull('removed_at')->orderBy('title')->limit(100)->pluck('title', 'public_id');
        $topics = CompanyData::categories();
        $locations = CompanyData::locations();

        return view('business.entries', compact('site', 'capabilities', 'kind', 'rows', 'edit', 'data', 'photos', 'services', 'topics', 'locations'));
    }

    public function saveEntry(Request $request, string $company, string $kind, ?string $entry = null): RedirectResponse
    {
        $actor = $request->user();
        DB::transaction(function () use ($request, $company, $kind, $entry, $actor): void {
            $site = CompanyAccess::site($company, $actor, CompanyEntries::KINDS[$kind][1], lock: true);
            $this->entries->save($site, $actor, $kind, $entry, $this->entries->fields($request, $site, $kind));
        }, 3);

        return to_route('business.entries', [$company, $kind])->with('notice', 'Zapisano pozycję wizytówki.');
    }

    public function removeEntry(Request $request, string $company, string $kind, string $entry): RedirectResponse
    {
        $actor = $request->user();
        DB::transaction(function () use ($company, $kind, $entry, $actor): void {
            $this->entries->remove(CompanyAccess::site($company, $actor, CompanyEntries::KINDS[$kind][1], lock: true), $actor, $kind, $entry);
        }, 3);

        return to_route('business.entries', [$company, $kind])->with('notice', 'Usunięto pozycję ze szkicu.');
    }

    public function upload(Request $request, string $company): RedirectResponse
    {
        $input = $this->imageInput($request, false);
        $actor = $request->user();
        $site = CompanyAccess::site($company, $actor, in_array($input['kind'], ['logo', 'cover'], true) ? 'profile' : 'portfolio');
        $file = $request->file('image');
        abort_unless($file instanceof UploadedFile && $file->isValid(), 422);
        $this->images->store($site, $actor, $file, $input['kind'], $input['target'] ?? null, $input['label'] ?? 'other');

        return back()->with('notice', 'Zdjęcie dodano do szkicu.');
    }

    public function changeAsset(Request $request, string $company, string $asset): RedirectResponse
    {
        $input = $request->validate(['action' => ['required', 'in:remove,arrange'],
            'position' => ['nullable', 'integer', 'between:0,1000'], 'label' => ['nullable', 'in:main,before,after,other']]);
        $actor = $request->user();
        DB::transaction(function () use ($company, $asset, $actor, $input): void {
            $site = CompanyAccess::site($company, $actor, 'access', lock: true);
            $this->images->change($site, $actor, $asset, $input['action'], (int) ($input['position'] ?? 0), $input['label'] ?? 'other');
        }, 3);

        return back()->with('notice', 'Zapisano zmiany zdjęcia.');
    }

    public function image(Request $request, string $company, string $asset, string $size): BinaryFileResponse
    {
        $actor = $request->user();
        $site = CompanyAccess::site($company, $actor);
        $file = DB::table('company_assets')->where(['company_id' => $site->id, 'public_id' => $asset])->whereNull('review_id')->first(['kind']);
        abort_unless($file && CompanyAccess::permitted($site, $actor, in_array($file->kind, ['logo', 'cover'], true) ? 'profile' : 'portfolio'), 404);

        return $this->images->deliver($site, $asset, $size, public: false);
    }

    public function team(Request $request, string $company): View
    {
        $actor = $request->user();
        $site = CompanyAccess::site($company, $actor, 'team');
        $capabilities = CompanyAccess::capabilities($site, $actor);
        $plan = CompanyPlans::active($site->id);
        $members = DB::table('company_members as m')->join('users as u', 'u.id', '=', 'm.user_id')->where('m.company_id', $site->id)
            ->orderByDesc('m.joined_at')->simplePaginate(24, ['m.role', 'm.capabilities', 'm.joined_at', 'm.revoked_at', 'u.name', 'u.public_id']);
        $invites = DB::table('company_invites as i')->join('users as u', 'u.id', '=', 'i.recipient_id')->where('i.company_id', $site->id)
            ->whereIn('i.kind', ['team', 'transfer'])->orderByDesc('i.id')->limit(20)->get(['i.kind', 'i.created_at', 'i.used_at', 'i.expires_at', 'i.revoked_at', 'u.name']);

        return view('business.team', compact('site', 'capabilities', 'plan', 'members', 'invites'));
    }

    public function invite(Request $request, string $company): RedirectResponse
    {
        $input = $request->validate(['kind' => ['required', 'in:team,review,transfer'], 'email' => ['required', 'email:rfc', 'max:254'],
            'role' => ['required_if:kind,team', 'nullable', Rule::in(array_keys(CompanyAccess::ROLES))],
            'limited' => ['nullable', 'boolean'], 'capabilities' => ['nullable', 'list', 'max:'.count(CompanyAccess::CAPABILITIES)],
            'capabilities.*' => ['distinct', Rule::in(array_keys(CompanyAccess::CAPABILITIES))]]);
        $actor = $request->user();
        DB::transaction(function () use ($company, $actor, $input): void {
            $ability = match ($input['kind']) {
                'team' => 'team', 'transfer' => 'ownership', 'review' => 'reviews',
                default => throw new \InvalidArgumentException('Unsupported company invitation'),
            };
            $site = CompanyAccess::site($company, $actor, $ability, lock: true);
            $this->teams->invite($site, $actor, $input['kind'], $input['email'], $input['role'] ?? null,
                ! empty($input['limited']) ? ($input['capabilities'] ?? []) : null);
        }, 3);

        return back()->with('notice', 'Zaproszenie trafiło do kolejki poczty.');
    }

    public function member(Request $request, string $company, string $member): RedirectResponse
    {
        $input = $request->validate(['action' => ['required', 'in:remove,permissions'],
            'role' => ['required_if:action,permissions', 'nullable', Rule::in(array_keys(CompanyAccess::ROLES))],
            'limited' => ['nullable', 'boolean'], 'capabilities' => ['nullable', 'list', 'max:'.count(CompanyAccess::CAPABILITIES)],
            'capabilities.*' => ['distinct', Rule::in(array_keys(CompanyAccess::CAPABILITIES))]]);
        $actor = $request->user();
        DB::transaction(function () use ($company, $member, $actor, $input): void {
            $this->teams->update(CompanyAccess::site($company, $actor, 'team', lock: true), $actor, $member, $input['action'], $input['role'] ?? null,
                ! empty($input['limited']) ? ($input['capabilities'] ?? []) : null);
        }, 3);

        return to_route('business.team', $company)->with('notice', 'Uprawnienia zespołu zostały zapisane.');
    }

    public function reviews(Request $request, string $company): View
    {
        $actor = $request->user();
        $site = CompanyAccess::site($company, $actor, 'reviews');
        $capabilities = CompanyAccess::capabilities($site, $actor);
        $reviews = DB::table('company_reviews as r')->join('users as u', 'u.id', '=', 'r.user_id')
            ->where(['r.company_id' => $site->id, 'r.state' => 'published'])->orderByDesc('r.id')->simplePaginate(15, ['r.*', 'u.name']);
        $invites = DB::table('company_invites as i')->join('users as u', 'u.id', '=', 'i.recipient_id')->where(['i.company_id' => $site->id, 'i.kind' => 'review'])
            ->orderByDesc('i.id')->limit(20)->get(['i.created_at', 'i.used_at', 'i.expires_at', 'i.revoked_at', 'u.name']);

        return view('business.reviews', compact('site', 'capabilities', 'reviews', 'invites'));
    }

    public function answer(Request $request, string $company, string $review): RedirectResponse
    {
        $text = $request->validate(['answer' => ['required', 'string', 'min:5', 'max:1500']])['answer'];
        $actor = $request->user();
        DB::transaction(static function () use ($company, $review, $actor, $text): void {
            app(CompanyReviews::class)->answer(CompanyAccess::site($company, $actor, 'reviews', lock: true), $actor, $review, $text);
        }, 3);

        return to_route('business.reviews', $company)->with('notice', 'Odpowiedź czeka na moderację.');
    }

    public function verification(Request $request, string $company): View
    {
        $site = CompanyAccess::site($company, $request->user(), 'ownership');
        $capabilities = CompanyAccess::capabilities($site, $request->user());
        $requests = DB::table('company_cases')->where('company_id', $site->id)->whereIn('kind', ['verify', 'ownership'])->orderByDesc('id')->limit(30)
            ->get(['public_id', 'state', 'kind', 'requester_id', 'decision', 'owner_note', 'expires_at', 'created_at']);

        return view('business.verification', compact('site', 'capabilities', 'requests'));
    }

    public function submitVerification(Request $request, string $company): RedirectResponse
    {
        $note = $request->validate(['note' => ['required', 'string', 'min:15', 'max:900']])['note'];
        $actor = $request->user();
        DB::transaction(static function () use ($actor, $company, $note): void {
            app(CompanyCases::class)->open(CompanyAccess::site($company, $actor, 'ownership', lock: true), $actor, 'verify', $note);
        });

        return to_route('business.verification', $company)->with('notice', 'Wniosek oczekuje na sprawdzenie.');
    }

    public function dispute(Request $request, string $company, string $case): RedirectResponse
    {
        $note = $request->validate(['note' => ['required', 'string', 'min:15', 'max:900']])['note'];
        $actor = $request->user();
        DB::transaction(static function () use ($company, $case, $actor, $note): void {
            $site = CompanyAccess::site($company, $actor, 'ownership', lock: true);
            $claim = DB::table('company_cases')->where(['company_id' => $site->id, 'public_id' => $case, 'kind' => 'ownership'])
                ->whereIn('state', ['pending', 'details'])->lockForUpdate()->first(['id']);
            abort_unless($claim !== null, 404);
            DB::table('company_cases')->where('id', $claim->id)->update(['owner_note' => $note, 'updated_at' => now()]);
            CompanyData::audit($site->id, $actor, 'case_disputed', ['case' => $case]);
        }, 3);

        return to_route('business.verification', $company)->with('notice', 'Stanowisko trafiło do akt sprawy.');
    }

    public function statistics(Request $request, string $company): View
    {
        $site = CompanyAccess::site($company, $request->user(), 'statistics');
        $capabilities = CompanyAccess::capabilities($site, $request->user());
        $advanced = CompanyPlans::active($site->id)['rules']['analytics'];
        $input = $request->validate(['days' => ['nullable', 'in:7,30,90']]);
        $report = $this->metrics->report($site, $advanced ? (int) ($input['days'] ?? 30) : 30);

        return view('business.statistics', compact('site', 'capabilities', 'report', 'advanced'));
    }

    public function export(Request $request, string $company): StreamedResponse
    {
        $site = CompanyAccess::site($company, $request->user(), 'statistics');
        $advanced = CompanyPlans::active($site->id)['rules']['analytics'];
        $input = $request->validate(['days' => ['nullable', 'in:7,30,90']]);
        abort_unless($advanced, 403);
        $report = $this->metrics->report($site, (int) ($input['days'] ?? 30));

        return response()->streamDownload(static function () use ($report): void {
            $fp = fopen('php://output', 'wb');
            fputcsv($fp, ['Wskaźnik', 'Aktualny okres', 'Poprzedni okres'], ';', escape: '');
            foreach (CompanyMetrics::LABELS as $key => $label) {
                fputcsv($fp, [$label, $report['current'][$key] ?? 0, $report['previous'][$key] ?? 0], ';', escape: '');
            }
            foreach ($report['additional'] as $label => $value) {
                fputcsv($fp, [$label, $value], ';', escape: '');
            }
            fclose($fp);
        }, 'statystyki-firmy.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function listings(Request $request, string $company): View
    {
        $actor = $request->user();
        $site = CompanyAccess::site($company, $actor, 'listings');
        $capabilities = CompanyAccess::capabilities($site, $actor);
        $offers = Listing::query()->where('company_site_id', $site->id)->where('owner_id', $site->owner_id)->orderByDesc('id')->simplePaginate(20);
        $categories = CompanyData::categories();

        return view('business.listings', compact('site', 'capabilities', 'offers', 'categories'));
    }

    public function createListing(Request $request, string $company): RedirectResponse
    {
        $actor = $request->user();
        $data = $request->validate(['key' => ['required', 'uuid'], 'category_id' => ['required', 'integer'], 'kind' => ['required', 'string']]);
        DB::transaction(static function () use ($data, $company, $actor): void {
            $site = CompanyAccess::site($company, $actor, 'listings', lock: true);
            $owner = User::query()->findOrFail($site->owner_id);
            $fields = app(ListingInput::class)->validate(1, $data, [], $owner);
            $offer = app(ListingDrafts::class)->create($owner, $fields, $data['key']);
            $attached = Listing::query()->whereKey($offer->id)->where('company_site_id', $site->id)->exists();
            if (! $attached) {
                abort_unless($offer->wasRecentlyCreated, 409);
                $offer->forceFill(['company_site_id' => $site->id])->save();
            }
            CompanyData::audit($site->id, $actor, 'listing_started', ['offer' => $offer->public_id]);
        }, 3);

        return to_route('business.listings', $company)->with('notice', 'Dodano szkic ogłoszenia.');
    }

    /** @return array<string,mixed> */
    private function imageInput(Request $request, bool $review): array
    {
        return $request->validate(['image' => ['required', 'file', 'max:'.CompanyData::options()['image_kib']], 'rights' => ['accepted', 'required'],
            'kind' => ['required', $review ? 'in:review' : 'in:logo,cover,gallery,entry'], 'target' => ['nullable', 'required_if:kind,entry,review', 'ulid'],
            'label' => ['nullable', 'in:main,before,after,other']]);
    }
}

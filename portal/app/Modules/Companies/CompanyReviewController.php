<?php

namespace App\Modules\Companies;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class CompanyReviewController
{
    public function __construct(private CompanyReviews $reviews, private CompanyCases $cases, private CompanyTeams $teams, private CompanyImages $images) {}

    public function form(Request $request, string $company): View
    {
        $site = CompanyData::published($company);
        abort_if(CompanyAccess::conflict($site->id, $request->user()->id), 403);
        $review = DB::table('company_reviews')->where(['company_id' => $site->id, 'user_id' => $request->user()->id])->first();
        $scores = CompanyData::decode($review->scores ?? null);
        $assets = $review === null ? collect() : DB::table('company_assets')->where('review_id', $review->id)->whereNull('removed_at')->get(['public_id']);
        $history = $review === null ? collect() : DB::table('company_review_history')->where('review_id', $review->id)->orderByDesc('id')->limit(20)->get(['action', 'created_at']);

        return view('companies.review-form', compact('site', 'review', 'scores', 'assets', 'history'));
    }

    public function save(CompanyReviewRequest $request, string $company): RedirectResponse
    {
        $this->reviews->save(CompanyData::published($company), $request->user(), $request->validated());

        return to_route('companies.review', $company)->with('notice', 'Opinia została zapisana i oczekuje na sprawdzenie.');
    }

    public function image(Request $request, string $company, string $asset, string $size): BinaryFileResponse
    {
        $site = CompanyData::published($company);
        abort_unless(DB::table('company_assets')->where(['company_id' => $site->id, 'public_id' => $asset, 'kind' => 'review',
            'uploader_id' => $request->user()->id])->exists(), 404);

        return $this->images->deliver($site, $asset, $size, public: false);
    }

    public function upload(Request $request, string $company): RedirectResponse
    {
        $data = $request->validate(['image' => ['required', 'file', 'max:'.CompanyData::options()['image_kib']], 'rights' => ['required', 'accepted'],
            'review' => ['required', 'ulid']]);
        $file = $request->file('image');
        abort_unless($file instanceof UploadedFile && $file->isValid(), 422);
        $this->images->store(CompanyData::published($company), $request->user(), $file, 'review', $data['review'], 'other');

        return to_route('companies.review', $company)->with('notice', 'Zdjęcie dodano do zgłoszonej opinii.');
    }

    public function deleteImage(Request $request, string $company, string $asset): RedirectResponse
    {
        $actor = $request->user();
        $site = CompanyData::published($company);
        DB::transaction(function () use ($site, $asset, $actor): void {
            DB::table('company_sites')->where('id', $site->id)->lockForUpdate()->first();
            abort_unless(DB::table('company_assets')->where(['company_id' => $site->id, 'public_id' => $asset, 'kind' => 'review', 'uploader_id' => $actor->id])
                ->whereNotNull('review_id')->exists(), 404);
            $this->images->change($site, $actor, $asset, 'remove');
        });

        return to_route('companies.review', $company)->with('notice', 'Usunięto oczekujące zdjęcie.');
    }

    public function reportForm(Request $request, string $company): View
    {
        $site = CompanyData::published($company);
        $input = $request->validate(['kind' => ['nullable', 'in:ownership,profile_report,review_report,review_appeal'], 'review' => ['nullable', 'ulid']]);

        return view('companies.report', compact('site', 'input'));
    }

    public function report(Request $request, string $company): RedirectResponse
    {
        $site = CompanyData::published($company);
        $actor = $request->user();
        $data = $request->validate(['kind' => ['required', 'in:ownership,profile_report,review_report,review_appeal'],
            'review' => ['nullable', 'required_if:kind,review_report,review_appeal', 'ulid'], 'note' => ['required', 'string', 'min:15', 'max:900']]);
        DB::transaction(function () use ($site, $actor, $data): void {
            $locked = DB::table('company_sites')->where('id', $site->id)->lockForUpdate()->first();
            abort_unless($locked !== null && $locked->state === 'published', 404);
            $review = null;
            if (in_array($data['kind'], ['review_report', 'review_appeal'], true)) {
                $review = DB::table('company_reviews')->where(['company_id' => $site->id, 'public_id' => $data['review']])
                    ->when($data['kind'] === 'review_report', static fn ($q) => $q->where('state', 'published'),
                        static fn ($q) => $q->where('user_id', $actor->id)->whereIn('state', ['rejected', 'hidden']))->first(['id']);
                abort_unless($review !== null, 404);
            }
            abort_if($data['kind'] === 'ownership' && $locked->owner_id === $actor->id, 409);
            $this->cases->open($locked, $actor, $data['kind'], $data['note'], $review->id ?? null);
        });

        return to_route('companies.myCases')->with('notice', 'Zgłoszenie jest w kolejce.');
    }

    public function myCases(Request $request): View
    {
        $rows = DB::table('company_cases as c')->join('company_sites as s', 's.id', '=', 'c.company_id')
            ->where('c.requester_id', $request->user()->id)->orderByDesc('c.id')->simplePaginate(20, ['c.kind', 'c.state', 'c.decision', 'c.created_at',
                's.name', 's.slug', 's.public_id', 's.state as company_state']);

        return view('companies.my-cases', compact('rows'));
    }

    public function invite(string $invite): View
    {
        return view('companies.invite', compact('invite'));
    }

    public function accept(Request $request, string $invite): RedirectResponse
    {
        $input = $request->validate(['token' => ['required', 'alpha_num:ascii', 'size:48']]);
        $result = $this->teams->accept($invite, $input['token'], $request->user());

        return match ($result['kind']) {
            'team' => to_route('business.dashboard', $result['site']->public_id),
            'transfer' => to_route('companies.myCases')->with('notice', 'Wniosek przekazano do weryfikacji.'),
            default => to_route('companies.review', $result['site']->public_id),
        };
    }

    public function policy(): View
    {
        return view('companies.review-policy');
    }
}

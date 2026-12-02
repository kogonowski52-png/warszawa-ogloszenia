<?php

namespace App\Modules\Listings;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class ListingReports
{
    public function form(string $publicId): View
    {
        return view('listing.report', ['listing' => Listing::publicCatalog(unlisted: true)->where('public_id', $publicId)->firstOrFail()]);
    }

    public function store(Request $request, string $publicId): RedirectResponse
    {
        $listing = Listing::publicCatalog(unlisted: true)->where('public_id', $publicId)->firstOrFail();
        $fields = $request->validate([
            'reason' => ['required', Rule::in(array_keys(config('listings.reasons')))], 'description' => ['required', 'string', 'min:20', 'max:1500'],
            'contact' => ['nullable', 'email:rfc', 'max:254'], 'website' => ['nullable', 'max:0'], 'belief' => ['accepted'],
        ]);
        $requestId = (string) Str::ulid();
        $secret = Str::random(48);
        $fingerprint = hash_hmac('sha256', implode('|', [(string) $listing->id, now()->toDateString(), $fields['reason'], (string) ($request->user()->id ?? $request->ip())]), (string) config('app.key'));
        $created = DB::table('listing_reports')->insertOrIgnore([
            'public_id' => $requestId, 'listing_id' => $listing->id, 'user_id' => $request->user()?->id,
            'reason' => $fields['reason'], 'description' => $fields['description'], 'status' => 'open',
            'contact_cipher' => empty($fields['contact']) ? null : Crypt::encryptString($fields['contact']),
            'receipt_digest' => hash('sha256', $secret), 'fingerprint' => $fingerprint, 'created_at' => now(), 'updated_at' => now(),
        ]);
        if (! $created) {
            return back()->with('notice', 'Podobne zgłoszenie przyjęto już do rozpatrzenia.');
        }
        $request->session()->put('listing.report.'.$requestId, true);

        return to_route('reports.show', $requestId)->with('notice', 'Przyjęto zgłoszenie. Zapisz identyfikator i kod dostępu.')->with('receipt', $secret);
    }

    public function index(Request $request): View
    {
        $reports = DB::table('listing_reports')->where('user_id', $request->user()->id)->orderByDesc('id')
            ->select('public_id', 'reason', 'status', 'created_at')->simplePaginate(20);

        return view('listing.reports', compact('reports'));
    }

    public function show(Request $request, string $reportId): View
    {
        $report = DB::table('listing_reports')->where('public_id', $reportId)->first();
        abort_unless($report !== null, 404);
        $access = $request->session()->get('listing.report.'.$reportId)
            || ($request->user() && (int) $report->user_id === $request->user()->id);

        return view('listing.report-status', ['report' => $access ? $report : null, 'reportId' => $reportId]);
    }

    public function unlock(Request $request, string $reportId): RedirectResponse
    {
        $code = $request->validate(['code' => ['required', 'string', 'size:48']])['code'];
        $digest = DB::table('listing_reports')->where('public_id', $reportId)->value('receipt_digest');
        abort_unless(is_string($digest) && hash_equals($digest, hash('sha256', $code)), 403);
        $request->session()->put('listing.report.'.$reportId, true);

        return to_route('reports.show', $reportId);
    }

    public function appeal(Request $request, string $reportId): RedirectResponse
    {
        $reason = $request->validate(['appeal' => ['required', 'string', 'min:20', 'max:1000']])['appeal'];
        DB::transaction(static function () use ($request, $reportId, $reason): void {
            $report = DB::table('listing_reports')->where('public_id', $reportId)->lockForUpdate()->first();
            abort_unless($report && ($request->session()->get('listing.report.'.$reportId)
                || ($request->user() && (int) $report->user_id === $request->user()->id)), 403);
            abort_unless(in_array($report->status, ['resolved', 'dismissed'], true) && $report->appeal === null, 409);
            DB::table('listing_reports')->where('id', $report->id)->update(['appeal' => $reason, 'status' => 'appealed', 'updated_at' => now()]);
        });

        return to_route('reports.show', $reportId)->with('notice', 'Przyjęto odwołanie.');
    }
}

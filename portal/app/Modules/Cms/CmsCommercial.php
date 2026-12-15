<?php

namespace App\Modules\Cms;

use App\Modules\Administration\PortalMediaController;
use App\Modules\Advertising\Ads;
use App\Modules\Companies\CompanyAccess;
use App\Modules\Finance\Finance;
use App\Modules\Security\SafeImageEncoder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class CmsCommercial
{
    public function index(Request $request): View
    {
        $actor = Cms::operator($request);
        $advertisers = Ads::advertiserQuery($actor)->whereNotNull('company_id')->orderBy('id')->limit(40)->get()
            ->filter(function ($row) use ($actor): bool {
                $site = DB::table('company_sites')->where(['id' => $row->company_id, 'state' => 'published'])->first();

                return $site && CompanyAccess::permitted($site, $actor, 'ads_manage');
            });
        $briefs = DB::table('ad_sponsored_briefs as b')->join('finance_products as p', 'p.id', '=', 'b.product_id')
            ->whereNotNull('b.created_by')->whereIn('b.advertiser_id', $advertisers->pluck('id'))->orderByDesc('b.id')
            ->simplePaginate(15, ['b.public_id', 'b.subject', 'b.state', 'p.name as package_name']);
        $packages = DB::table('finance_products')->where('kind', 'sponsored_article')->where('sku', 'like', 'cms-sponsored-%')->orderBy('id')->get();

        return view('cms.commercial', compact('advertisers', 'briefs', 'packages'));
    }

    public function create(Request $request): RedirectResponse
    {
        $data = $request->validate(['advertiser' => 'required|integer', 'sku' => 'required|string|max:40', 'subject' => 'required|string|max:140',
            'body' => 'required|string|max:1800', 'preferred' => 'nullable|date_format:Y-m-d\TH:i', 'offset' => 'nullable|in:+01:00,+02:00']);
        $actor = Cms::operator($request);
        $advertiser = Ads::advertiser($actor, (int) $data['advertiser'], 'ads_manage');
        $product = DB::table('finance_products')->where(['sku' => $data['sku'], 'kind' => 'sponsored_article'])->where('sku', 'like', 'cms-sponsored-%')->firstOrFail();
        abort_unless($advertiser->company_id && $advertiser->terms_version === Ads::settings()->terms_version, 403);
        $identifier = (string) Str::ulid();
        DB::table('ad_sponsored_briefs')->insert(['public_id' => $identifier, 'advertiser_id' => $advertiser->id, 'product_id' => $product->id,
            'created_by' => $actor->id, 'subject' => $data['subject'], 'instructions' => $data['body'], 'state' => 'draft',
            'preferred_at' => Cms::at($data['preferred'] ?? null, $data['offset'] ?? null, 'preferred'),
            'material' => Cms::json(['caption' => '']), 'created_at' => now(), 'updated_at' => now()]);

        return to_route('cms.commercial.show', $identifier)->with('notice', 'Zapisano szkic briefu.');
    }

    public function show(Request $request, string $identifier): View
    {
        $actor = Cms::operator($request);
        $brief = CmsSponsored::brief($identifier, $actor);
        $product = DB::table('finance_products')->where('id', $brief->product_id)->firstOrFail();
        $photos = DB::table('cms_sponsor_media as a')->join('portal_media as m', 'm.id', '=', 'a.media_id')
            ->where('a.brief_id', $brief->id)->get(['m.public_id', 'm.label', 'm.alt_text']);
        $order = $brief->order_id ? DB::table('finance_orders')->where('id', $brief->order_id)->first(['public_id', 'status']) : null;
        $published = $brief->entry_id ? CmsRead::publications()->where('p.entry_id', $brief->entry_id)->first() : null;
        $report = $brief->entry_id ? DB::table('cms_events')->where('entry_id', $brief->entry_id)->whereIn('action', ['workflow.publish', 'workflow.cron', 'workflow.pause', 'workflow.archive'])
            ->orderByDesc('id')->limit(12)->get(['action', 'created_at']) : collect();
        $buy = $product->state === 'active' && $order === null && in_array($brief->state, ['review', 'approved'], true) && Ads::sales();

        return view('cms.brief', compact('brief', 'product', 'photos', 'order', 'published', 'report', 'buy'));
    }

    public function upload(Request $request, string $identifier, PortalMediaController $library, SafeImageEncoder $encoder): RedirectResponse
    {
        $actor = Cms::operator($request);
        $brief = CmsSponsored::brief($identifier, $actor, 'ads_manage');
        $fields = $request->validate(['image' => 'required|file|max:6144', 'label' => 'required|string|max:120', 'alt_text' => 'required|string|max:160',
            'licence' => 'required|string|max:250', 'credit' => 'nullable|string|max:150']);
        abort_unless($brief->state === 'draft', 409);
        $library->storeImage($actor, $fields['image'], $fields + ['kind' => 'image'], $encoder, static function (int $media) use ($actor, $identifier): void {
            $current = CmsSponsored::brief($identifier, $actor, 'ads_manage', true);
            abort_unless($current->state === 'draft', 409);
            $options = Finance::decode(DB::table('finance_products')->where('id', $current->product_id)->value('delivery'));
            if (DB::table('cms_sponsor_media')->where('brief_id', $current->id)->count() >= (int) ($options['photos'] ?? 4)) {
                throw ValidationException::withMessages(['image' => 'Limit zdjęć w pakiecie został wykorzystany.']);
            }
            DB::table('cms_sponsor_media')->insert(['brief_id' => $current->id, 'media_id' => $media]);
        });

        return to_route('cms.commercial.show', $identifier)->with('notice', 'Zapisano zdjęcie do briefu.');
    }

    public function photo(Request $request, string $identifier, string $asset, PortalMediaController $library): BinaryFileResponse
    {
        $brief = CmsSponsored::brief($identifier, Cms::operator($request));
        abort_unless(DB::table('cms_sponsor_media as l')->join('portal_media as m', 'm.id', '=', 'l.media_id')
            ->where(['l.brief_id' => $brief->id, 'm.public_id' => $asset])->exists(), 404);

        return $library->privateFile($asset, 320);
    }

    public function submit(Request $request, string $identifier): RedirectResponse
    {
        $fields = $request->validate(['campaign' => 'nullable|ulid', 'terms' => 'accepted']);
        $actor = Cms::operator($request);
        DB::transaction(function () use ($identifier, $fields, $actor): void {
            $brief = CmsSponsored::brief($identifier, $actor, 'ads_manage', true);
            abort_unless($brief->state === 'draft', 409);
            $options = Finance::decode(DB::table('finance_products')->where('id', $brief->product_id)->value('delivery'));
            $campaign = isset($fields['campaign']) ? Ads::campaign($actor, $fields['campaign'], 'ads_manage') : null;
            if (($options['banner'] ?? false) && (! $campaign || (int) $campaign->advertiser_id !== (int) $brief->advertiser_id)) {
                throw ValidationException::withMessages(['campaign' => 'Wskaż przygotowaną kampanię banerową tego reklamodawcy.']);
            }
            DB::table('ad_sponsored_briefs')->where('id', $brief->id)->update(['state' => 'review', 'campaign_id' => $campaign?->id,
                'material' => Cms::json(['terms' => $options['terms'] ?? 'cms-15', 'accepted_at' => now()->toIso8601String()]), 'updated_at' => now()]);
            Ads::audit('sponsored.review', $campaign?->id, $actor->id, ['brief' => $brief->public_id]);
        }, 3);

        return to_route('cms.commercial.show', $identifier)->with('notice', 'Przekazano brief do weryfikacji.');
    }

    public function moderate(Request $request): View
    {
        $briefs = DB::table('ad_sponsored_briefs as b')->join('ad_advertisers as a', 'a.id', '=', 'b.advertiser_id')
            ->leftJoin('cms_entries as e', 'e.id', '=', 'b.entry_id')->whereNotNull('b.created_by')->latest('b.id')
            ->simplePaginate(20, ['b.*', 'a.public_name as sponsor', 'e.public_id as material_id']);
        $packages = DB::table('finance_products')->where('kind', 'sponsored_article')->where('sku', 'like', 'cms-sponsored-%')->get();

        return view('cms.admin.sponsorship', compact('briefs', 'packages'));
    }

    public function editorial(Request $request, string $identifier, CmsWorkflow $workflow): RedirectResponse
    {
        $actor = Cms::operator($request);
        $data = $request->validate(['action' => 'required|in:approve,reject', 'reason' => 'required|string|max:220']);
        $entry = DB::transaction(function () use ($data, $identifier, $workflow, $actor): ?string {
            $brief = DB::table('ad_sponsored_briefs')->where('public_id', $identifier)->whereNotNull('created_by')->lockForUpdate()->firstOrFail();
            abort_unless(in_array($brief->state, ['review', 'approved'], true), 409);
            if ($data['action'] === 'reject') {
                DB::table('ad_sponsored_briefs')->where('id', $brief->id)->update(['state' => 'rejected', 'decided_at' => now(), 'updated_at' => now()]);
                Ads::audit('sponsored.rejected', $brief->campaign_id, $actor->id, ['brief' => $identifier, 'reason' => $data['reason']]);

                return null;
            }
            if ($brief->entry_id) {
                return DB::table('cms_entries')->where('id', $brief->entry_id)->value('public_id');
            }
            $media = DB::table('cms_sponsor_media as a')->join('portal_media as m', 'm.id', '=', 'a.media_id')->where('a.brief_id', $brief->id)
                ->whereNull('m.removed_at')->orderBy('m.id')->pluck('m.public_id')->all();
            $blocks = [['type' => 'paragraph', 'text' => $brief->instructions]];
            if ($media !== []) {
                $blocks[] = ['type' => 'gallery', 'media' => array_slice($media, 0, 12)];
            }
            $row = $workflow->create($actor, 'sponsored', ['title' => $brief->subject, 'lead' => mb_substr($brief->instructions, 0, 500), 'blocks' => $blocks,
                'cover' => $media[0] ?? null], ['origin' => 'sponsored', 'reference' => $identifier]);
            DB::table('ad_sponsored_briefs')->where('id', $brief->id)->update(['state' => 'approved', 'entry_id' => $row->id, 'editor_id' => $actor->id,
                'decided_at' => now(), 'updated_at' => now()]);
            Ads::audit('sponsored.approved', $brief->campaign_id, $actor->id, ['brief' => $identifier, 'reason' => $data['reason']]);

            return $row->public_id;
        }, 3);

        return $entry ? to_route('admin.cms.edit', $entry)->with('notice', 'Zapisano szkic materiału sponsorowanego.')
            : to_route('admin.cms.sponsorship')->with('notice', 'Zapisano decyzję o briefie.');
    }

    public function package(Request $request, string $identifier): RedirectResponse
    {
        $values = $request->validate(['days' => 'required|integer|between:1,365', 'photos' => 'required|integer|between:1,16',
            'featured_days' => 'required|integer|between:0,365', 'places' => 'required|integer|between:1,20', 'banner' => 'required|boolean',
            'terms' => 'required|string|max:40', 'state' => 'required|in:draft,active']);
        $options = ['photos' => (int) $values['photos'], 'featured_days' => (int) $values['featured_days'], 'places' => (int) $values['places'],
            'banner' => (bool) $values['banner'], 'terms' => $values['terms']];
        abort_unless(CmsSponsored::valid($options, (int) $values['days']), 422);
        abort_if($values['state'] === 'active' && ! Ads::sales(), 422, 'Aktywacja pakietu wymaga kontrolowanego trybu sprzedaży.');
        DB::transaction(function () use ($options, $values, $identifier, $request): void {
            $query = DB::table('finance_products')->where(['public_id' => $identifier, 'kind' => 'sponsored_article'])->where('sku', 'like', 'cms-sponsored-%');
            $current = (clone $query)->lockForUpdate()->firstOrFail();
            $query->update(['delivery' => Finance::json($options), 'period_days' => $values['days'], 'state' => $values['state'], 'version' => $current->version + 1]);
            Cms::audit('sponsored.package', actor: Cms::operator($request), detail: $current->sku);
        }, 3);

        return to_route('admin.cms.sponsorship')->with('notice', 'Zapisano wersję warunków pakietu.');
    }
}

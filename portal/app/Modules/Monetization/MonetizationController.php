<?php

namespace App\Modules\Monetization;

use App\Modules\Companies\CompanyAccess;
use App\Modules\Companies\CompanyPlans;
use App\Modules\Finance\Finance;
use App\Modules\Listings\Listing;
use App\Modules\Listings\ListingLifecycle;
use App\Modules\Listings\ListingLocks;
use App\Modules\Users\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use stdClass;

final class MonetizationController
{
    public const GROUPS = [
        'publikacja' => ['Publikacja i odnowienie', ['publication', 'renewal']],
        'promowanie' => ['Promowanie ogłoszeń', ['listing_promo']],
        'pakiety' => ['Pakiety ogłoszeń i zestawy', ['listing_package', 'bundle', 'photo_package']],
        'abonamenty' => ['Abonamenty i wizytówki firm', ['subscription', 'company']],
        'firmy' => ['Promowanie firm', ['company_promo']],
        'zlecenia' => ['Giełda zleceń i pakiety kontaktów', ['leads']],
    ];

    public function prices(Request $request): View
    {
        $mode = Finance::mode();
        $available = Finance::seller($mode) !== null;
        $section = $request->query('sekcja', 'publikacja');
        abort_unless(is_string($section) && isset(self::GROUPS[$section]), 404);
        $sku = $request->validate(['produkt' => ['nullable', 'regex:/\A[a-z0-9_-]{1,40}\z/D']])['produkt'] ?? null;
        $products = DB::table('finance_products')->whereIn('kind', self::GROUPS[$section][1])
            ->where('state', 'active')->when($sku, fn ($q) => $q->where('sku', $sku))->orderBy('id')->simplePaginate(12)->withQueryString();
        $prices = DB::table('finance_prices as p')->join('finance_tax_rates as t', 'p.tax_id', '=', 't.id')
            ->whereIn('p.product_id', array_column($products->items(), 'id'))->where('p.starts_at', '<=', now())->where('t.effective_at', '<=', now())
            ->whereNull('p.category_id')->whereNull('p.account_type')->whereNull('p.company_tier')
            ->where(fn ($q) => $q->whereNull('p.ends_at')->orWhere('p.ends_at', '>', now()))
            ->orderByDesc('p.starts_at')->orderByDesc('p.id')->get(['p.product_id', 'p.gross', 't.basis_points', 't.code', 't.exemption'])
            ->unique('product_id')->keyBy('product_id');
        $tiers = DB::table('company_tiers')->orderByRaw("FIELD(code, 'free','premium','business','pro')")->get();
        $categories = DB::table('categories')->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $paidCategories = DB::table('category_listing_rules as r')->join('categories as c', 'c.id', '=', 'r.category_id')
            ->where('c.is_active', true)->whereRaw("GREATEST(COALESCE(JSON_EXTRACT(r.policy,'$.fee_grosze')+0,0),
                COALESCE(JSON_EXTRACT(r.policy,'$.renewal_fee_grosze')+0,0)) > 0")->orderBy('c.name')->limit(30)->pluck('c.name');
        $listings = $sites = $services = collect();
        if ($request->user()) {
            $actor = $request->user();
            $listings = Listing::query()->where('owner_id', $actor->id)->whereIn('status',
                ['draft', 'awaiting_payment', 'needs_changes', 'expired', 'published', 'awaiting_moderation', 'approved'])
                ->latest('id')->limit(80)->get(['public_id', 'title', 'draft_data', 'status', 'publication_intent']);
            $sites = DB::table('company_sites as c')->where(fn ($q) => $q->where('owner_id', $actor->id)
                ->orWhereExists(fn ($q) => $q->from('company_members')->selectRaw('1')->whereColumn('company_id', 'c.id')
                    ->where('user_id', $actor->id)->whereNull('revoked_at')))
                ->where('state', '<>', 'suspended')->limit(30)->get()
                ->filter(fn (stdClass $site): bool => CompanyAccess::permitted($site, $actor, 'billing_purchase'));
            $services = DB::table('company_entries')->whereIn('company_id', $sites->pluck('id'))->where('kind', 'service')
                ->whereNotNull('public_data')->whereNull('removed_at')->orderBy('title')->limit(80)->get(['company_id', 'public_id', 'title']);
        }
        $target = $request->query('cel') ?? $request->query('ogloszenie');

        return view('monetization.prices', compact('section', 'products', 'prices', 'available', 'mode', 'tiers',
            'categories', 'paidCategories', 'listings', 'sites', 'services', 'target') + ['groups' => self::GROUPS]);
    }

    public function wallet(Request $request): View
    {
        $owner = $request->user()->id;
        $wallet = DB::table('mon_credits as cr')->leftJoin('categories as c', 'c.id', '=', 'cr.category_id')
            ->leftJoin('company_sites as s', 's.id', '=', 'cr.company_id')->where('cr.authority_id', $owner)
            ->orderByDesc('cr.id')->simplePaginate(12, ['cr.*', 'c.name as category', 's.name as company'], 'pakiety');
        $uses = DB::table('mon_credit_uses as u')->join('mon_credits as c', 'c.id', '=', 'u.credit_id')
            ->leftJoin('listings as l', 'l.id', '=', 'u.listing_id')->leftJoin('company_sites as s', 's.id', '=', 'u.company_id')
            ->where('c.authority_id', $owner)->latest('u.id')->simplePaginate(10, ['u.kind', 'u.created_at', 'l.title', 's.name'], 'historia');
        $promos = DB::table('mon_promotions as p')->leftJoin('listings as l', 'l.id', '=', 'p.listing_id')
            ->leftJoin('company_sites as s', 's.id', '=', 'p.company_id')->where('p.authority_id', $owner)
            ->leftJoin('finance_items as i', 'i.id', '=', 'p.finance_item_id')
            ->latest('p.id')->simplePaginate(10, ['p.*', 'l.title', 's.name', 'i.gross as promo_cost'], 'promocje');
        $metrics = DB::table('mon_promotion_daily')->whereIn('promotion_id', array_column($promos->items(), 'id'))->groupBy('promotion_id')
            ->selectRaw('promotion_id,SUM(impressions) AS impressions,SUM(clicks) AS clicks,SUM(favorites) AS favorites,SUM(contacts) AS contacts,
                SUM(visitors) AS visitors, SUM(views) AS views, SUM(threads) AS threads,
                SUM(CASE WHEN day >= CURRENT_DATE - INTERVAL 6 DAY THEN impressions ELSE 0 END) AS impressions_week,
                SUM(CASE WHEN day >= CURRENT_DATE - INTERVAL 13 DAY AND day < CURRENT_DATE - INTERVAL 6 DAY THEN impressions ELSE 0 END) AS impressions_previous')->get()->keyBy('promotion_id');
        $orders = DB::table('finance_orders as o')->where('o.user_id', $owner)->where('o.mode', Finance::mode())
            ->whereIn('o.status', ['pending', 'verifying'])->where('o.expires_at', '>', now())
            ->whereExists(fn ($q) => $q->from('finance_items as i')->selectRaw('1')->whereColumn('i.order_id', 'o.id')
                ->whereIn('i.delivery->delivery_type', ['listing_promo', 'company_promo']))
            ->latest('o.id')->limit(10)->get(['o.public_id', 'o.number']);
        $referrals = Monetization::settings()['referral_enabled'];
        $code = $referrals ? DB::table('mon_referral_codes')->where('authority_id', $owner)->value('code') : null;
        $results = $referrals ? DB::table('mon_referrals')->where('authority_id', $owner)->whereNotNull('rewarded_at')->whereNull('revoked_at')->count() : 0;

        return view('monetization.wallet', compact('wallet', 'uses', 'promos', 'metrics', 'orders', 'referrals', 'code', 'results'));
    }

    public function company(Request $request, string $company): View
    {
        $site = CompanyAccess::site($company, $request->user(), 'billing_read');
        $plan = CompanyPlans::active($site->id);
        $terms = DB::table('company_grants')->where('company_id', $site->id)->latest('starts_at')->latest('id')->simplePaginate(12);
        $preferences = DB::table('mon_subscription_preferences')->where(['company_id' => $site->id, 'authority_id' => $site->owner_id])->first();
        $owner = (int) $site->owner_id === $request->user()->id;
        $canPurchase = CompanyAccess::permitted($site, $request->user(), 'billing_purchase');
        $trial = $owner && Monetization::settings()['trial_enabled'] && $site->state === 'published'
            && $site->verified_until && $site->verified_until > now()->toDateTimeString()
            && ! DB::table('mon_trials')->where('company_id', $site->id)->orWhere('authority_id', $site->owner_id)->exists();
        $usage = DB::table('company_entries')->where('company_id', $site->id)->whereNull('removed_at')->groupBy('kind')
            ->selectRaw('kind, COUNT(*) AS used')->pluck('used', 'kind');
        $usage['listings'] = Listing::query()->where('company_site_id', $site->id)->where('owner_id', $site->owner_id)
            ->whereIn('status', Listing::ACTIVE)->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->count();
        $usage['team'] = DB::table('company_members')->where('company_id', $site->id)->whereNull('revoked_at')->count();
        $credits = DB::table('lead_grants')->where(['company_id' => $site->id, 'authority_id' => $site->owner_id])
            ->where('starts_at', '<=', now())->where('expires_at', '>', now())->groupBy('kind')
            ->selectRaw('kind, SUM(available) AS balance')->pluck('balance', 'kind');
        $promoCredits = Credits::wallet($site->owner_id, 'company_promo')->where('company_id', $site->id)->exists();

        return view('monetization.company', compact('site', 'plan', 'terms', 'preferences', 'owner', 'canPurchase', 'trial', 'usage', 'credits', 'promoCredits'));
    }

    public function cancel(Request $request, string $company): RedirectResponse
    {
        Subscriptions::cancel(CompanyAccess::site($company, $request->user(), 'billing_read'), $request->user());

        return back()->with('notice', 'Wyłączono przypomnienia o odnowieniu abonamentu.');
    }

    public function trial(Request $request, string $company): RedirectResponse
    {
        $request->validate(['consent' => 'accepted']);
        Subscriptions::trial(CompanyAccess::site($company, $request->user(), 'billing_read'), $request->user());

        return back()->with('notice', 'Okres próbny Premium jest aktywny.');
    }

    public function useListingCredit(Request $request, string $listing): RedirectResponse
    {
        $kind = $request->validate(['kind' => 'required|in:photos,listing_promo'])['kind'];
        $row = Listing::query()->where('public_id', $listing)->where('owner_id', $request->user()->id)->firstOrFail();
        ListingLocks::change($row, $request->user(), function (Listing $target, User $owner) use ($kind): void {
            if ($kind === 'photos' && ! in_array($target->status, Listing::EDITABLE, true)) {
                Finance::fail('Wybierz ogłoszenie dostępne do edycji.');
            }
            if ($kind === 'listing_promo') {
                Promotions::requireEligible($target, null, $owner->id);
            }
            if ($kind === 'photos' && Credits::extraPhotos($target)) {
                Finance::fail('To ogłoszenie korzysta już z dodatkowego limitu zdjęć.');
            }
            $credit = Credits::eligible($target, $owner->id, $kind, true)->first();
            if (! $credit) {
                Finance::fail('Brak dostępnej jednostki tego pakietu.');
            }
            $use = Credits::consume($credit, $owner->id, $target->id, Credits::company($target, $owner->id));
            if ($kind === 'listing_promo') {
                $data = Finance::decode($credit->options);
                Promotions::create('credit:'.$use, $owner->id, $target, null, $data['variant'], $data['hours'], null, use: $use);
            }
        });

        return back()->with('notice', 'Użyto jednostki z pakietu.');
    }

    public function publishCompanyListing(Request $request, string $company, string $listing): RedirectResponse
    {
        app(ListingLifecycle::class)->publishForCompany($company, $listing, $request->user());

        return back()->with('notice', 'Opublikowano zatwierdzone ogłoszenie firmy.');
    }

    public function useCompanyCredit(Request $request, string $company): RedirectResponse
    {
        DB::transaction(function () use ($request, $company): void {
            $site = CompanyAccess::site($company, $request->user(), 'billing_purchase', lock: true);
            Promotions::requireEligible(null, $site, $site->owner_id);
            $credit = Credits::wallet($site->owner_id, 'company_promo')->where('company_id', $site->id)
                ->orderBy('expires_at')->orderBy('id')->lockForUpdate()->first();
            if (! $credit) {
                Finance::fail('Brak dostępnej promocji firmowej w pakiecie.');
            }
            $use = Credits::consume($credit, $request->user()->id, null, $site->id);
            $data = Finance::decode($credit->options);
            Promotions::create('credit:'.$use, $site->owner_id, null, $site, $data['variant'], $data['hours'], null, use: $use);
        }, 3);

        return back()->with('notice', 'Użyto jednostki promocji firmowej.');
    }

    public function referral(Request $request): RedirectResponse
    {
        $data = $request->validate(['consent' => 'accepted', 'code' => 'nullable|ulid']);
        if (isset($data['code'])) {
            Referrals::accept($request->user(), strtoupper($data['code']));
        } else {
            Referrals::code($request->user());
        }

        return back()->with('notice', 'Zapisano wybór w programie poleceń.');
    }
}

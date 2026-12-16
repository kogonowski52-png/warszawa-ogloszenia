<?php

namespace App\Modules\Advertising\AdSense;

use App\Modules\Advertising\AdDelivery;
use App\Modules\Advertising\Ads;
use App\Modules\Cms\Cms;
use App\Modules\Cms\CmsRead;
use App\Modules\Companies\CompanyData;
use App\Modules\Companies\CompanyPlans;
use App\Modules\Finance\Finance;
use App\Modules\Listings\Listing;
use App\Modules\ServiceRequests\RequestData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class Policy
{
    public const DETAIL = ['listing' => 'listing', 'companies.show' => 'company', 'jobs.show' => 'job', 'cms.show' => 'cms'];

    public static function document(Request $request): bool
    {
        return $request->isMethod('GET') && ! $request->hasAny(['edycja', 'podglad', 'mapa', 'map', 'q'])
            && ! $request->expectsJson();
    }

    /** @param list<int> $lineage */
    public static function category(array $lineage, bool $submitted): bool
    {
        if ($lineage === []) {
            return ! $submitted;
        }
        $decisions = DB::table('adsense_categories')->whereIn('category_id', $lineage)->pluck('allowed');

        return $decisions->isNotEmpty() && ! $decisions->contains(fn (mixed $value): bool => ! (bool) $value);
    }

    /** @return array{id:int,category:int,revision:string}|null */
    public static function revision(string $type, string $publicId): ?array
    {
        if ($type === 'cms') {
            $item = CmsRead::publications()->where('e.public_id', $publicId)->where('p.ads_allowed', true)->first();
            if (! $item || ! $item->catalog_category_id || ! empty(Cms::settings()['comments'])) {
                return null;
            }

            return ['id' => (int) $item->entry_id, 'category' => (int) $item->catalog_category_id,
                'revision' => hash('sha256', Finance::json([$item->revision_id, $item->content_digest, $item->catalog_category_id]))];
        }
        if ($type === 'listing') {
            $row = Listing::publicCatalog()->withoutEagerLoads()->where('public_id', $publicId)
                ->where('moderation_status', 'approved')->where('status', 'published')
                ->first(['id', 'category_id', 'location_id', 'slug', 'kind', 'title', 'description', 'parameters', 'product_condition',
                    'price_mode', 'price_grosze', 'price_to_grosze', 'cover_image_id', 'published_at']);
            if (! $row) {
                return null;
            }
            $images = DB::table('listing_images')->where('listing_id', $row->id)->whereNull('deleted_at')->orderBy('id')->pluck('digest');
            $edition = DB::table('listing_publications')->where('listing_id', $row->id)->orderByDesc('id')->value('revision_id');
            $revision = DB::table('listing_events')->where('listing_id', $row->id)
                ->whereIn('action', ['admin.category', 'admin.location', 'admin.review'])->latest('id')->value('id');
            $row = $row->getAttributes() + ['images' => $images->all(), 'edition' => $edition];
            if ($revision !== null) {
                $row['administrative_revision'] = $revision;
            }
        } else {
            $subject = match ($type) {
                'company' => CompanyData::publicQuery()->where('c.public_id', $publicId)->where('c.published_version', '>', 0)
                    ->first(['c.id', 'c.category_id', 'c.published_version', 'c.public_data']),
                'job' => RequestData::publicQuery()->where('j.public_id', $publicId)->where('j.state', 'active')->where('j.published_version', '>', 0)
                    ->first(['j.id', 'j.category_id', 'j.published_version', 'j.public_data']),
                default => null,
            };
            if (! $subject || $subject->public_data === null
                || ($type === 'company' && CompanyPlans::active((int) $subject->id)['rules']['hide_ads'])) {
                return null;
            }
            $row = (array) $subject;
        }

        return ['id' => (int) $row['id'], 'category' => (int) $row['category_id'], 'revision' => hash('sha256', Finance::json($row))];
    }

    public static function allowed(string $route, ?string $publicId, array $context): bool
    {
        if (! DB::table('adsense_routes')->where(['route' => $route, 'enabled' => true])->exists()) {
            return false;
        }
        if ($type = self::DETAIL[$route] ?? null) {
            $subject = $publicId !== null ? self::revision($type, $publicId) : null;

            $target = $subject !== null ? AdDelivery::context(['category' => $subject['category']]) : null;

            return $subject !== null && $target !== null && $target['allowed'] && self::category($target['categories'], true)
                && DB::table('adsense_reviews')->where([
                    'resource_type' => $type, 'resource_id' => $subject['id'],
                    'revision' => $subject['revision'], 'approved' => true,
                ])->exists();
        }
        $target = AdDelivery::context($context);

        return $target['allowed'] && self::category($target['categories'], isset($context['category']));
    }

    public static function subject(Request $request, string $route): ?string
    {
        $value = match ($route) {
            'listing' => $request->route('publicId'),
            'companies.show' => $request->route('company'),
            'jobs.show' => $request->route('slug'),
            'cms.show' => $request->attributes->get('cms.presentation')?->public_id,
            default => null,
        };

        return is_string($value) ? substr($value, -26) : null;
    }

    public static function publicUrl(string $type, string $publicId): ?string
    {
        return match ($type) {
            'listing' => Listing::publicCatalog()->withoutEagerLoads()->where('public_id', $publicId)->first()?->url(),
            'company' => ($row = CompanyData::publicQuery()->where('c.public_id', $publicId)->first()) ? CompanyData::url($row) : null,
            'job' => ($row = RequestData::publicQuery()->where('j.public_id', $publicId)->first(['j.*'])) ? RequestData::url($row) : null,
            'cms' => ($row = CmsRead::publications()->where('e.public_id', $publicId)->first()) ? CmsRead::url($row) : null,
            default => null,
        };
    }

    public static function review(string $type, string $publicId, string $revision, bool $approved): void
    {
        $subject = self::revision($type, $publicId);
        if (! $subject || ! hash_equals($subject['revision'], $revision)) {
            Ads::fail('Wersja publiczna uległa zmianie. Otwórz aktualną treść i ponów decyzję.', 'public_id');
        }
        DB::table('adsense_reviews')->updateOrInsert(
            ['resource_type' => $type, 'resource_id' => $subject['id']],
            ['revision' => $revision, 'approved' => $approved, 'updated_at' => now()],
        );
    }

    public static function paidReservation(int $placement): bool
    {
        return DB::table('ad_booking_slots as s')->join('ad_bookings as b', 'b.id', '=', 's.booking_id')
            ->join('finance_orders as o', 'b.order_id', '=', 'o.id')
            ->where('s.placement_id', $placement)->where('b.state', 'confirmed')
            ->where('b.starts_at', '<=', now())->where('b.ends_at', '>', now())
            ->whereNotNull('o.paid_at')->whereIn('o.status', ['paid', 'fulfilled', 'partially_refunded'])
            ->exists();
    }
}

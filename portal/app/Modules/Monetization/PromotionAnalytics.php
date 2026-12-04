<?php

namespace App\Modules\Monetization;

use App\Modules\Companies\CompanyData;
use App\Modules\Finance\Reports;
use App\Modules\Listings\Listing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use stdClass;

final class PromotionAnalytics
{
    public static function url(stdClass $promo): string
    {
        return route('monetization.promotion.click', [$promo->public_id, $promo->surface]);
    }

    public static function impression(stdClass $promo): string
    {
        return url(URL::temporarySignedRoute('monetization.promotion.impression', now()->addHours(2), [$promo->public_id, $promo->surface], absolute: false));
    }

    public function view(Request $request, string $id, string $surface): Response
    {
        $row = $this->promotion($id, $surface);
        if ($row && Promotions::target($row)) {
            self::record($request, $row->id, $surface, 'impressions');
        }

        return response()->noContent();
    }

    public function click(Request $request, string $id, string $surface): RedirectResponse
    {
        $row = $this->promotion($id, $surface, false);
        $target = $row ? Promotions::target($row) : null;
        abort_unless($target && in_array($surface, Promotions::surfaces($row->variant), true), 404);
        if ($this->promotion($id, $surface)) {
            self::record($request, $row->id, $surface, 'clicks');
            self::record($request, $row->id, 'all', 'visitors');
            if ($this->allows($request)) {
                $request->session()->put('monetization.attribution', [$row->id, $row->listing_id, $row->company_id, $surface, now()->timestamp]);
            }
        }

        $entry = $row->entry_id ? DB::table('company_entries')->where('id', $row->entry_id)->value('public_id') : null;
        $destination = $target instanceof Listing ? $target->url() : ($entry
            ? route('companies.detail', [CompanyData::slug($target), $entry]) : CompanyData::url($target));

        return redirect()->to($destination)->header('Cache-Control', 'private, no-store');
    }

    private function promotion(string $id, string $surface, bool $visible = true): ?stdClass
    {
        return DB::table('mon_promotions as p')->where('p.public_id', $id)->when($visible, fn ($query) => $query
            ->join('mon_promotion_slots as s', 's.promotion_id', '=', 'p.id')->where('s.surface', $surface)
            ->where('p.state', 'running')->where('p.starts_at', '<=', now())->where('p.ends_at', '>', now()))
            ->first(['p.*']);
    }

    public static function attribute(Request $request, string $kind, ?int $listing = null, ?int $company = null): void
    {
        $attribution = $request->session()->get('monetization.attribution');
        if (! $attribution || now()->timestamp - $attribution[4] > 1800) {
            return;
        }
        if (($listing && (int) $attribution[1] === $listing) || ($company && (int) $attribution[2] === $company)) {
            self::record($request, (int) $attribution[0], $attribution[3], $kind);
        }
    }

    private function allows(Request $request): bool
    {
        return Monetization::settings()['analytics'] && $request->hasSession()
            && $request->header('DNT') !== '1' && $request->header('Sec-GPC') !== '1'
            && ! preg_match('/bot|crawler|spider|preview/i', (string) $request->userAgent());
    }

    private static function record(Request $request, int $id, string $surface, string $kind): void
    {
        if (! (new self)->allows($request)) {
            return;
        }
        $day = Reports::localDate(now()->toDateTimeString());
        $visitor = hash_hmac('sha256', $day.':'.$request->session()->getId(), (string) config('app.key'));
        DB::transaction(static function () use ($id, $day, $surface, $kind, $visitor): void {
            $key = ['promotion_id' => $id, 'day' => $day, 'surface' => $surface];
            if (DB::table('mon_promotion_events')->insertOrIgnore($key + ['kind' => $kind, 'visitor' => $visitor])) {
                DB::table('mon_promotion_daily')->insertOrIgnore($key);
                DB::table('mon_promotion_daily')->where($key)->increment($kind);
            }
        }, 3);
    }

    public static function prune(): void
    {
        DB::table('mon_promotion_events')->where('day', '<', now('Europe/Warsaw')->subDays(7)->toDateString())->limit(400)->delete();
    }
}

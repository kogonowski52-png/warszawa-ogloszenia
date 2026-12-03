<?php

namespace App\Modules\ServiceRequests;

use App\Modules\Listings\ListingPrice;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use stdClass;

final class RequestMetrics
{
    /** @return array<string,int|float> */
    public static function marketplace(): array
    {
        return Cache::remember('jobs.stats', 60, static function (): array {
            $jobs = DB::table('service_requests')->whereNotNull('owner_id')->where('created_at', '>=', now()->subDays(30))
                ->selectRaw("SUM(published_at IS NOT NULL) AS published, SUM(state='active' AND closes_at > UTC_TIMESTAMP()) AS active,
                SUM(state='cancelled') AS cancelled, AVG(CASE WHEN published_at IS NOT NULL THEN offer_count END) AS offers_average,
                AVG(TIMESTAMPDIFF(MINUTE,published_at,first_offer_at)) AS first_minutes")->first();
            $awards = DB::table('request_awards')->where('created_at', '>=', now()->subDays(30))
                ->selectRaw('COUNT(*) AS selected, SUM(completed_at IS NOT NULL) AS completed')->first();
            $leads = DB::table('lead_access')->where('created_at', '>=', now()->subDays(30))->where('state', 'consumed')
                ->selectRaw("COUNT(*) AS used, SUM(kind='contact') AS contacts")->first();

            return ['Opublikowane zlecenia' => (int) $jobs->published, 'Aktywne z nowych zleceń' => (int) $jobs->active,
                'Złożone oferty' => DB::table('request_offers')->where('first_sent_at', '>=', now()->subDays(30))->count(),
                'Średnia ofert na publikację' => round((float) $jobs->offers_average, 1),
                'Pierwsza odpowiedź, średnio w minutach' => round((float) $jobs->first_minutes, 1),
                'Wybory wykonawców' => (int) $awards->selected, 'Potwierdzone realizacje' => (int) $awards->completed,
                'Anulowane zlecenia' => (int) $jobs->cancelled, 'Uzyskane kontakty' => (int) $leads->contacts,
                'Wykorzystane uprawnienia' => (int) $leads->used,
                'Reklamacje dostępu' => DB::table('request_reports')->where('kind', 'contact')->where('created_at', '>=', now()->subDays(30))->count()];
        });
    }

    /** @return array<string,int|float|string> */
    public static function company(stdClass $site): array
    {
        $scope = ['company_id' => $site->id, 'authority_id' => $site->owner_id];
        $offers = DB::table('request_offers')->where($scope)->where('version', '>', 0)->count();
        $awards = DB::table('request_awards')->where($scope)->whereNull('cancelled_at')->selectRaw('COUNT(*) AS chosen,SUM(completed_at IS NOT NULL) AS completed')->first();
        $amount = DB::table('request_offers as o')->join('request_offer_versions as v', static function ($join): void {
            $join->on('v.offer_id', '=', 'o.id')->on('v.version', '=', 'o.version');
        })->where(['o.company_id' => $site->id, 'o.authority_id' => $site->owner_id])->where('v.snapshot->price_mode', 'fixed')
            ->where('v.snapshot->rate', 'gross');
        $active = DB::table('request_matches as m')->join('service_requests as j', 'j.id', '=', 'm.request_id')->where([
            'm.company_id' => $site->id, 'm.authority_id' => $site->owner_id, 'j.state' => 'active',
        ])->whereColumn('m.revision', 'j.published_version')->where('j.closes_at', '>', now())
            ->where(static fn ($q) => $q->where('j.public_listing', true)->orWhereNotNull('m.invited_at'))->whereNull('m.ignored_at')->count();

        return ['Dopasowane zlecenia' => $active, 'Złożone oferty' => $offers, 'Wybrane oferty' => (int) $awards->chosen,
            'Wskaźnik wyboru' => ($offers > 0 ? number_format(100 * $awards->chosen / $offers, 1, ',', '') : '0').'%',
            'Potwierdzone realizacje' => (int) $awards->completed,
            'Wartość złożonych ofert, stała brutto' => ListingPrice::format((int) (clone $amount)->sum('o.amount_grosze')),
            'Wartość wybranych ofert, stała brutto' => ListingPrice::format((int) $amount->where('o.state', 'chosen')->sum('o.amount_grosze'))];
    }
}

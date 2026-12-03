<?php

namespace App\Modules\Companies;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use stdClass;

final class CompanyMetrics
{
    public const LABELS = ['profile' => 'Wyświetlenia wizytówki', 'visitor' => 'Przybliżeni odwiedzający', 'service' => 'Wyświetlenia usług',
        'portfolio' => 'Wyświetlenia realizacji', 'phone' => 'Kliknięcia telefonu', 'website' => 'Kliknięcia strony'];

    public static function view(Request $request, stdClass $site, string $kind, ?string $resource = null): void
    {
        if ($request->isMethod('HEAD') || $request->user()?->id === $site->owner_id
            || preg_match('/bot|crawl|spider|preview/i', (string) $request->userAgent())) {
            return;
        }
        $now = now();
        $day = $now->copy()->setTimezone(config('portal.display_timezone'))->toDateString();
        $principal = $request->user()->public_id ?? ($request->ip().'|'.mb_substr((string) $request->userAgent(), 0, 100));
        $bucket = $kind === 'visitor' ? '' : (string) intdiv($now->timestamp, 900);
        $digest = hash_hmac('sha256', "$day|$principal|$resource|$bucket", (string) config('app.key'));
        $cacheKey = 'company.metric:'.$site->id.':'.$kind.':'.$digest;
        if (Cache::add($cacheKey, true, 120)) {
            DB::table('company_metric_events')->insertOrIgnore(['company_id' => $site->id, 'day' => $day, 'kind' => $kind, 'visitor' => $digest, 'created_at' => $now]);
        }
    }

    public function tick(int|float $deadline): void
    {
        for ($round = 0; $round < 3 && hrtime(true) < $deadline; $round++) {
            $count = DB::transaction(static function (): int {
                $items = DB::table('company_metric_events')->where('processed', false)->orderBy('id')->limit(160)
                    ->lockForUpdate()->get(['id', 'company_id', 'day', 'kind']);
                foreach ($items->groupBy(static fn ($row) => $row->company_id.'|'.$row->day.'|'.$row->kind) as $group) {
                    $first = $group->first();
                    $total = $group->count();
                    DB::statement('INSERT INTO company_daily_metrics(company_id,day,kind,total) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE total=total+?',
                        [$first->company_id, $first->day, $first->kind, $total, $total]);
                    if ($first->kind === 'profile') {
                        DB::table('company_sites')->where('id', $first->company_id)->increment('views_count', $total);
                    }
                }
                DB::table('company_metric_events')->whereIn('id', $items->pluck('id'))->update(['processed' => true]);

                return $items->count();
            }, 3);
            if ($count < 160) {
                break;
            }
        }
        if (hrtime(true) < $deadline) {
            DB::table('company_metric_events')->where('processed', true)->where('created_at', '<', now()->subDays(14))->limit(350)->delete();
            DB::table('company_daily_metrics')->where('day', '<', now()->subYear()->toDateString())->limit(400)->delete();
        }
    }

    /** @return array<string,mixed> */
    public function report(stdClass $site, int $days): array
    {
        $clock = now()->setTimezone(config('portal.display_timezone'));
        $today = $clock->toDateString();
        $start = $clock->copy()->subDays($days - 1)->startOfDay();
        $before = $start->copy()->subDays($days);
        $totals = DB::table('company_daily_metrics')->where('company_id', $site->id)->whereBetween('day', [$before->toDateString(), $today])
            ->orderBy('day')->get(['day', 'kind', 'total']);
        $current = $totals->where('day', '>=', $start->toDateString())->groupBy('kind')->map->sum('total');
        $previous = $totals->where('day', '<', $start->toDateString())->groupBy('kind')->map->sum('total');
        $series = $totals->where('day', '>=', $start->toDateString())->where('kind', 'profile')->pluck('total', 'day')->all();
        $threads = DB::table('message_threads')->where('company_site_id', $site->id)->where('created_at', '>=', $start->copy()->utc())
            ->selectRaw('COUNT(*) AS threads,AVG(first_reply_seconds) AS average')->first();
        $additional = [
            'Rozpoczęte rozmowy' => $threads->threads,
            'Zapytania ofertowe' => DB::table('company_inquiries')->where('company_id', $site->id)->where('created_at', '>=', $start->copy()->utc())->count(),
            'Zapisy do ulubionych' => DB::table('company_favorites')->where('company_id', $site->id)->where('created_at', '>=', $start->copy()->utc())->count(),
            'Nowe publiczne opinie' => DB::table('company_reviews')->where(['company_id' => $site->id, 'state' => 'published'])->where('published_at', '>=', $start->copy()->utc())->count(),
            'Aktualna średnia ocen' => $site->rating_count > 0 ? round($site->rating_total / $site->rating_count, 2) : null,
            'Średni czas pierwszej odpowiedzi (min)' => $threads->average === null ? null : round($threads->average / 60, 1),
        ];

        return compact('today', 'current', 'previous', 'series', 'additional', 'days');
    }
}

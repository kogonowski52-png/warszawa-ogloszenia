<?php

namespace App\Modules\Advertising;

use App\Modules\Finance\Finance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use stdClass;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

final class AdEvents
{
    public function beacon(Request $request): Response
    {
        $kind = $request->input('kind');
        $ticket = AdDelivery::readTicket($request->input('key'));
        if ($ticket && in_array($kind, ['loaded', 'visible'], true)) {
            $this->record($request, $ticket, $kind);
        }

        return response()->noContent(204, ['Cache-Control' => 'no-store']);
    }

    public function click(Request $request): RedirectResponse
    {
        $ticket = AdDelivery::readTicket($request->query('key'));
        $creative = $ticket ? AdDelivery::creative($ticket, false) : null;
        abort_unless($creative && AdMedia::safeUrl($creative->destination), 404);
        try {
            $this->record($request, $ticket, 'click');
        } catch (Throwable $error) {
            report($error);
        }

        return redirect()->away($creative->destination, 302, ['Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer']);
    }

    public function media(Request $request): BinaryFileResponse
    {
        $ticket = AdDelivery::readTicket($request->query('key'));
        $media = $ticket ? AdDelivery::creative($ticket) : null;
        abort_unless($media !== null, 404);

        return AdMedia::response($media, true, $request->query('variant'));
    }

    /** @param array<string,mixed> $ticket */
    public function record(Request $request, array $ticket, string $kind): bool
    {
        if (! AdDelivery::allows($request) || empty($ticket['identity']) || AdDelivery::device($request) !== $ticket['device']
            || ! hash_equals($ticket['identity'], AdDelivery::identity($request, $ticket['day']))) {
            return false;
        }
        $prefetch = str_contains(strtolower($request->header('Sec-Purpose', '').' '.$request->header('Purpose', '')), 'prefetch');

        return DB::transaction(function () use ($ticket, $kind, $prefetch): bool {
            $campaign = DB::table('ad_campaigns')->where('id', $ticket['campaign']);
            if (! (clone $campaign)->lockForUpdate()->first(['id'])) {
                return false;
            }
            $row = AdDelivery::live($ticket);
            $material = $row ? AdDelivery::creative($ticket, false) : null;
            if (! $row || ! $material || ! self::format($material, $row, $ticket['device'])) {
                return false;
            }
            $event = ['token_id' => $ticket['id'], 'campaign_id' => $row->id, 'creative_id' => $material->id,
                'placement_id' => $ticket['placement'], 'category_id' => $ticket['cat'], 'location_id' => $ticket['loc'],
                'device' => $ticket['device'], 'day' => now('Europe/Warsaw')->toDateString(),
                'identity' => $ticket['identity'], 'created_at' => now()];
            $history = DB::table('ad_events')->where('token_id', $ticket['id']);
            if ((clone $history)->where('kind', $kind)->exists()) {
                return false;
            }
            $reason = $prefetch ? 'prefetch' : null;
            if ($kind === 'visible' && ! $reason) {
                $loaded = (clone $history)->where('kind', 'loaded')->value('created_at');
                $reason = match (true) {
                    ! $loaded || now()->timestamp - strtotime($loaded) < 1 => 'visibility_timing',
                    ! AdDelivery::hasBudget($row) => 'cap',
                    default => null,
                };
            }
            $dailyLimit = match ($kind) {
                'loaded' => 24,
                'visible' => 8,
                'click' => 5,
                default => 0,
            };
            $seen = DB::table('ad_events')->where(['campaign_id' => $row->id, 'day' => $event['day'], 'identity' => $event['identity'],
                'kind' => $kind])->offset(max(0, $dailyLimit - 1))->orderBy('id')->value('id');
            if ($reason || $seen !== null) {
                DB::table('ad_events')->insertOrIgnore($event + ['kind' => $kind === 'click' ? 'click_invalid' : 'invalid', 'reason' => $reason ?? 'frequency']);

                return false;
            }
            $cost = $kind === 'visible' && $row->model === 'cpm' ? (int) $row->cpm_grosze : 0;
            $unit = $kind === 'visible' ? 1 : 0;
            DB::table('ad_events')->insert($event + ['kind' => $kind, 'cost_milli_grosze' => $cost, 'units' => $unit]);
            if ($unit) {
                $campaign->update(['used_units' => $row->used_units + 1, 'spent_milli_grosze' => $row->spent_milli_grosze + $cost,
                    'daily_key' => $event['day'], 'daily_used' => ($row->daily_key === $event['day'] ? $row->daily_used : 0) + 1]);
                if (($row->units && $row->used_units + 1 >= $row->units)
                    || ($cost && $row->spent_milli_grosze + 2 * $cost > $row->budget_grosze * 1000)) {
                    AdNotices::record($row->id, 'depleted', 'Wykorzystano limit emisji kampanii');
                }
            }

            return true;
        }, 3);
    }

    public static function correct(int $eventId, int $actor, string $reason): void
    {
        DB::transaction(function () use ($eventId, $actor, $reason): void {
            $source = DB::table('ad_events')->where(['id' => $eventId, 'kind' => 'visible'])->first();
            abort_unless($source !== null, 404);
            $query = DB::table('ad_campaigns')->where('id', $source->campaign_id);
            $current = (clone $query)->lockForUpdate()->firstOrFail();
            $adjustment = array_intersect_key((array) $source, array_flip(['token_id', 'campaign_id', 'creative_id',
                'placement_id', 'category_id', 'location_id', 'device', 'day']));
            if (DB::table('ad_events')->insertOrIgnore($adjustment + ['kind' => 'adjustment', 'units' => -1,
                'cost_milli_grosze' => -$source->cost_milli_grosze, 'reason' => 'operator', 'created_at' => now()])) {
                $query->update(['used_units' => max(0, $current->used_units - 1),
                    'spent_milli_grosze' => max(0, $current->spent_milli_grosze - $source->cost_milli_grosze),
                    'daily_used' => max(0, $current->daily_used - ($current->daily_key === $source->day ? 1 : 0))]);
                Ads::audit('event.corrected', $source->campaign_id, $actor, ['event' => $eventId, 'reason' => $reason]);
            }
        }, 3);
    }

    private static function format(stdClass $creative, stdClass $campaign, string $device): bool
    {
        return AdMedia::fits($creative, $device) && in_array($creative->format, Finance::decode($campaign->placement_formats), true);
    }
}

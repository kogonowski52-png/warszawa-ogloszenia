<?php

namespace App\Modules\Advertising\AdSense;

use App\Modules\Advertising\AdDelivery;
use App\Modules\Finance\Finance;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use stdClass;
use Throwable;

final class Delivery
{
    /** @param array<string,mixed> $context
     * @param  array<string,mixed>|null  $direct
     * @return array<string,mixed>|null
     */
    public function candidate(Request $request, string $code, array $context, ?array $direct): ?array
    {
        $route = $request->route()?->getName() ?? '';
        if (! Policy::document($request) || ! AdDelivery::surface($route, $code)
            || ($direct && $direct['campaign']->model !== 'house')) {
            return null;
        }
        try {
            if (! $request->attributes->has('adsense.settings')) {
                $request->attributes->set('adsense.settings', Settings::get());
            }
            $settings = $request->attributes->get('adsense.settings');
            $mode = Settings::mode($settings, $request);
            if ($mode === 'off' || ($direct && $settings->fallback_order === 'house_first')) {
                return null;
            }
            $publicId = Policy::subject($request, $route);
            $key = 'adsense.policy.'.hash('sha256', Finance::json([$route, $publicId, $context]));
            if (! $request->attributes->has($key)) {
                $request->attributes->set($key, Policy::allowed($route, $publicId, $context));
            }
            $placement = $request->attributes->get($key) ? self::placement($request, $code) : null;
            if (! $placement || ($mode === 'live' && ! $placement->unit)) {
                return null;
            }
            $cmp = $mode === 'live' ? Settings::cmpUrl($settings) : null;
            if ($cmp !== null) {
                $request->attributes->set('adsense.cmp', $cmp);
                $request->attributes->set('adsense.live_surface', true);
            }
            $ticket = Crypt::encryptString(Finance::json([
                'at' => now()->timestamp, 'route' => $route, 'publicId' => $publicId,
                'code' => $code, 'context' => $context, 'session' => hash('sha256', $request->session()->getId()),
            ]));

            return ['ticket' => $ticket, 'cmp' => $cmp, 'cmpId' => $settings->cmp_id, 'mode' => $mode,
                'device' => AdDelivery::device($request), 'localAllowed' => Privacy::choices($request)['ads'] === true,
                'height' => self::height($placement, AdDelivery::device($request))];
        } catch (Throwable $error) {
            report($error);

            return null;
        }
    }

    public function permit(Request $request): JsonResponse
    {
        $denied = static fn (): JsonResponse => response()->json(['mode' => 'off']);
        if (Privacy::choices($request)['ads'] !== true) {
            return $denied();
        }
        $token = $request->input('ticket');
        if (! is_string($token) || strlen($token) > 2500) {
            return $denied();
        }
        try {
            $data = Finance::decode(Crypt::decryptString($token));
            $age = now()->timestamp - $data['at'];
            if ($age < 0 || $age > 600 || ! hash_equals($data['session'], hash('sha256', $request->session()->getId()))
                || ! AdDelivery::surface($data['route'], $data['code'])) {
                return $denied();
            }
            $settings = Settings::get();
            $mode = Settings::mode($settings, $request);
            if ($mode === 'off' || ! Policy::allowed($data['route'], $data['publicId'], $data['context'])) {
                return $denied();
            }
            $placement = self::placement($request, $data['code']);
            if (! $placement || ($settings->fallback_order === 'house_first' && self::hasHouse($request, $data['code'], $data['context']))) {
                return $denied();
            }

            return match ($mode) {
                'test' => response()->json(['mode' => $placement->unit !== null ? 'test' : 'empty']),
                'live' => $placement->unit
                    ? response()->json(['mode' => 'live', 'client' => 'ca-'.$settings->publisher, 'unit' => $placement->unit])
                    : $denied(),
                default => $denied(),
            };
        } catch (Throwable $error) {
            if (! $error instanceof DecryptException) {
                report($error);
            }

            return $denied();
        }
    }

    private static function placement(Request $request, string $code): ?stdClass
    {
        $placement = DB::table('adsense_placements as a')->join('ad_placements as p', 'p.id', '=', 'a.placement_id')
            ->where(['p.code' => $code, 'p.enabled' => true, 'a.enabled' => true])
            ->whereJsonContains('p.devices', AdDelivery::device($request))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('ad_blackouts as ab')->whereColumn('ab.placement_id', 'p.id')
                ->where('ab.starts_at', '<=', now())->where('ab.ends_at', '>', now()))
            ->first(['p.id', 'p.formats', 'a.unit']);

        return $placement && ! Policy::paidReservation((int) $placement->id) ? $placement : null;
    }

    /** @param array<string,mixed> $context */
    private static function hasHouse(Request $request, string $code, array $context): bool
    {
        return config('portal.features.advertising') && isset(app(AdDelivery::class)->batch($request, [$code], $context)[$code]);
    }

    private static function height(stdClass $placement, string $device): string
    {
        $formats = Finance::decode($placement->formats);

        return in_array('rectangle', $formats, true) ? 'medium' : ($device === 'desktop' ? 'wide' : 'small');
    }
}

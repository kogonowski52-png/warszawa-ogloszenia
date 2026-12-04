<?php

namespace App\Modules\Advertising;

use App\Modules\Companies\CompanyAccess;
use App\Modules\Finance\Finance;
use App\Modules\Users\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

final class Ads
{
    public const DEVICES = ['desktop', 'tablet', 'mobile'];

    public const PACKS = [1000, 5000, 10000, 25000, 50000, 100000];

    public const STEPS = ['Cel', 'Powierzchnie', 'Urządzenia', 'Targetowanie', 'Harmonogram i budżet', 'Materiały', 'Adres docelowy', 'Podgląd', 'Cena i warunki', 'Rezerwacja i zakup'];

    public const STATES = ['draft' => 'Szkic', 'submitted' => 'W moderacji', 'changes' => 'Do poprawy', 'approved' => 'Zaakceptowana', 'rejected' => 'Odrzucona', 'paused' => 'Wstrzymana', 'ended' => 'Zakończona', 'blocked' => 'Zablokowana'];

    public const MODELS = ['time' => 'Czas emisji', 'pack' => 'Pakiet wyświetleń', 'cpm' => 'Budżet CPM', 'house' => 'Kampania własna'];

    public static function settings(): stdClass
    {
        return DB::table('ad_settings')->where('id', 1)->firstOrFail();
    }

    public static function sales(): bool
    {
        return config('portal.features.ad_sales') === true && in_array(Finance::mode(), ['AUTOMATED_TEST', 'SANDBOX'], true)
            && (bool) self::settings()->sales_enabled;
    }

    public static function requireSales(): void
    {
        if (! self::sales()) {
            self::fail('Sprzedaż kampanii jest obecnie wyłączona.');
        }
    }

    public static function fail(string $message, string $field = 'ad'): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    /** @param array<string,mixed> $context */
    public static function audit(string $action, ?int $campaign, ?int $actor, array $context = []): void
    {
        $audit = DB::table('ad_audit')->insertGetId(['action' => $action, 'campaign_id' => $campaign, 'actor_id' => $actor,
            'context' => Finance::json($context), 'created_at' => now()]);
        if ($campaign !== null) {
            AdNotices::audit($action, $campaign, $audit, $context);
        }
    }

    public static function advertiserQuery(User $actor): Builder
    {
        return DB::table('ad_advertisers')->where(function ($query) use ($actor): void {
            $query->where('owner_id', $actor->id)->orWhereIn('company_id', function ($companies) use ($actor): void {
                $companies->select('company_id')->from('company_members')->where('user_id', $actor->id)->whereNull('revoked_at');
            })->orWhereIn('company_id', function ($companies) use ($actor): void {
                $companies->select('id')->from('company_sites')->where('owner_id', $actor->id);
            });
        });
    }

    public static function advertiser(User $actor, int $id, string $ability = 'ads_read'): stdClass
    {
        $row = DB::table('ad_advertisers')->where('id', $id)->first();
        abort_unless($row !== null, 404);
        if (! $row->company_id) {
            abort_unless((int) $row->owner_id === $actor->id, 404);

            return $row;
        }
        $site = DB::table('company_sites')->where('id', $row->company_id)->where('state', '<>', 'suspended')->first();
        abort_unless($site && CompanyAccess::permitted($site, $actor, $ability), 404);

        return $row;
    }

    public static function campaign(User $actor, string $publicId, string $ability = 'ads_read', bool $lock = false): stdClass
    {
        $campaign = DB::table('ad_campaigns')->where('public_id', $publicId)->when($lock, fn ($query) => $query->lockForUpdate())->first();
        abort_unless($campaign !== null, 404);
        self::advertiser($actor, $campaign->advertiser_id, $ability);

        return $campaign;
    }

    public static function date(string $value): CarbonImmutable
    {
        $date = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $value, 'Europe/Warsaw');
        if (! $date || $date->format('Y-m-d\TH:i') !== $value) {
            self::fail('Wybierz istniejącą godzinę lokalną.', 'starts_at');
        }

        return $date->utc();
    }

    public static function warsaw(string $value, string $format = 'd.m.Y H:i'): string
    {
        return CarbonImmutable::parse($value, 'UTC')->setTimezone('Europe/Warsaw')->format($format);
    }

    /** @return array{string,string} */
    public static function interval(string $start, int $days): array
    {
        $from = self::date($start);
        $until = $from->setTimezone('Europe/Warsaw')->addDays($days)->utc();

        return [$from->toDateTimeString(), $until->toDateTimeString()];
    }

    /** @return list<int> */
    public static function ancestors(string $table, ?int $id): array
    {
        if (! $id) {
            return [];
        }
        $result = [];
        for ($depth = 0; $id && $depth < 12; $depth++) {
            $record = DB::table($table)->where('id', $id)->where('is_active', true)->first(['id', 'parent_id']);
            if (! $record || in_array((int) $record->id, $result, true)) {
                break;
            }
            $result[] = (int) $record->id;
            $id = $record->parent_id;
        }

        return $result;
    }
}

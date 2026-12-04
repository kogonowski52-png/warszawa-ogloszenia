<?php

namespace App\Modules\Advertising;

use App\Modules\Companies\CompanyAccess;
use App\Modules\Finance\Finance;
use App\Modules\Users\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use stdClass;

final class AdCampaigns
{
    /** @param array{public_name:string,payer_name:string,company?:?string} $data */
    public static function enroll(User $actor, array $data): int
    {
        $site = empty($data['company']) ? null : CompanyAccess::site($data['company'], $actor, 'ads_manage');
        abort_if($site?->state === 'suspended', 404);
        $key = $site ? 'C:'.$site->id : 'U:'.$actor->id;
        $version = Ads::settings()->terms_version;
        DB::table('ad_advertisers')->upsert([['scope_key' => $key, 'owner_id' => $site->owner_id ?? $actor->id,
            'company_id' => $site?->id, 'public_name' => $data['public_name'], 'payer_name' => $data['payer_name'],
            'terms_version' => $version, 'terms_at' => now()]], ['scope_key'], ['public_name', 'payer_name', 'terms_version', 'terms_at', 'owner_id']);
        $id = (int) DB::table('ad_advertisers')->where('scope_key', $key)->value('id');
        Ads::audit('advertiser.terms', null, $actor->id, ['advertiser' => $id, 'version' => $version]);

        return $id;
    }

    public static function create(User $actor, int $advertiser, string $name, bool $house = false): string
    {
        $id = (string) Str::ulid();
        $campaign = DB::table('ad_campaigns')->insertGetId(['public_id' => $id, 'advertiser_id' => $advertiser, 'created_by' => $actor->id,
            'name' => $name, 'model' => $house ? 'house' : 'time', 'sale_mode' => 'rotation', 'starts_at' => now(),
            'ends_at' => now()->addDay(), 'devices' => Finance::json(Ads::DEVICES), 'targeting' => '{}', 'schedule' => '{}',
            'created_at' => now(), 'updated_at' => now()]);
        Ads::audit('campaign.created', $campaign, $actor->id);

        return $id;
    }

    /** @return array<string,mixed> */
    public static function fields(Request $request, int $step): array
    {
        return $request->validate(['revision' => 'required|integer|min:1'] + match ($step) {
            1 => ['name' => 'required|string|max:120', 'goal' => 'nullable|string|max:180'],
            2 => ['placements' => 'required|array|min:1|max:5', 'placements.*' => 'required|integer|distinct|exists:ad_placements,id',
                'sale_mode' => ['required', Rule::in(['rotation', 'exclusive'])]],
            3 => ['devices' => 'required|array|min:1|max:3', 'devices.*' => ['distinct', Rule::in(Ads::DEVICES)]],
            4 => ['categories' => 'nullable|array|max:12', 'categories.*' => 'integer|distinct|exists:categories,id',
                'excluded_categories' => 'nullable|array|max:12', 'excluded_categories.*' => 'integer|distinct|exists:categories,id',
                'locations' => 'nullable|array|max:12', 'locations.*' => 'integer|distinct|exists:locations,id',
                'excluded_locations' => 'nullable|array|max:12', 'excluded_locations.*' => 'integer|distinct|exists:locations,id'],
            5 => ['model' => ['required', Rule::in(array_keys(Ads::MODELS))],
                'starts_at' => 'required|date_format:Y-m-d\TH:i', 'days' => 'required|integer|between:1,365',
                'units' => ['nullable', 'required_if:model,pack', 'integer', Rule::in(Ads::PACKS)],
                'budget_grosze' => 'nullable|required_if:model,cpm|integer|between:100,10000000',
                'daily_units' => 'nullable|integer|between:1,1000000',
                'weekdays' => 'nullable|array|max:7', 'weekdays.*' => 'integer|distinct|between:1,7',
                'hour_start' => 'nullable|required_with:hour_end|integer|between:0,23',
                'hour_end' => 'nullable|required_with:hour_start|integer|between:1,24'],
            default => [],
        });
    }

    /** @param array<string,mixed> $fields */
    public static function save(stdClass $campaign, int $step, array $fields): int
    {
        abort_unless(in_array($campaign->state, ['draft', 'changes'], true), 409);
        if ((int) $fields['revision'] !== (int) $campaign->revision) {
            Ads::fail('Szkic zmienił się w innym oknie. Odśwież formularz.', 'revision');
        }
        if (AdBookings::occupied()->where('b.campaign_id', $campaign->id)->exists()) {
            Ads::fail('Parametry rezerwacji są zapisane w zamówieniu. Materiały możesz aktualizować osobno.');
        }
        $values = match ($step) {
            1 => array_intersect_key($fields, array_flip(['name', 'goal'])),
            2 => ['sale_mode' => $fields['sale_mode']],
            3 => ['devices' => Finance::json(array_values($fields['devices']))],
            4 => ['targeting' => Finance::json(array_map(fn (array $ids): array => array_map('intval', $ids),
                array_intersect_key(array_filter($fields, 'is_array'), array_flip(['categories', 'locations', 'excluded_categories', 'excluded_locations']))))],
            5 => self::timing($campaign, $fields),
            default => [],
        };
        if ($step === 2) {
            $placements = DB::table('ad_placements')->whereIn('id', $fields['placements'])->where('enabled', true)
                ->when($campaign->model !== 'house', fn ($query) => $query->where('bookable', true))->pluck('id');
            if ($placements->count() !== count($fields['placements'])) {
                Ads::fail('Wybierz aktywną powierzchnię dostępną dla tego typu kampanii.', 'placements');
            }
            DB::table('ad_campaign_slots')->where('campaign_id', $campaign->id)->delete();
            DB::table('ad_campaign_slots')->insert($placements->map(fn (int $id): array => ['campaign_id' => $campaign->id, 'placement_id' => $id])->all());
        }
        $revision = $campaign->revision + 1;
        DB::table('ad_campaigns')->where('id', $campaign->id)->update($values + ['revision' => $revision,
            'wizard_step' => min(count(Ads::STEPS), max($campaign->wizard_step, $step + 1)), 'updated_at' => now()]);

        return $revision;
    }

    /** @param array<string,mixed> $fields
     * @return array<string,mixed>
     */
    private static function timing(stdClass $campaign, array $fields): array
    {
        if (($campaign->model === 'house') !== ($fields['model'] === 'house')) {
            Ads::fail('Zmień parametry w ramach tego rodzaju kampanii.', 'model');
        }
        [$from, $until] = Ads::interval($fields['starts_at'], (int) $fields['days']);
        if ($until <= now()->toDateTimeString() || $from > now()->addYear()->toDateTimeString()) {
            Ads::fail('Wybierz aktualny termin z najbliższych 12 miesięcy.', 'starts_at');
        }
        if (isset($fields['hour_start'], $fields['hour_end']) && (int) $fields['hour_start'] >= (int) $fields['hour_end']) {
            Ads::fail('Godzina końcowa musi być późniejsza od początkowej.', 'hour_end');
        }

        return ['model' => $fields['model'], 'starts_at' => $from, 'ends_at' => $until,
            'units' => $fields['model'] === 'pack' ? (int) $fields['units'] : null,
            'budget_grosze' => $fields['model'] === 'cpm' ? (int) $fields['budget_grosze'] : null,
            'daily_units' => empty($fields['daily_units']) ? null : (int) $fields['daily_units'],
            'schedule' => Finance::json(['weekdays' => array_map('intval', $fields['weekdays'] ?? []),
                'start' => (int) ($fields['hour_start'] ?? 0), 'end' => (int) ($fields['hour_end'] ?? 24)])];
    }

    public static function submit(stdClass $row, User $actor): void
    {
        if (! in_array($row->state, ['draft', 'changes', 'rejected'], true)) {
            Ads::fail('Tę kampanię już zgłoszono.');
        }
        $advertiser = Ads::advertiser($actor, $row->advertiser_id, 'ads_manage');
        if ($advertiser->terms_version !== Ads::settings()->terms_version) {
            Ads::fail('Zaakceptuj aktualne warunki reklamowe.');
        }
        $slots = DB::table('ad_placements as p')->join('ad_campaign_slots as s', 's.placement_id', '=', 'p.id')
            ->where('s.campaign_id', $row->id)->where('p.enabled', true)->get(['p.formats', 'p.devices', 'p.code']);
        $creatives = DB::table('ad_creatives as m')->join('ad_campaign_creatives as c', 'c.creative_id', '=', 'm.id')
            ->join('ad_formats as f', 'm.format', '=', 'f.code')->where('c.campaign_id', $row->id)
            ->where('f.enabled', true)->whereIn('m.state', ['submitted', 'approved'])->get(['m.format', 'm.device']);
        if ($slots->isEmpty() || $creatives->isEmpty() || $row->ends_at <= now()->toDateTimeString()
            || ($row->model !== 'time' && $row->model !== 'house' && $row->sale_mode === 'exclusive')) {
            Ads::fail('Sprawdź powierzchnie, kreacje, sposób sprzedaży i aktualność harmonogramu.');
        }
        foreach ($slots as $slot) {
            $formats = Finance::decode($slot->formats);
            $devices = array_intersect(Finance::decode($row->devices), Finance::decode($slot->devices));
            if ($devices === [] || collect($devices)->contains(fn (string $device): bool => ! $creatives->contains(
                fn (stdClass $creative): bool => in_array($creative->format, $formats, true) && AdMedia::fits($creative, $device)
            ))) {
                Ads::fail('Dodaj dopasowaną kreację dla wybranych urządzeń na powierzchni '.$slot->code.'.');
            }
        }
        DB::table('ad_campaigns')->where('id', $row->id)->update(['state' => 'submitted', 'wizard_step' => 10,
            'revision' => $row->revision + 1, 'updated_at' => now()]);
        Ads::audit('campaign.submitted', $row->id, $actor->id);
    }

    public static function copy(stdClass $from, User $actor): string
    {
        $identifier = self::create($actor, $from->advertiser_id, mb_substr($from->name.' (kopia)', 0, 120), $from->model === 'house');
        $id = (int) DB::table('ad_campaigns')->where('public_id', $identifier)->value('id');
        DB::table('ad_campaigns')->where('id', $id)->update(['goal' => $from->goal, 'sale_mode' => $from->sale_mode,
            'devices' => $from->devices, 'targeting' => $from->targeting, 'schedule' => $from->schedule,
            'model' => $from->model, 'units' => $from->units, 'budget_grosze' => $from->budget_grosze, 'daily_units' => $from->daily_units]);
        foreach (['ad_campaign_slots' => 'placement_id', 'ad_campaign_creatives' => 'creative_id'] as $table => $column) {
            DB::table($table)->insertUsing(['campaign_id', $column], DB::table($table)->where('campaign_id', $from->id)->selectRaw('? as campaign_id', [$id])->addSelect($column));
        }
        Ads::audit('campaign.copied', $id, $actor->id, ['from' => $from->id]);

        return $identifier;
    }
}

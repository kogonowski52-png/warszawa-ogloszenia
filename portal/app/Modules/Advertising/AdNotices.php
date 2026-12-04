<?php

namespace App\Modules\Advertising;

use App\Modules\Notifications\NotificationType;
use App\Modules\Notifications\Notify;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class AdNotices
{
    /** @param array<string,mixed> $context */
    public static function audit(string $action, int $campaign, int $audit, array $context): void
    {
        $message = match ($action) {
            'campaign.created' => 'Zapisano szkic kampanii',
            'campaign.submitted' => 'Kampania oczekuje na moderację',
            'campaign.pause' => 'Emisja została wstrzymana',
            'campaign.resume' => 'Kampania została wznowiona',
            'campaign.end' => 'Zakończono kampanię',
            'campaign.appeal' => 'Odwołanie przekazano do ponownej moderacji',
            'booking.held' => 'Powierzchnia została tymczasowo zarezerwowana',
            'booking.expired' => 'Rezerwacja wygasła',
            'booking.confirmed' => 'Potwierdzono zakup kampanii',
            'booking.review' => 'Płatność wymaga wyjaśnienia',
            'booking.refunded' => 'Zakończono zwrot kampanii',
            'booking.partial_review' => 'Częściowy zwrot wymaga ustalenia dalszej emisji',
            'booking.term_proposed' => 'Otrzymano propozycję nowego terminu',
            'booking.term_accepted' => 'Potwierdzono nowy termin kampanii',
            'admin.campaign' => 'Zmieniono status moderacji kampanii',
            'admin.creative' => ($context['state'] ?? null) === 'approved' ? 'Materiał został zaakceptowany' : 'Zmieniono decyzję o materiale',
            default => null,
        };
        if ($message !== null) {
            self::record($campaign, $action.':'.$audit, $message);
        }
    }

    public static function record(int $campaign, string $event, string $message): void
    {
        $target = DB::table('ad_campaigns as c')->join('ad_advertisers as a', 'a.id', '=', 'c.advertiser_id')
            ->leftJoin('company_sites as cs', 'cs.id', '=', 'a.company_id')->where('c.id', $campaign)
            ->select('c.public_id', 'c.name')->selectRaw('COALESCE(cs.owner_id,a.owner_id) AS recipient')->firstOrFail();
        app(Notify::class)->record($target->recipient, NotificationType::AdvertisingCampaign, 'ad:'.$campaign.':'.$event,
            $target->public_id, $message.' · '.$target->name);
    }

    public static function tick(int $deadline): void
    {
        $scopes = [
            'started' => ['starts_at', '<=', now(), 'Rozpoczął się okres kampanii'],
            'ending' => ['ends_at', '<=', now()->addDays(3), 'Kampania wkrótce się zakończy'],
            'finished' => ['ends_at', '<=', now(), 'Okres kampanii upłynął'],
        ];
        foreach ($scopes as $event => [$window, $operator, $date, $label]) {
            if (hrtime(true) >= $deadline) {
                return;
            }
            $marked = $event.'_notice_at';
            $rows = DB::table('ad_campaigns as c')->whereIn('c.state', ['approved', 'paused'])->whereNull('c.'.$marked)
                ->where('c.'.$window, $operator, $date)->when($event !== 'finished', fn (Builder $q) => $q->where('c.ends_at', '>', now()))
                ->where(fn (Builder $q) => $q->where('c.model', 'house')->orWhereExists(fn (Builder $b) => $b->selectRaw('1')
                    ->from('ad_bookings as b')->join('finance_orders as o', 'b.order_id', '=', 'o.id')
                    ->whereColumn('b.campaign_id', 'c.id')->where('b.state', 'confirmed')->where('o.delivery_status', 'done')))
                ->orderBy('c.'.$window)->orderBy('c.id')->limit(6)->pluck('c.id');
            foreach ($rows as $id) {
                if (hrtime(true) >= $deadline) {
                    return;
                }
                DB::transaction(function () use ($id, $marked, $event, $label): void {
                    if (DB::table('ad_campaigns')->where('id', $id)->whereNull($marked)->update([$marked => now()])) {
                        self::record($id, $event, $label);
                    }
                }, 3);
            }
        }
    }
}

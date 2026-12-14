<?php

namespace App\Modules\Finance;

use App\Modules\Finance\Providers\ProviderFailure;
use App\Modules\Notifications\NotificationType;
use App\Modules\Notifications\Notify;
use App\Modules\System\QueueHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use stdClass;
use Throwable;

final class FinanceWork
{
    public const NOTICES = [
        'order.created' => 'Zapisaliśmy Twoje zamówienie.',
        'payment.registered' => 'Płatność jest gotowa do opłacenia.',
        'payment.captured' => 'Potwierdziliśmy płatność.',
        'payment.cancelled' => 'Operator anulował płatność.',
        'order.fulfilled' => 'Zakup jest gotowy do użycia.',
        'invoice.created' => 'Dokument sprzedaży jest dostępny w panelu.',
        'refund.requested' => 'Przyjęliśmy wniosek o zwrot.',
        'refund.confirmed' => 'Operator potwierdził zwrot.',
        'refund.rejected' => 'Rozpatrzyliśmy wniosek o zwrot. Sprawdź jego status.',
        'claim.opened' => 'Przyjęliśmy zgłoszenie dotyczące zamówienia.',
        'claim.decided' => 'W sprawie zgłoszenia pojawiła się decyzja.',
        'order.expired' => 'Upłynął termin płatności za zamówienie.',
        'payment.attention' => 'Płatność wymaga wyjaśnienia. Szczegóły są dostępne w panelu.',
    ];

    public static function queue(string $kind, int $entity, bool $repeat = false): void
    {
        $key = ['kind' => $kind, 'entity_id' => $entity];
        $inserted = DB::table('finance_work')->insertOrIgnore($key + ['run_at' => now()]);
        if (! $inserted && $repeat) {
            DB::table('finance_work')->where($key)->update([
                'generation' => DB::raw('generation + 1'),
                'run_at' => DB::raw("IF(status = 'running', run_at, UTC_TIMESTAMP())"),
                'attempts' => DB::raw("IF(status = 'running', attempts, 0)"),
                'last_code' => DB::raw("IF(status = 'running', last_code, NULL)"),
                'status' => DB::raw("IF(status = 'running', 'running', 'queued')"),
            ]);
        }
        if ($inserted || $repeat) {
            $row = DB::table('finance_work')->where($key)->firstOrFail(['id', 'generation', 'attempts']);
            app(QueueHistory::class)->finance($row->id, $row->generation, $kind, $inserted ? 'pending' : 'retried', $row->attempts,
                $inserted ? 'queued' : 'released');
        }
    }

    public function __construct(private PaymentFlow $payments, private Delivery $delivery, private Refunds $refunds) {}

    public function tick(int $deadline, int $limit = 4): void
    {
        $this->payments->expire();
        $this->payments->scheduleChecks();
        DB::transaction(static function (): void {
            $stale = DB::table('finance_work')->where('status', 'running')->where('lease_until', '<', now())
                ->limit(20)->lockForUpdate()->get(['id', 'generation', 'kind', 'attempts']);
            DB::table('finance_work')->whereIn('id', $stale->pluck('id'))->update(['status' => 'queued', 'lease_key' => null, 'lease_until' => null]);
            foreach ($stale as $row) {
                app(QueueHistory::class)->finance($row->id, $row->generation, $row->kind, 'retried', $row->attempts, 'timeout');
            }
        }, 3);
        for ($count = 0; $count < $limit && hrtime(true) + 2_000_000_000 < $deadline; $count++) {
            $work = DB::transaction(function (): ?stdClass {
                $row = DB::table('finance_work')->where('status', 'queued')->where('run_at', '<=', now())
                    ->orderBy('run_at')->orderBy('id')->lock('for update skip locked')->first();
                if ($row) {
                    $row->lease_key = bin2hex(random_bytes(16));
                    $row->attempts++;
                    DB::table('finance_work')->where('id', $row->id)->update(['status' => 'running',
                        'lease_key' => $row->lease_key, 'lease_until' => now()->addSeconds(60), 'attempts' => $row->attempts]);
                }

                return $row;
            }, 3);
            if (! $work) {
                return;
            }
            $history = app(QueueHistory::class);
            $history->finance($work->id, $work->generation, $work->kind, 'running', $work->attempts, 'started');
            $failure = null;
            try {
                $this->handle($work);
            } catch (ProviderFailure $error) {
                $failure = $error;
            } catch (Throwable $error) {
                Log::warning('Błąd zadania finansowego.', ['work' => $work->id, 'type' => get_class($error)]);
                $failure = new ProviderFailure('internal');
            }
            $this->complete($work, $failure);
        }
    }

    private function handle(stdClass $work): void
    {
        $id = (int) $work->entity_id;
        match ($work->kind) {
            'register' => $this->payments->register($id),
            'verify', 'reconcile' => $this->payments->verify($id),
            'fulfil' => $this->delivery->fulfil($id),
            'refund_send' => $this->refunds->process($id, true),
            'refund_poll' => $this->refunds->process($id, false),
            'documents' => app(Documents::class)->issue($id),
            'ksef' => app(KsefWork::class)->advance($id),
            'notify' => $this->notice($id),
            default => throw new ProviderFailure('unknown_work', false),
        };
    }

    private function notice(int $id): void
    {
        $audit = DB::table('finance_audit as a')->join('finance_orders as o', 'a.order_id', '=', 'o.id')
            ->where('a.id', $id)->first(['a.event', 'o.user_id', 'o.public_id']);
        if ($audit && isset(self::NOTICES[$audit->event])) {
            app(Notify::class)->record($audit->user_id, NotificationType::FinanceUpdate, 'finance:'.$id,
                $audit->public_id, self::NOTICES[$audit->event]);
        }
    }

    private function complete(stdClass $work, ?ProviderFailure $failure): void
    {
        $retry = $failure && $failure->retry && $work->attempts < 9;
        $query = DB::table('finance_work')->where(['id' => $work->id, 'lease_key' => $work->lease_key]);
        $updated = (clone $query)->where('generation', $work->generation)->update([
            'status' => $failure ? ($retry ? 'queued' : 'review') : 'done',
            'run_at' => $retry ? now()->addSeconds(min(14400, 30 * (2 ** $work->attempts))) : now(),
            'lease_key' => null, 'lease_until' => null, 'last_code' => $failure?->reason,
        ]);
        app(QueueHistory::class)->finance($work->id, $work->generation, $work->kind,
            $failure ? ($retry && $updated ? 'retried' : 'failed') : 'completed',
            $work->attempts, $failure ? ($retry && $updated ? 'released' : 'failed') : 'finished');
        if (! $updated) {
            $query->update(['status' => 'queued', 'run_at' => now(), 'attempts' => 0, 'lease_key' => null, 'lease_until' => null]);

            return;
        }
        if ($failure && ! $retry) {
            $orderId = match ($work->kind) {
                'register', 'verify', 'reconcile' => DB::table('finance_payments')->where('id', $work->entity_id)->value('order_id'),
                'refund_send', 'refund_poll' => DB::table('finance_refunds')->where('id', $work->entity_id)->value('order_id'),
                'fulfil', 'documents' => $work->entity_id,
                'ksef' => DB::table('finance_documents')->where('id', $work->entity_id)->value('order_id'),
                default => null,
            };
            if (in_array($work->kind, ['refund_send', 'refund_poll'], true)) {
                DB::table('finance_refunds')->where('id', $work->entity_id)->whereIn('state', ['sending', 'pending'])->update(['state' => 'review']);
            }
            Finance::issue('work:'.$work->id, 'work_attention', $orderId, ['task' => $work->kind, 'reason' => $failure->reason]);
            if (in_array($work->kind, ['register', 'verify', 'reconcile'], true) && $orderId !== null) {
                Finance::audit('payment.attention', $orderId);
            }
        }
    }
}

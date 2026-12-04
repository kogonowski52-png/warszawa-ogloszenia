<?php

namespace App\Modules\Finance;

use App\Modules\Monetization\FinancialRollups;
use App\Modules\Users\User;
use Illuminate\Support\Facades\DB;

final class Reconciliation
{
    public const COLUMNS = ['entry', 'transaction', 'kind', 'gross', 'fee', 'net', 'date'];

    /** @phpstan-impure */
    public function import(User $actor, string $operator, string $mode, string $merchant, string $file): int
    {
        $stream = fopen($file, 'rb');
        if ($stream === false) {
            Finance::fail('Nie można odczytać zestawienia.', 'statement');
        }
        try {
            $header = fgetcsv($stream, 4096, ';', '"', '');
            if (is_array($header)) {
                $header[0] = ltrim((string) $header[0], "\xEF\xBB\xBF");
            }
            if ($header !== self::COLUMNS) {
                Finance::fail('Nagłówek CSV nie odpowiada formatowi rozliczeń.', 'statement');
            }
            $rows = [];
            while (($raw = fgetcsv($stream, 4096, ';', '"', '')) !== false) {
                if ($raw === [null]) {
                    continue;
                }
                if (count($raw) !== 7 || count($rows) >= 500) {
                    Finance::fail('Plik musi zawierać poprawne wiersze CSV i maksymalnie 500 zapisów.', 'statement');
                }
                [$entry, $transaction, $kind, $gross, $fee, $net, $date] = array_map('strval', $raw);
                $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
                if (! preg_match('/\A[A-Za-z0-9._:-]{1,80}\z/D', $entry)
                    || ! preg_match('/\A[A-Za-z0-9._:-]{1,80}\z/D', $transaction)
                    || ! in_array($kind, ['payment', 'refund', 'chargeback'], true)
                    || ! preg_match('/\A[0-9]{1,8}\z/D', $gross) || ! preg_match('/\A[0-9]{1,8}\z/D', $fee)
                    || ! preg_match('/\A-?[0-9]{1,9}\z/D', $net) || ! $day || $day->format('Y-m-d') !== $date
                    || (int) $net !== ($kind === 'payment' ? (int) $gross : -(int) $gross) - (int) $fee) {
                    Finance::fail('Nieprawidłowy identyfikator, data lub kwota w wierszu '.(count($rows) + 2).'.', 'statement');
                }
                $rows[] = ['entry_ref' => $entry, 'remote_id' => $transaction, 'kind' => $kind, 'gross' => (int) $gross,
                    'fee' => (int) $fee, 'net' => (int) $net, 'settled_on' => $date];
            }
        } finally {
            fclose($stream);
        }

        return DB::transaction(function () use ($actor, $operator, $mode, $merchant, $rows): int {
            $scope = ['provider' => $operator, 'mode' => $mode, 'merchant' => $merchant];
            $remoteIds = array_values(array_unique(array_column($rows, 'remote_id')));
            $payments = DB::table('finance_payments')->where($scope)->whereIn('remote_id', $remoteIds)
                ->get(['id', 'order_id', 'gross', 'state', 'remote_id'])->keyBy('remote_id');
            $added = 0;
            $days = [];
            foreach ($rows as $row) {
                $payment = $payments->get($row['remote_id']);
                $inserted = DB::table('finance_settlements')->insertOrIgnore($row + $scope + ['payment_id' => $payment?->id, 'imported_by' => $actor->id]);
                if (! $inserted) {
                    $old = DB::table('finance_settlements')->where($scope + ['entry_ref' => $row['entry_ref']])->firstOrFail();
                    if (array_diff_assoc($row, (array) $old) !== []) {
                        Finance::issue('statement_conflict:'.$old->id, 'statement_conflict', $payment?->order_id);
                    }

                    continue;
                }
                $added++;
                $days[$row['settled_on']] = true;
                $reason = match (true) {
                    $row['kind'] === 'chargeback' => 'operator_chargeback',
                    ! $payment => 'statement_unknown_payment',
                    $row['kind'] === 'payment' && $payment->gross !== $row['gross'] => 'statement_amount_mismatch',
                    $row['kind'] === 'payment' && $payment->state !== 'captured' => 'statement_unverified_payment',
                    default => null,
                };
                if ($reason === null) {
                    $entries = DB::table('finance_settlements')->where(['payment_id' => $payment->id, 'kind' => $row['kind']]);
                    if ($row['kind'] === 'payment' && $entries->count() > 1) {
                        $reason = 'statement_duplicate_payment';
                    }
                    if ($row['kind'] === 'refund' && (int) $entries->sum('gross') >
                        (int) DB::table('finance_refunds')->where(['payment_id' => $payment->id, 'state' => 'confirmed'])->sum('gross')) {
                        $reason = 'statement_unmatched_refund';
                    }
                }
                if ($reason) {
                    Finance::issue('statement:'.hash('sha256', Finance::json($scope + ['entry' => $row['entry_ref']])),
                        $reason, $payment?->order_id);
                }
            }
            ksort($days);
            foreach (array_keys($days) as $day) {
                FinancialRollups::mark($mode, $day);
            }
            Finance::audit('reconcile.import', actor: $actor->id, details: $scope + ['added' => $added]);

            return $added;
        }, 3);
    }
}

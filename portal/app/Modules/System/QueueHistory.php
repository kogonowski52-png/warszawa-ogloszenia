<?php

namespace App\Modules\System;

use App\Modules\Identity\AccountMail;
use App\Modules\Notifications\DeliverNotificationMail;
use Illuminate\Database\QueryException;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\JobQueued;
use Illuminate\Queue\Events\JobReleasedAfterException;
use Illuminate\Queue\Events\JobTimedOut;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use stdClass;

final class QueueHistory
{
    public const STATES = ['pending' => 'Oczekujące', 'running' => 'Uruchomione', 'completed' => 'Zakończone', 'failed' => 'Nieudane',
        'cancelled' => 'Anulowane', 'retried' => 'Ponowione'];

    public const TYPES = ['probe' => 'Próba kontrolna', 'account-mail' => 'Poczta kont i pomocy',
        'notification' => 'Powiadomienie', 'other' => 'Inne zadanie', 'finance' => 'Zadanie finansowe',
        'finance-register' => 'Rejestracja płatności', 'finance-verify' => 'Weryfikacja płatności', 'finance-reconcile' => 'Uzgodnienie płatności',
        'finance-fulfil' => 'Realizacja zakupu', 'finance-refund_send' => 'Zlecenie zwrotu', 'finance-refund_poll' => 'Sprawdzenie zwrotu',
        'finance-documents' => 'Dokumenty sprzedaży', 'finance-ksef' => 'Obsługa KSeF', 'finance-notify' => 'Powiadomienie finansowe'];

    public const RESULTS = ['queued' => 'Zapisano w kolejce', 'started' => 'Rozpoczęto próbę', 'finished' => 'Praca zadania zakończona',
        'failed' => 'Zakończono z błędem', 'released' => 'Zaplanowano ponowną próbę', 'cancelled' => 'Anulowano przed wykonaniem',
        'new-probe' => 'Utworzono nową próbę kontrolną', 'recovered' => 'Odczytano bieżący stan kolejki',
        'unconfirmed' => 'Brak potwierdzenia zakończenia', 'timeout' => 'Upłynął limit czasu próby'];

    public function queued(JobQueued $event): void
    {
        if ($event->connectionName !== 'database') {
            return;
        }
        $this->observe($event->payload(), (string) $event->queue, (int) $event->id, 'pending', 0, 'queued');
    }

    public function worked(JobProcessing|JobProcessed|JobFailed|JobReleasedAfterException|JobTimedOut $event): void
    {
        if ($event->connectionName !== 'database' || ($event instanceof JobProcessed && $event->job->hasFailed())) {
            return;
        }
        [$state, $result] = match (true) {
            $event instanceof JobProcessing => ['running', 'started'],
            $event instanceof JobFailed => ['failed', 'failed'],
            $event instanceof JobTimedOut => [$event->job->hasFailed() ? 'failed' : 'retried', 'timeout'],
            $event instanceof JobReleasedAfterException || $event->job->isReleased() => ['retried', 'released'],
            default => ['completed', 'finished'],
        };
        $this->observe($event->job->payload(), $event->job->getQueue(), (int) $event->job->getJobId(), $state, $event->job->attempts(), $result);
    }

    public function observe(array $payload, string $queue, int $id, string $state, int $attempts, string $result): void
    {
        $uuid = $payload['uuid'] ?? null;
        if (! is_string($uuid) || ! Str::isUuid($uuid)) {
            return;
        }
        $type = match ($payload['displayName'] ?? '') {
            RecordQueueProbe::class => 'probe',
            AccountMail::class => 'account-mail',
            DeliverNotificationMail::class => 'notification',
            default => 'other',
        };
        if (! in_array($queue, ['portal-system', 'default'], true)) {
            $queue = 'other';
        }
        $this->safe($uuid, $type, $queue, $id, $state, $attempts, $result);
    }

    public function finance(int $id, int $generation, string $kind, string $state, int $attempts, string $result): void
    {
        // The dashboard cannot recover an order identifier from this installation-bound correlation.
        $digest = hash_hmac('sha256', "finance-work|$id|$generation", (string) config('app.key'));
        $uuid = substr($digest, 0, 8).'-'.substr($digest, 8, 4).'-4'.substr($digest, 13, 3).'-8'.substr($digest, 17, 3).'-'.substr($digest, 20, 12);
        $type = array_key_exists('finance-'.$kind, self::TYPES) ? 'finance-'.$kind : 'finance';
        $this->safe($uuid, $type, 'finance', null, $state, $attempts, $result);
    }

    private function safe(string $uuid, string $type, string $queue, ?int $id, string $state, int $attempts, string $result): void
    {
        try {
            $this->record($uuid, $type, $queue, $id, $state, $attempts, $result);
        } catch (QueryException $error) {
            Log::warning('Błąd zapisu stanu kolejki.', ['code' => $error->getCode()]);
        }
    }

    public function record(string $uuid, string $type, string $queue, ?int $job, string $state, int $attempts, string $result): void
    {
        DB::transaction(static function () use ($uuid, $type, $queue, $job, $state, $attempts, $result): void {
            $query = DB::table('queue_history')->where('correlation', $uuid);
            $now = now();
            $attempts = max(0, min(255, $attempts));
            $insert = DB::table('queue_history')->insertOrIgnore(['correlation' => $uuid, 'job_id' => $job, 'job_type' => $type,
                'queue_name' => $queue, 'state' => $state, 'attempts' => $attempts, 'created_at' => $now, 'updated_at' => $now]);
            $current = (clone $query)->lockForUpdate()->firstOrFail();
            if (! $insert && (($state === $current->state && $attempts === $current->attempts && $job === $current->job_id)
                || (in_array($current->state, ['completed', 'failed', 'cancelled'], true) && $result !== 'new-probe'))) {
                return;
            }
            $started = $state === 'running' ? $now : ($current->started_at ? Carbon::parse($current->started_at, 'UTC') : null);
            $finished = in_array($state, ['completed', 'failed', 'cancelled', 'retried'], true) ? $now : null;
            $duration = $started !== null && $finished !== null ? (int) $started->diffInMilliseconds($finished, true) : null;
            $query->update(['job_id' => $job, 'state' => $state, 'attempts' => $attempts, 'started_at' => $started,
                'finished_at' => $finished, 'duration_ms' => $duration, 'result' => $result, 'updated_at' => $now]);
            DB::table('queue_history_events')->insert(['history_id' => $current->id, 'state' => $state,
                'attempts' => $attempts, 'result' => $result, 'occurred_at' => $now]);
            DB::statement('INSERT INTO queue_history_days (day,job_type,state,events,duration_ms) VALUES (?,?,?,1,?)
                ON DUPLICATE KEY UPDATE events=events+1,duration_ms=duration_ms+?', [$now->toDateString(), $type, $state, $duration ?? 0, $duration ?? 0]);
        }, 3);
    }

    public function maintenance(int $deadline): void
    {
        $live = DB::table('jobs as j')->leftJoin('queue_history as h', 'h.job_id', '=', 'j.id')
            ->whereNull('h.id')->whereIn('j.queue', ['portal-system', 'default'])->orderBy('j.id')->limit(20)
            ->get(['j.id', 'j.queue', 'j.payload', 'j.reserved_at', 'j.attempts']);
        foreach ($live as $job) {
            if (hrtime(true) >= $deadline) {
                return;
            }
            $this->observe(json_decode($job->payload, true) ?: [], $job->queue, $job->id, $job->reserved_at ? 'running' : 'pending', $job->attempts, 'recovered');
        }
        $unconfirmed = DB::table('queue_history as h')->leftJoin('jobs as j', 'j.id', '=', 'h.job_id')->whereNull('j.id')
            ->where('h.queue_name', '<>', 'finance')->whereIn('h.state', ['running', 'pending'])
            ->where('h.updated_at', '<', now()->subMinutes(20))->orderBy('h.updated_at')->limit(20)->get('h.*');
        foreach ($unconfirmed as $missing) {
            if (hrtime(true) >= $deadline) {
                return;
            }
            $this->record($missing->correlation, $missing->job_type, $missing->queue_name, $missing->job_id, 'failed', $missing->attempts, 'unconfirmed');
        }
        $this->prune();
    }

    public function prune(): void
    {
        DB::table('queue_history')->whereIn('state', ['completed', 'failed', 'cancelled', 'retried'])
            ->where('updated_at', '<', now()->subDays(30))->orderBy('updated_at')->limit(150)->delete();
        DB::table('queue_history_days')->where('day', '<', now()->subDays(365)->toDateString())->orderBy('day')->limit(100)->delete();
    }

    public static function isProbe(stdClass $job): bool
    {
        $data = json_decode($job->payload, true);

        return $job->queue === 'portal-system' && ($data['displayName'] ?? null) === RecordQueueProbe::class
            && ($data['data']['commandName'] ?? null) === RecordQueueProbe::class;
    }
}

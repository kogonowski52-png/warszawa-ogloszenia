<?php

namespace App\Modules\System;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

final class RecordQueueProbe implements ShouldQueue
{
    use Queueable;

    public int $timeout = 8;

    public function __construct(public readonly int $window) {}

    public function handle(): void
    {
        DB::table('audit_events')->upsert([
            'event_key' => 'queue-probe:'.$this->window,
            'kind' => 'queue_probe',
            'occurred_at' => now(),
        ], ['event_key'], ['event_key']);
    }
}

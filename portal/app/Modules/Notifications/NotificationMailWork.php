<?php

namespace App\Modules\Notifications;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

final class NotificationMailWork
{
    public function tick(int|float $deadline): void
    {
        $now = now();
        $groups = DB::table('notifications')->whereNull('delivery_id')->where('mail_due_at', '<=', $now)
            ->orderBy('mail_due_at')->limit(80)->get(['id', 'user_id'])->groupBy('user_id')->take(8);
        foreach ($groups as $recipient => $batch) {
            if (hrtime(true) >= $deadline) {
                return;
            }
            DB::transaction(static function () use ($recipient, $batch, $now): void {
                $user = DB::table('users')->where('id', $recipient)->lockForUpdate()->first(['id', 'status', 'email_verified_at']);
                if ($user?->status !== 'active' || ! $user->email_verified_at) {
                    DB::table('notifications')->whereIn('id', $batch->pluck('id'))->update(['mail_due_at' => null]);

                    return;
                }
                $recent = DB::table('notification_deliveries')->where('user_id', $recipient)->where('created_at', '>=', $now->copy()->subMinutes(10))->exists();
                if ($recent) {
                    DB::table('notifications')->whereIn('id', $batch->pluck('id'))->whereNull('delivery_id')
                        ->where('mail_due_at', '<=', $now)->update(['mail_due_at' => $now->copy()->addMinutes(10)]);

                    return;
                }
                $pending = DB::table('notifications')->whereIn('id', $batch->take(25)->pluck('id'))->whereNull('delivery_id')->where('mail_due_at', '<=', $now);
                $ids = (clone $pending)->lockForUpdate()->pluck('id');
                if ($ids->isEmpty()) {
                    return;
                }
                $id = DB::table('notification_deliveries')->insertGetId(['user_id' => $recipient, 'created_at' => $now, 'updated_at' => $now]);
                DB::table('notifications')->whereIn('id', $ids)->update(['delivery_id' => $id]);
                Queue::connection('database')->push((new DeliverNotificationMail($id))->beforeCommit(), '', 'default');
            }, 3);
        }
        DB::transaction(static function () use ($now): void {
            $ids = DB::table('notification_deliveries')->where('state', 'sending')->where('updated_at', '<', $now->copy()->subMinutes(20))
                ->limit(100)->lockForUpdate()->pluck('id');
            DB::table('notification_deliveries')->whereIn('id', $ids)->update(['state' => 'uncertain', 'updated_at' => $now]);
            DB::table('notifications')->whereIn('delivery_id', $ids)->update(['mail_due_at' => null]);
        });
    }
}

<?php

namespace App\Modules\Cms;

use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

final class CmsNewsletterWork
{
    public function tick(int|float $deadline): void
    {
        if (! CmsNewsletter::testMail() || hrtime(true) >= $deadline) {
            return;
        }
        $store = Cache::store('database')->getStore();
        if (! $store instanceof LockProvider) {
            return;
        }
        $mutex = $store->lock('cms-newsletter-planning', 25);
        if (! $mutex->get()) {
            return;
        }
        try {
            DB::transaction(function (): void {
                $query = DB::table('cms_newsletters')->where('state', 'sending')->orderBy('id');
                $campaign = $query->lockForUpdate()->first()
                    ?? DB::table('cms_newsletters')->where('state', 'scheduled')->where('scheduled_at', '<=', now())
                        ->orderBy('scheduled_at')->orderBy('id')->lockForUpdate()->first();
                if (! $campaign) {
                    return;
                }
                $order = DB::table('cms_newsletters')->where('id', $campaign->id);
                $outbox = DB::table('cms_newsletter_deliveries')->where('newsletter_id', $campaign->id);
                (clone $outbox)->where('state', 'sending')->where('updated_at', '<', now()->subMinutes(5))
                    ->limit(20)->update(['state' => 'uncertain', 'updated_at' => now()]);
                if ((clone $outbox)->whereIn('state', ['queued', 'sending'])->count() >= (int) config('cms.newsletter_batch') * 2) {
                    return;
                }
                $maximum = $campaign->max_subscriber_id ?? (int) DB::table('cms_subscribers')->max('id');
                $receivers = DB::table('cms_subscribers')->where('id', '>', $campaign->cursor_id)->where('id', '<=', $maximum)
                    ->whereNull('unsubscribed_at')->whereNull('excluded_at')->whereNotNull('confirmed_at')
                    ->where('confirmed_at', '<=', $campaign->scheduled_at)
                    ->when($campaign->category_id, fn ($q, $id) => $q->where(fn ($set) => $set->whereJsonLength('purposes', 0)->orWhereJsonContains('purposes', (int) $id)))
                    ->when($campaign->location_id, fn ($q, $id) => $q->where(fn ($set) => $set->whereJsonLength('locations', 0)->orWhereJsonContains('locations', (int) $id)))
                    ->orderBy('id')->limit((int) config('cms.newsletter_batch'))->get(['id', 'access_version']);
                foreach ($receivers as $subscriber) {
                    if (DB::table('cms_newsletter_deliveries')->insertOrIgnore(['newsletter_id' => $campaign->id, 'subscriber_id' => $subscriber->id,
                        'state' => 'queued', 'subscriber_version' => $subscriber->access_version, 'updated_at' => now()]) === 1) {
                        Queue::connection('database')->push(new SendCmsNewsletter($campaign->id, $subscriber->id), '', 'portal-newsletter');
                    }
                }
                $state = 'sending';
                if ($receivers->isEmpty() && ! (clone $outbox)->whereIn('state', ['queued', 'sending'])->exists()) {
                    $state = 'complete';
                }
                $order->update(['state' => $state, 'max_subscriber_id' => $maximum, 'cursor_id' => $receivers->last()->id ?? $maximum,
                    'finished_at' => $state === 'complete' ? now() : null]);
            }, 3);
        } finally {
            $mutex->release();
        }
    }

    public function prune(): void
    {
        DB::table('cms_newsletter_links')->where('expires_at', '<', now()->subDay())->orderBy('expires_at')->limit(120)->delete();
        DB::table('cms_api_actions')->where('created_at', '<', now()->subDays(7))->orderBy('created_at')->limit(100)->delete();
        DB::table('cms_subscribers')->whereNull('confirmed_at')->whereNull('excluded_at')->whereNull('unsubscribed_at')
            ->where('requested_at', '<', now()->subDays(7))->limit(20)->delete();
    }
}

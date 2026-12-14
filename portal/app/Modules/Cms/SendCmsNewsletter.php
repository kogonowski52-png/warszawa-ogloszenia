<?php

namespace App\Modules\Cms;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

final class SendCmsNewsletter implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 6;

    public function __construct(public int $newsletter, public int $subscriber)
    {
        $this->beforeCommit();
    }

    public function handle(): void
    {
        $delivery = DB::table('cms_newsletter_deliveries')->where(['newsletter_id' => $this->newsletter, 'subscriber_id' => $this->subscriber]);
        if ((clone $delivery)->where('state', 'queued')->update(['state' => 'sending', 'updated_at' => now()]) !== 1) {
            return;
        }
        try {
            // Reserve outside this transaction so an interrupted SMTP exchange cannot be retried automatically.
            DB::transaction(function () use ($delivery): void {
                $receipt = (clone $delivery)->lockForUpdate()->firstOrFail();
                $owner = DB::table('cms_subscribers')->where('id', $this->subscriber)->lockForUpdate()->firstOrFail();
                $campaign = DB::table('cms_newsletters')->where('id', $this->newsletter)->firstOrFail();
                if (! CmsNewsletter::testMail() || $campaign->state !== 'sending' || ! $owner->confirmed_at || $owner->unsubscribed_at
                    || $owner->excluded_at || $owner->access_version !== $receipt->subscriber_version) {
                    $delivery->update(['state' => 'skipped', 'updated_at' => now()]);

                    return;
                }
                $cancel = CmsNewsletter::link($owner, 'unsubscribe', 60 * 24 * 90);
                $preferences = CmsNewsletter::link($owner, 'preferences', 60 * 24 * 90);
                Mail::to(Crypt::decryptString($owner->email_cipher))->send(new EditorialMail(
                    $campaign->subject, Cms::decode($campaign->body), $campaign->template, $cancel, $preferences,
                ));
                $delivery->update(['state' => 'accepted', 'updated_at' => now()]);
            });
        } catch (Throwable) {
            // The SMTP server may have accepted the message before the connection failed.
            $delivery->update(['state' => 'uncertain', 'updated_at' => now()]);
            Cms::audit('newsletter.smtp_error', detail: (string) $this->newsletter);
        }
    }
}

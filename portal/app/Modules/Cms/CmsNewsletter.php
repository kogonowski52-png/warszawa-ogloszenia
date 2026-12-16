<?php

namespace App\Modules\Cms;

use App\Modules\Identity\AccountTokens;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

final class CmsNewsletter
{
    private const CONSENT = 'newsletter-15.1';

    public static function testMail(): bool
    {
        return app()->environment(['local', 'testing']) && config('cms.test_mail') === true && ! empty(Cms::settings()['newsletter']);
    }

    private static function digest(string $email): string
    {
        return hash_hmac('sha256', 'newsletter:'.mb_strtolower(trim($email)), (string) config('app.key'));
    }

    public static function subscribe(string $email, array $categories, array $locations): void
    {
        if (! self::testMail()) {
            return;
        }
        DB::transaction(function () use ($email, $categories, $locations): void {
            $digest = self::digest($email);
            DB::table('cms_subscribers')->insertOrIgnore(['public_id' => (string) Str::ulid(), 'email_digest' => $digest,
                'email_cipher' => Crypt::encryptString(mb_strtolower(trim($email))), 'purposes' => Cms::json($categories), 'locations' => Cms::json($locations),
                'consent_version' => self::CONSENT, 'requested_at' => now()]);
            $query = DB::table('cms_subscribers')->where('email_digest', $digest);
            $row = (clone $query)->lockForUpdate()->firstOrFail();
            if ($row->excluded_at || ($row->confirmed_at && ! $row->unsubscribed_at)
                || DB::table('cms_newsletter_links')->where(['subscriber_id' => $row->id, 'purpose' => 'confirm'])
                    ->where('created_at', '>=', now()->subMinutes(10))->exists()) {
                return;
            }
            $query->update(['purposes' => Cms::json($categories), 'locations' => Cms::json($locations),
                'requested_at' => now(), 'confirmed_at' => null, 'consent_version' => self::CONSENT]);
            self::consent($row->id, 'requested');
            $link = self::link($row, 'confirm', 1440);
            AccountTokens::notify($email, 'Potwierdź zapis do newslettera', 'Potwierdź zapis w portalu. Możesz zmienić preferencje i zrezygnować w każdej chwili.', $link);
        }, 3);
    }

    public static function link(stdClass $subscriber, string $purpose, int $minutes): string
    {
        $raw = Str::random(48);
        DB::table('cms_newsletter_links')->insert(['subscriber_id' => $subscriber->id, 'digest' => hash('sha256', $raw),
            'access_version' => $subscriber->access_version, 'purpose' => $purpose, 'created_at' => now(), 'expires_at' => now()->addMinutes($minutes)]);

        return rtrim((string) config('app.url'), '/').route('cms.newsletter.token', absolute: false).'#'.$raw;
    }

    public static function exchange(Request $request, string $value): stdClass
    {
        $digest = hash('sha256', $value);
        $lookup = DB::table('cms_newsletter_links')->where('digest', $digest)->first(['subscriber_id']);
        abort_unless($lookup !== null, 404);
        $row = DB::transaction(function () use ($digest, $lookup): stdClass {
            $query = DB::table('cms_subscribers')->where('id', $lookup->subscriber_id);
            $subscriber = (clone $query)->lockForUpdate()->firstOrFail();
            $linkQuery = DB::table('cms_newsletter_links')->where('digest', $digest);
            $token = (clone $linkQuery)->lockForUpdate()->first();
            abort_unless($token && ! $token->used_at && $token->expires_at > now()->toDateTimeString()
                && (int) $token->access_version === (int) $subscriber->access_version, 404);
            if ($token->purpose === 'confirm') {
                abort_if($subscriber->excluded_at, 404);
                $query->update(['confirmed_at' => now(), 'unsubscribed_at' => null, 'access_version' => $subscriber->access_version + 1]);
                self::consent($subscriber->id, 'confirmed');
            }
            if ($token->purpose === 'unsubscribe' && ! $subscriber->unsubscribed_at) {
                $query->update(['unsubscribed_at' => now(), 'access_version' => $subscriber->access_version + 1]);
                self::consent($subscriber->id, 'withdrawn');
            }
            $linkQuery->update(['used_at' => now()]);

            return $query->firstOrFail();
        }, 3);
        $request->session()->regenerate(true);
        $request->session()->put('cms.newsletter', ['id' => $row->id, 'version' => $row->access_version, 'until' => now()->addMinutes(30)->timestamp]);

        return $row;
    }

    public static function session(Request $request): ?stdClass
    {
        $proof = $request->session()->get('cms.newsletter');
        if (! is_array($proof) || $proof['until'] <= now()->timestamp) {
            return null;
        }

        return DB::table('cms_subscribers')->where(['id' => $proof['id'], 'access_version' => $proof['version']])->first();
    }

    public static function setPreferences(Request $request, array $categories, array $locations, bool $stop): void
    {
        $actor = self::session($request);
        abort_unless($actor !== null, 404);
        DB::transaction(function () use ($actor, $categories, $locations, $stop): void {
            $query = DB::table('cms_subscribers')->where(['id' => $actor->id, 'access_version' => $actor->access_version]);
            $current = (clone $query)->lockForUpdate()->firstOrFail();
            if ($stop && ! $current->unsubscribed_at) {
                $query->update(['unsubscribed_at' => now(), 'access_version' => $current->access_version + 1]);
                self::consent($current->id, 'withdrawn');
            } elseif (! $stop && ! $current->unsubscribed_at && ! $current->excluded_at) {
                $query->update(['purposes' => Cms::json($categories), 'locations' => Cms::json($locations)]);
                self::consent($current->id, 'preferences');
            }
        }, 3);
    }

    private static function consent(int $id, string $action): void
    {
        DB::table('cms_newsletter_consents')->insert(['subscriber_id' => $id, 'version_label' => self::CONSENT, 'action' => $action, 'recorded_at' => now()]);
    }
}

<?php

namespace App\Modules\GuestPublications;

use App\Modules\Users\User;
use Illuminate\Support\Facades\DB;

final class GuestSettings
{
    public const TERMS = '14.1-2026-12';

    public const DEFAULTS = [
        'listings' => true,
        'requests' => true,
        'contact' => true,
        'payments' => false,
        'captcha' => false,
        'mail_per_hour' => 12,
        'categories' => [],
        'daily' => 5,
        'monthly' => 15,
        'drafts' => 6,
        'images' => 8,
        'link_minutes' => 30,
        'draft_hours' => 48,
        'technical_days' => 30,
    ];

    /** @return array<string,mixed> */
    public static function get(bool $locked = false): array
    {
        $options = DB::table('guest_publication_settings')->where('id', 1)
            ->when($locked, fn ($query) => $query->sharedLock())->value('options');

        return array_replace(self::DEFAULTS, json_decode((string) $options, true) ?? []);
    }

    public static function categoryAllowed(int $category, string $kind, bool $locked = false): bool
    {
        $settings = self::get($locked);

        return $settings[$kind] && ($settings['categories'] === [] || in_array($category, $settings['categories'], true));
    }

    /**
     * The caller holds the owner's row lock. Successful cycles remain chargeable
     * after removal, expiry or claim. Requests consume once when first published.
     */
    public static function hasPublicationCapacity(GuestOwner $owner, bool $locked): bool
    {
        $settings = self::get($locked);
        $history = GuestOwner::query()->where('email_digest', $owner->email_digest)->select('id');
        $accounts = User::query()->where('email', $owner->email_cipher)->select('id');
        foreach (['daily' => now()->subDay(), 'monthly' => now()->subDays(30)] as $limit => $since) {
            $cycles = DB::table('listing_publications')->where('created_at', '>=', $since)
                ->where(fn ($query) => $query->whereIn('guest_owner_id', $history)->orWhereIn('user_id', $accounts))->count();
            $jobs = DB::table('service_requests')->where('published_at', '>=', $since)->where(fn ($query) => $query
                ->whereIn('guest_owner_id', $history)->orWhereIn('guest_origin_id', $history)->orWhereIn('owner_id', $accounts))->count();
            if ($cycles + $jobs >= (int) $settings[$limit]) {
                return false;
            }
        }

        return true;
    }
}

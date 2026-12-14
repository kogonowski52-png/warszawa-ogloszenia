<?php

namespace App\Modules\GuestPublications;

use Illuminate\Support\Facades\DB;

final class GuestSettings
{
    public const TERMS = '14.1-2026-12';

    public const DEFAULTS = [
        'listings' => true,
        'requests' => true,
        'contact' => true,
        'payments' => false,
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
        foreach (['daily' => now()->subDay(), 'monthly' => now()->subDays(30)] as $limit => $since) {
            $cycles = DB::table('listing_publications')->where('guest_owner_id', $owner->id)->where('created_at', '>=', $since)->count();
            $jobs = DB::table('service_requests')->where('guest_owner_id', $owner->id)->where('published_at', '>=', $since)->count();
            if ($cycles + $jobs >= (int) $settings[$limit]) {
                return false;
            }
        }

        return true;
    }
}

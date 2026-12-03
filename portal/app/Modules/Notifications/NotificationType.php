<?php

namespace App\Modules\Notifications;

enum NotificationType: string
{
    case Message = 'message';
    case ListingApproved = 'listing.approved';
    case ListingRejected = 'listing.rejected';
    case ListingChanges = 'listing.changes';
    case ListingPublished = 'listing.published';
    case ListingExpiring = 'listing.expiring';
    case ListingExpired = 'listing.expired';
    case ListingRenewed = 'listing.renewed';
    case Favorite = 'favorite.status';
    case SavedSearch = 'search.match';
    case Security = 'account.security';
    case Announcement = 'portal.announcement';
    case SecurityAnnouncement = 'portal.security';

    public function topic(): string
    {
        return match ($this) {
            self::Message => 'messages',
            self::Favorite => 'favorites',
            self::SavedSearch => 'searches',
            self::Announcement => 'portal',
            self::Security, self::SecurityAnnouncement => 'security',
            default => 'listings',
        };
    }

    public function title(): string
    {
        return match ($this) {
            self::Message => 'Nowa wiadomość',
            self::ListingApproved => 'Ogłoszenie zostało zatwierdzone',
            self::ListingRejected => 'Ogłoszenie zostało odrzucone',
            self::ListingChanges => 'Ogłoszenie wymaga poprawy',
            self::ListingPublished => 'Ogłoszenie jest opublikowane',
            self::ListingExpiring => 'Ogłoszenie wkrótce wygaśnie',
            self::ListingExpired => 'Ogłoszenie wygasło',
            self::ListingRenewed => 'Rozpoczęto odnowienie ogłoszenia',
            self::Favorite => 'Zmienił się status obserwowanego ogłoszenia',
            self::SavedSearch => 'Nowe ogłoszenia pasują do wyszukiwania',
            self::Security => 'Zmiana ustawień bezpieczeństwa',
            self::Announcement => 'Komunikat portalu',
            self::SecurityAnnouncement => 'Komunikat bezpieczeństwa',
        };
    }

    public function url(?string $reference): string
    {
        return match ($this->topic()) {
            'messages' => $reference ? route('messages.show', $reference) : route('messages.index'),
            'favorites' => route('favorites'),
            'searches' => route('search.saved'),
            'security' => $this === self::Security ? route('security.index') : route('notifications.index'),
            'portal' => route('notifications.index'),
            default => route('listings.mine'),
        };
    }
}

<?php

namespace App\Modules\Notifications;

use App\Modules\Companies\CompanyData;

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
    case SupportUpdate = 'support.update';
    case Announcement = 'portal.announcement';
    case SecurityAnnouncement = 'portal.security';
    case CompanyProfile = 'company.profile';
    case CompanyInquiry = 'company.inquiry';
    case CompanyUpdate = 'company.update';
    case CompanyReview = 'company.review';

    case RequestCustomer = 'request.customer';
    case RequestCompany = 'request.company';
    case RequestMatch = 'request.match';

    case FinanceUpdate = 'finance.update';
    case MonetizationPlan = 'mon.plan';
    case MonetizationPromotion = 'mon.promotion';
    case MonetizationCredits = 'mon.credits';
    case AdvertisingCampaign = 'ad.campaign';
    case EditorialUpdate = 'editorial.update';

    public function topic(): string
    {
        return match ($this) {
            self::Message => 'messages',
            self::Favorite, self::CompanyUpdate => 'favorites',
            self::CompanyProfile, self::CompanyInquiry, self::CompanyReview => 'business',
            self::SavedSearch => 'searches',
            self::RequestMatch, self::RequestCustomer, self::RequestCompany => 'jobs',
            self::Announcement, self::EditorialUpdate => 'portal',
            self::AdvertisingCampaign => 'advertising',
            self::Security, self::SecurityAnnouncement, self::SupportUpdate => 'security',
            self::FinanceUpdate, self::MonetizationPlan, self::MonetizationPromotion, self::MonetizationCredits => 'finance',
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
            self::SupportUpdate => 'Nowa aktywność w zgłoszeniu pomocy',
            self::Announcement => 'Komunikat portalu',
            self::SecurityAnnouncement => 'Komunikat bezpieczeństwa',
            self::CompanyProfile => 'Zmiana dotycząca firmy',
            self::CompanyInquiry => 'Nowa wiadomość do firmy',
            self::CompanyUpdate => 'Obserwowana firma zaktualizowała wizytówkę',
            self::CompanyReview => 'Sprawa dotycząca firmy lub opinii',
            self::RequestCustomer => 'Nowa aktywność w Twoim zleceniu',
            self::RequestCompany => 'Zmiana dotycząca oferty wykonawcy',
            self::RequestMatch => 'Nowe dopasowane zlecenie',
            self::FinanceUpdate => 'Rozliczenia '.config('app.name'),
            self::MonetizationPlan => 'Okres dostępu firmy',
            self::MonetizationPromotion => 'Promocja '.config('app.name'),
            self::MonetizationCredits => 'Pakiety '.config('app.name'),
            self::AdvertisingCampaign => 'Kampania reklamowa',
            self::EditorialUpdate => 'Nowa decyzja lub zadanie redakcyjne',
        };
    }

    public function url(?string $reference): string
    {
        if ($this === self::EditorialUpdate) {
            return $reference ? route('admin.cms.edit', $reference) : route('admin.cms.index');
        }
        if ($this === self::SupportUpdate) {
            return $reference ? route('support.show', $reference) : route('support.index');
        }
        if (in_array($this, [self::MonetizationPlan, self::MonetizationCredits], true) && $reference !== null) {
            return route('monetization.company', $reference);
        }
        if (in_array($this, [self::MonetizationPromotion, self::MonetizationCredits], true)) {
            return route('monetization.wallet');
        }
        if ($this === self::CompanyUpdate && $reference !== null) {
            $site = CompanyData::publicQuery()->where('c.public_id', $reference)->first();

            return $site ? CompanyData::url($site) : route('companies.favorites');
        }
        if ($this === self::CompanyInquiry && $reference !== null) {
            return route('business.inbox', $reference);
        }
        if ($this === self::CompanyReview) {
            return route('companies.myCases');
        }

        if ($reference !== null && $this->topic() === 'jobs') {
            return $this === self::RequestCustomer ? route('jobs.customer', $reference) : route('jobs.business.index', $reference);
        }

        return match ($this->topic()) {
            'messages' => $reference ? route('messages.show', $reference) : route('messages.index'),
            'favorites' => route('favorites'),
            'searches' => route('search.saved'),
            'security' => $this === self::Security ? route('security.index') : route('notifications.index'),
            'portal' => route('notifications.index'),
            'business' => route('business.index'),
            'finance' => $reference ? route('finance.order', $reference) : route('finance.orders'),
            'advertising' => $reference ? route('ads.details', $reference) : route('ads.index'),
            default => route('listings.mine'),
        };
    }
}

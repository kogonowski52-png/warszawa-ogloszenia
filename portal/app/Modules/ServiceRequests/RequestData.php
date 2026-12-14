<?php

namespace App\Modules\ServiceRequests;

use App\Modules\GuestPublications\GuestJobs;
use App\Modules\GuestPublications\GuestOwner;
use App\Modules\Identity\AccountTokens;
use App\Modules\Listings\ListingPrice;
use App\Modules\Notifications\NotificationType;
use App\Modules\Notifications\Notify;
use App\Modules\Users\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

final class RequestData
{
    public const STATES = ['draft' => 'Wersja robocza', 'pending' => 'W moderacji', 'changes' => 'Do poprawy', 'rejected' => 'Odrzucone',
        'active' => 'Przyjmuje oferty', 'paused' => 'Wstrzymane', 'closed' => 'Zamknięte dla ofert', 'selected' => 'Wykonawca wybrany',
        'in_progress' => 'W realizacji', 'submitted' => 'Zgłoszone jako wykonane', 'completed' => 'Realizacja potwierdzona',
        'cancelled' => 'Anulowane', 'expired' => 'Wygasłe', 'archived' => 'Archiwalne'];

    public const SCHEDULES = ['urgent' => 'Pilne', 'soon' => 'Możliwie szybko', 'specific' => 'Konkretny dzień', 'range' => 'Przedział dat',
        'flexible' => 'Elastyczny harmonogram', 'agreed' => 'Termin do uzgodnienia'];

    public const PRICES = ['quote' => 'Wycena indywidualna', 'fixed' => 'Kwota stała', 'range' => 'Przedział', 'max' => 'Kwota maksymalna',
        'estimate' => 'Kwota orientacyjna', 'hour' => 'Za godzinę', 'm2' => 'Za m²', 'linear' => 'Za metr bieżący',
        'day' => 'Za dzień', 'piece' => 'Za sztukę'];

    public const CONTACT = ['email' => 'Adres e-mail', 'phone' => 'Telefon', 'address' => 'Dokładny adres prac', 'photos' => 'Zdjęcia prywatne'];

    public const PUBLIC_STATES = ['active', 'closed', 'selected', 'in_progress', 'submitted', 'completed'];

    /** @param array<mixed> $data */
    public static function json(array $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    /** @return array<string,mixed> */
    public static function decode(?string $json): array
    {
        return $json === null ? [] : json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    }

    /** @return array<string,mixed> */
    public static function options(): array
    {
        return Cache::remember('jobs.settings', 30, static fn (): array => self::decode(DB::table('request_market_settings')->where('id', 1)->value('options')));
    }

    public static function publicQuery(): Builder
    {
        return DB::table('service_requests as j')->where('j.public_listing', true)->whereIn('j.state', self::PUBLIC_STATES)
            ->whereNotNull('j.published_at')
            ->where(static fn ($q) => $q->whereNotNull('j.owner_id')->orWhereNotNull('j.guest_verified_at'))
            ->where(static fn ($q) => $q->where('j.state', '<>', 'active')->orWhere('j.closes_at', '>', now()));
    }

    public static function publicRow(string $id): stdClass
    {
        $row = self::publicQuery()->where('j.public_id', $id)->first(['j.*']);
        abort_unless($row !== null, 404);

        return $row;
    }

    public static function row(string $id, bool $lock = false): stdClass
    {
        $query = DB::table('service_requests')->where('public_id', $id);
        $row = ($lock ? $query->lockForUpdate() : $query)->first();
        abort_unless($row !== null, 404);

        return $row;
    }

    public static function customer(string $id, User $actor, bool $lock = false): stdClass
    {
        $row = self::row($id, $lock);
        abort_unless($row->owner_id === $actor->id, 404);

        return $row;
    }

    public static function currentCustomer(Request $request, string $id, bool $lock = false): stdClass
    {
        if (! $request->routeIs('guest.job.*')) {
            return self::customer($id, $request->user(), $lock);
        }
        $row = self::row($id, $lock);
        GuestJobs::actor($request, $row);

        return $row;
    }

    public static function customerActor(Request $request, stdClass $job): User|GuestOwner
    {
        return $request->routeIs('guest.job.*') ? GuestJobs::actor($request, $job) : $request->user();
    }

    public static function customerUserId(stdClass $job): ?int
    {
        if ($job->owner_id !== null || $job->guest_owner_id === null) {
            return $job->owner_id;
        }

        $owner = GuestOwner::query()->find($job->guest_owner_id);

        return $owner?->email_cipher !== null ? User::query()->where('email', $owner->email_cipher)->value('id') : null;
    }

    public static function notice(Notify $notify, stdClass $job, string $key, string $subject = 'Zmieniono status zlecenia'): void
    {
        if ($job->owner_id !== null) {
            $notify->record($job->owner_id, NotificationType::RequestCustomer, $key, $job->public_id, $subject);

            return;
        }
        $owner = GuestOwner::query()->find($job->guest_owner_id);
        if ($owner?->email_verified_at && $owner->isAvailable()) {
            AccountTokens::notify($owner->email_cipher, $subject, 'Szczegóły są dostępne w prywatnym panelu zlecenia.', route('guest.index'));
        }
    }

    public static function slug(string $title): string
    {
        return Str::substr(Str::slug($title), 0, 90) ?: 'zlecenie';
    }

    public static function url(stdClass $job): string
    {
        return route('jobs.show', (($job->slug ?? null) ?: 'zlecenie').'-'.$job->public_id);
    }

    public static function accepts(stdClass $job): bool
    {
        return $job->state === 'active' && $job->closes_at > now()->toDateTimeString();
    }

    public static function price(?string $mode, ?int $low, ?int $high): string
    {
        if ($low === null && $high === null) {
            return self::PRICES['quote'];
        }

        return match ($mode) {
            'max' => 'do '.ListingPrice::format($high ?? $low),
            'estimate' => 'około '.ListingPrice::format($low ?? $high),
            'linear' => ListingPrice::format($low ?? $high).' / mb',
            default => ListingPrice::label($mode ?? 'fixed', $low ?? $high, $high),
        };
    }

    /** @return array<string,string> */
    public static function privateContact(int $id): array
    {
        $cipher = DB::table('request_private_details')->where('request_id', $id)->value('cipher');

        return $cipher === null ? [] : self::decode(Crypt::decryptString($cipher));
    }

    /** @param array<mixed> $details */
    public static function event(stdClass $job, User|GuestOwner|null $actor, string $kind, ?string $next = null, array $details = []): void
    {
        DB::table('request_events')->insert(['request_id' => $job->id, 'actor_id' => $actor instanceof User ? $actor->id : null, 'kind' => $kind,
            'previous_state' => $job->state, 'next_state' => $next, 'details' => $details === [] ? null : self::json($details), 'created_at' => now()]);
        if ($actor instanceof GuestOwner) {
            GuestOwner::audit($actor->id, 'job.'.$kind, 'request:'.$job->id);
        }
    }

    public static function eventLabel(string $kind): string
    {
        return match ($kind) {
            'submitted' => 'Zlecenie przekazano do moderacji',
            'moderation.approve' => 'Zatwierdzono publikację',
            'moderation.changes' => 'Zlecenie wymaga poprawy',
            'moderation.reject' => 'Odrzucono zgłoszoną wersję',
            'moderation.pause', 'customer.pause' => 'Wstrzymano publikację',
            'customer.close' => 'Zakończono przyjmowanie ofert',
            'customer.reopen', 'contractor.withdrawn', 'contractor.timed_out' => 'Ponownie otwarto zlecenie',
            'customer.cancel' => 'Anulowano zlecenie',
            'customer.archive' => 'Zarchiwizowano zlecenie',
            'offer.sent' => 'Złożono ofertę',
            'offer.viewed' => 'Wyświetlono ofertę',
            'offer.revised' => 'Zaktualizowano ofertę',
            'offer.negotiating' => 'Otwarto rozmowę o ofercie',
            'offer.withdrawn' => 'Wycofano ofertę',
            'offer.rejected' => 'Odrzucono ofertę',
            'offer.waiting' => 'Oferta czeka na odpowiedź',
            'contractor.chosen' => 'Wybrano wykonawcę',
            'contractor.acknowledge' => 'Firma potwierdziła przyjęcie',
            'contractor.report' => 'Firma zgłosiła wykonanie prac',
            'contractor.finish' => 'Klient potwierdził realizację',
            'contractor.propose' => 'Zaproponowano nowy termin',
            'contractor.agree' => 'Uzgodniono nowy termin',
            'case.opened' => 'Otwarto sprawę w obsłudze',
            'match.invited' => 'Zaproszono wykonawcę',
            'consent.granted' => 'Udostępniono zakres danych',
            'consent.revoked' => 'Cofnięto dostęp do danych',
            'contact.viewed' => 'Firma odczytała udostępnione dane',
            'expired' => 'Zlecenie wygasło',
            default => 'Zaktualizowano zlecenie',
        };
    }

    public static function update(int $id, array $changes): void
    {
        DB::table('service_requests')->where('id', $id)->update($changes + ['updated_at' => now()]);
    }
}

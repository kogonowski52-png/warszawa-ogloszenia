<?php

namespace App\Modules\Cms;

use App\Modules\Notifications\NotificationType;
use App\Modules\Notifications\Notify;
use App\Modules\Users\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

final class Cms
{
    public const TYPES = [
        'news' => ['Aktualność', 'aktualnosci', 'NewsArticle'],
        'article' => ['Artykuł', 'artykuly', 'Article'],
        'guide' => ['Poradnik', 'poradniki', 'BlogPosting'],
        'event' => ['Wydarzenie', 'wydarzenia', 'Event'],
        'interview' => ['Wywiad', 'artykuly', 'Article'],
        'company' => ['Prezentacja firmy', 'artykuly', 'Article'],
        'sponsored' => ['Artykuł sponsorowany', 'artykuly', 'Article'],
        'ranking' => ['Ranking', 'artykuly', 'Article'],
        'roundup' => ['Zestawienie', 'artykuly', 'Article'],
        'announcement' => ['Komunikat', 'aktualnosci', 'NewsArticle'],
        'page' => ['Strona informacyjna', 'strony', null],
        'help' => ['Strona pomocy', 'strony', null],
        'legal' => ['Strona prawna', 'strony', null],
        'marketing' => ['Strona marketingowa', 'strony', null],
    ];

    public const STATES = ['draft' => 'Szkic', 'review' => 'Do weryfikacji', 'changes' => 'Do poprawy',
        'approved' => 'Zaakceptowany', 'scheduled' => 'Zaplanowany', 'published' => 'Opublikowany',
        'paused' => 'Wstrzymany', 'archived' => 'Zarchiwizowany'];

    public const SECTIONS = [
        'aktualnosci' => 'Aktualności', 'artykuly' => 'Artykuły', 'poradniki' => 'Poradniki',
        'wydarzenia' => 'Wydarzenia', 'strony' => 'Informacje',
    ];

    public const PERMISSIONS = ['access', 'author', 'edit', 'review', 'publish', 'legal', 'taxonomy',
        'seo', 'newsletters', 'sources', 'comments', 'settings'];

    public const LEGAL = ['terms' => 'Regulamin portalu', 'privacy' => 'Polityka prywatności', 'cookies' => 'Polityka cookies',
        'finance' => 'Regulamin płatnych usług', 'advertising' => 'Informacje dla reklamodawców',
        'business' => 'Informacje dla przedsiębiorców', 'moderation' => 'Zasady moderacji', 'listings' => 'Zasady publikacji ogłoszeń'];

    public static function settings(): array
    {
        return self::decode(DB::table('cms_settings')->where('id', 1)->value('options'));
    }

    public static function operator(Request $request): User
    {
        $actor = $request->user();
        abort_unless($actor instanceof User && $actor->isAvailable() && $actor->hasVerifiedEmail(), 403);

        return $actor;
    }

    public static function entry(string $identifier, bool $lock = false): stdClass
    {
        return DB::table('cms_entries')->where('public_id', $identifier)
            ->when($lock, fn ($query) => $query->lockForUpdate())->firstOrFail();
    }

    public static function readAccess(User $actor, stdClass $entry): void
    {
        abort_unless((int) $entry->owner_id === $actor->id || (int) $entry->editor_id === $actor->id
            || $actor->canAny(['cms.edit', 'cms.review', 'cms.publish', 'cms.legal', 'cms.seo']), 404);
    }

    public static function editAccess(User $actor, stdClass $entry): void
    {
        self::readAccess($actor, $entry);
        abort_unless($actor->can('cms.edit') || ($actor->can('cms.author') && (int) $entry->owner_id === $actor->id), 403);
    }

    public static function revision(stdClass $entry, ?int $number = null): stdClass
    {
        return DB::table('cms_versions')->where(['entry_id' => $entry->id, 'number' => $number ?? $entry->version])->firstOrFail();
    }

    public static function audit(string $action, ?stdClass $entry = null, ?User $actor = null, string $detail = ''): int
    {
        return DB::table('cms_events')->insertGetId(['entry_id' => $entry?->id, 'version' => $entry?->version,
            'actor_id' => $actor?->id, 'action' => $action, 'detail' => mb_substr($detail, 0, 500), 'created_at' => now()]);
    }

    public static function notify(stdClass $entry, int $event, string $label, int $actor = 0): void
    {
        $recipients = array_diff(array_unique([(int) $entry->owner_id, (int) $entry->editor_id]), [0, $actor]);
        foreach ($recipients as $recipient) {
            app(Notify::class)->record($recipient, NotificationType::EditorialUpdate, 'cms:'.$event, $entry->public_id, $label, email: false);
        }
    }

    public static function json(array $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public static function decode(?string $data): array
    {
        return $data === null ? [] : json_decode($data, true, flags: JSON_THROW_ON_ERROR);
    }

    public static function url(?string $url, bool $local = false): ?string
    {
        if ($url === null || $url === '') {
            return null;
        }
        if (preg_match('/[\x00-\x20\x7f\\\\]/', $url) || strlen($url) > 500) {
            return null;
        }
        if ($local && str_starts_with($url, '/') && ! str_starts_with($url, '//') && ! preg_match('/%2f|%5c/i', $url)) {
            return $url;
        }
        $parts = parse_url($url);

        return is_array($parts) && ($parts['scheme'] ?? '') === 'https' && isset($parts['host'])
            && ! isset($parts['user']) && ! isset($parts['pass']) && filter_var($url, FILTER_VALIDATE_URL) ? $url : null;
    }

    public static function at(?string $local, ?string $offset = null, string $field = 'at'): ?CarbonImmutable
    {
        if ($local === null || $local === '') {
            return null;
        }
        $wall = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $local, 'UTC');
        if (! $wall || $wall->format('Y-m-d\TH:i') !== $local) {
            throw ValidationException::withMessages([$field => 'Wpisz poprawną datę i godzinę.']);
        }
        $timezone = new \DateTimeZone((string) config('installation.display_timezone', 'Europe/Warsaw'));
        $stamp = $wall->timestamp;
        $matches = [];
        foreach ($timezone->getTransitions($stamp - 86400, $stamp + 86400) ?: [] as $transition) {
            $candidate = CarbonImmutable::createFromTimestampUTC($stamp - $transition['offset'])->setTimezone($timezone);
            if ($candidate->format('Y-m-d\TH:i') === $local && ($offset === null || $offset === $candidate->format('P'))) {
                $matches[$candidate->timestamp] = $candidate->utc();
            }
        }
        if (count($matches) !== 1) {
            throw ValidationException::withMessages([$field => $matches === []
                ? 'Ta godzina nie występuje w wybranej strefie i z podanym przesunięciem.'
                : 'Ta godzina występuje dwa razy. Wybierz przesunięcie UTC.']);
        }

        return reset($matches);
    }
}

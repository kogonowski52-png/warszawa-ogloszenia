<?php

namespace App\Modules\Support;

use App\Modules\Identity\AccountTokens;
use App\Modules\Notifications\NotificationType;
use App\Modules\Notifications\Notify;
use App\Modules\Security\SafeImageEncoder;
use App\Modules\Users\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use stdClass;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class Tickets
{
    public const CATEGORIES = ['account' => 'Problemy z kontem', 'login' => 'Logowanie', 'listing' => 'Ogłoszenia',
        'images' => 'Zdjęcia', 'jobs' => 'Zlecenia', 'companies' => 'Firmy', 'payments' => 'Płatności', 'invoices' => 'Faktury',
        'ads' => 'Reklamy', 'technical' => 'Problemy techniczne', 'privacy' => 'Prywatność', 'other' => 'Inne'];

    public const STATES = ['new' => 'Nowe', 'assigned' => 'Przydzielone', 'working' => 'W trakcie',
        'waiting_user' => 'Oczekuje na użytkownika', 'waiting_decision' => 'Oczekuje na decyzję',
        'resolved' => 'Rozwiązane', 'closed' => 'Zamknięte', 'reopened' => 'Ponownie otwarte'];

    public const PRIORITIES = ['normal' => 'Zwykły', 'high' => 'Wysoki', 'urgent' => 'Pilny'];

    public const REFERENCES = ['listing' => 'Ogłoszenie', 'company' => 'Firma', 'job' => 'Zlecenie',
        'order' => 'Zamówienie', 'invoice' => 'Dokument sprzedaży', 'campaign' => 'Kampania'];

    public const STAFF_TRANSITIONS = [
        'new' => ['assigned', 'working', 'waiting_user', 'waiting_decision', 'resolved', 'closed'],
        'assigned' => ['working', 'waiting_user', 'waiting_decision', 'resolved', 'closed'],
        'working' => ['assigned', 'waiting_user', 'waiting_decision', 'resolved', 'closed'],
        'waiting_user' => ['assigned', 'working', 'waiting_decision', 'resolved', 'closed'],
        'waiting_decision' => ['assigned', 'working', 'waiting_user', 'resolved', 'closed'],
        'resolved' => ['closed', 'reopened'], 'closed' => ['reopened'],
        'reopened' => ['assigned', 'working', 'waiting_user', 'waiting_decision', 'resolved', 'closed'],
    ];

    public const IMAGE_RULES = 'nullable|file|max:4096|mimetypes:image/jpeg,image/png,image/webp';

    public static function customer(Request $request): ?User
    {
        $user = $request->user();

        return $user instanceof User && $user->isAvailable() && $user->email_verified_at ? $user : null;
    }

    public static function entry(string $id): Builder
    {
        return DB::table('support_tickets')->where('public_id', $id)->whereNotNull('verified_at');
    }

    public static function scope(Request $request, string $id): Builder
    {
        $customer = self::customer($request);
        $guest = $request->session()->get('support.access');
        $guestAccess = is_array($guest) && $guest['ticket'] === $id && $guest['until'] > now()->timestamp;
        $query = self::entry($id);
        abort_unless($customer !== null || $guestAccess, 404);

        return $query->where(static function (Builder $allowed) use ($guestAccess, $customer): void {
            if ($guestAccess) {
                $allowed->whereNotNull('guest_email');
            }
            if ($customer !== null) {
                $allowed->orWhere('owner_id', $customer->id);
            }
        });
    }

    public static function ownReference(string $type, string $id, User $owner): void
    {
        $query = match ($type) {
            'listing' => DB::table('listings')->where('owner_id', $owner->id),
            'company' => DB::table('company_sites')->where('owner_id', $owner->id),
            'job' => DB::table('service_requests')->where('owner_id', $owner->id),
            'order' => DB::table('finance_orders')->where('user_id', $owner->id),
            'invoice' => DB::table('finance_documents')->whereIn('order_id', DB::table('finance_orders')->where('user_id', $owner->id)->select('id')),
            'campaign' => DB::table('ad_campaigns')->whereIn('advertiser_id', DB::table('ad_advertisers')->where('owner_id', $owner->id)->select('id')),
            default => throw ValidationException::withMessages(['related_type' => 'Wybierz rodzaj rekordu.']),
        };
        if (! $query->where('public_id', $id)->exists()) {
            throw ValidationException::withMessages(['related_key' => 'Wybierz rekord należący do Twojego konta.']);
        }
    }

    public static function issueAccess(stdClass $ticket): void
    {
        $secret = Str::random(48);
        DB::table('support_tickets')->where('id', $ticket->id)->update([
            'token_digest' => hash('sha256', $secret), 'token_expires_at' => now()->addHour(),
        ]);
        $path = route('support.access', $ticket->public_id, absolute: false);
        $link = rtrim((string) config('app.url'), '/').$path.'#'.$secret;
        AccountTokens::notify(Crypt::decryptString($ticket->guest_email), 'Dostęp do zgłoszenia pomocy',
            'Użyj jednorazowego linku, aby otworzyć zgłoszenie '.self::number($ticket->public_id).'. Link jest ważny godzinę.', $link, $secret);
    }

    public static function notifyCustomer(stdClass $ticket, string $event): void
    {
        if ($ticket->owner_id !== null) {
            app(Notify::class)->record($ticket->owner_id, NotificationType::SupportUpdate, $event, $ticket->public_id);
        } elseif ($ticket->guest_email !== null) {
            self::issueAccess($ticket);
        }
    }

    public static function number(string $key): string
    {
        return 'P-'.$key;
    }

    /** @param array<string, mixed> $details */
    public static function event(stdClass $ticket, ?int $actor, string $operation, string $state, array $details = []): int
    {
        return DB::table('support_events')->insertGetId([
            'ticket_id' => $ticket->id, 'actor_id' => $actor, 'operation' => $operation,
            'previous_state' => $ticket->state ?? null, 'state' => $state,
            'details' => json_encode($details, JSON_THROW_ON_ERROR), 'occurred_at' => now(),
        ]);
    }

    /**
     * @template T
     *
     * @param  callable(array{file_key:string,bytes:int,width:int,height:int}|null):T  $write
     * @return T
     */
    public function withImage(?UploadedFile $upload, callable $write): mixed
    {
        $image = $upload ? app(SafeImageEncoder::class)->encode($upload->getPathname(), $upload->getMimeType(), self::directory(), [1600], 5000, 10000000, 82) : null;
        try {
            return DB::transaction(static fn () => $write($image), 3);
        } catch (\Throwable $error) {
            if ($image !== null) {
                File::delete(self::path($image['file_key']));
            }
            throw $error;
        }
    }

    /** @param array{file_key:string,bytes:int}|null $image */
    public static function post(stdClass $ticket, ?int $actor, string $kind, string $body, ?array $image): int
    {
        $posts = DB::table('support_posts')->where('ticket_id', $ticket->id);
        abort_if($posts->count() >= 200 || ($image && (clone $posts)->whereNotNull('image_key')->count() >= 20), 422,
            'Osiągnięto limit korespondencji lub załączników. Otwórz nowe zgłoszenie.');

        return $posts->insertGetId([
            'public_id' => (string) Str::ulid(), 'ticket_id' => $ticket->id, 'author_id' => $actor, 'kind' => $kind, 'body' => $body,
            'image_key' => $image['file_key'] ?? null, 'image_bytes' => $image['bytes'] ?? null, 'created_at' => now(),
        ]);
    }

    public static function file(int $ticket, string $post, bool $staff): BinaryFileResponse
    {
        $row = DB::table('support_posts')->where(['ticket_id' => $ticket, 'public_id' => $post])
            ->when(! $staff, fn ($query) => $query->where('kind', '<>', 'note'))->whereNotNull('image_key')->firstOrFail(['image_key']);
        $path = self::path($row->image_key);
        abort_unless(is_file($path), 404);

        return response()->download($path, 'zalacznik.webp', ['Content-Type' => 'image/webp', 'Cache-Control' => 'private, no-store']);
    }

    public static function prunePending(): void
    {
        // Guests cannot attach files before confirming their email.
        DB::table('support_tickets')->whereNull('verified_at')->where('created_at', '<', now()->subDays(2))
            ->orderBy('created_at')->limit(40)->delete();
    }

    private static function path(string $key): string
    {
        abort_unless(preg_match('/\A[a-f0-9]{32}\z/', $key) === 1, 404);

        return self::directory().'/'.substr($key, 0, 2).'/'.$key.'-1600.webp';
    }

    private static function directory(): string
    {
        return storage_path('app/private/support');
    }
}

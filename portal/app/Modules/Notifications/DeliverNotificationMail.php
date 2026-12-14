<?php

namespace App\Modules\Notifications;

use App\Modules\Identity\AccountMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use stdClass;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

final class DeliverNotificationMail implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 8;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public function __construct(public int $deliveryId) {}

    public function handle(NotificationPreferences $preferences): void
    {
        $work = DB::transaction(function () use ($preferences): ?array {
            $delivery = DB::table('notification_deliveries')->where('id', $this->deliveryId)->lockForUpdate()->first();
            if ($delivery?->state !== 'queued') {
                return null;
            }
            $user = DB::table('users')->where('id', $delivery->user_id)->first(['email', 'status', 'email_verified_at']);
            if ($user?->status !== 'active' || ! $user->email_verified_at) {
                $this->state('skipped');

                return null;
            }
            $settings = $preferences->forUser($delivery->user_id);
            $events = DB::table('notifications')->where('delivery_id', $this->deliveryId)->whereNotNull('mail_due_at')->orderBy('id')->get();
            $threads = DB::table('message_threads as t')->join('message_members as m', 'm.thread_id', '=', 't.id')
                ->where('m.user_id', $delivery->user_id)->whereIn('t.public_id', $events->where('type', NotificationType::Message->value)->pluck('reference'))
                ->where('m.muted', false)->pluck('t.public_id');
            $announcements = DB::table('portal_announcements')->whereIn('public_id', $events->pluck('reference')->filter())
                ->whereIn('state', ['active', 'finished'])->get(['public_id', 'title', 'body'])->keyBy('public_id');
            $events = $events->filter(static function (stdClass $event) use ($settings, $threads, $announcements): bool {
                $type = NotificationType::from($event->type);
                if ($settings[$type->topic()]['email'] === 'off') {
                    return false;
                }

                return match ($type) {
                    NotificationType::Message => $event->read_at === null && $event->archived_at === null && $threads->contains($event->reference),
                    NotificationType::Announcement, NotificationType::SecurityAnnouncement => $announcements->has($event->reference),
                    default => true,
                };
            });
            if ($events->isEmpty()) {
                $this->state('skipped');

                return null;
            }
            $attempt = $delivery->attempts + 1;
            DB::table('notification_deliveries')->where('id', $this->deliveryId)->update(['state' => 'sending', 'attempts' => $attempt, 'updated_at' => now()]);

            return [$user->email, $this->mail($events, $announcements), $attempt];
        }, 3);
        if ($work === null) {
            return;
        }
        [$address, $mail, $attempt] = $work;
        try {
            // The group is already claimed. Send synchronously inside this bounded database job.
            Mail::to($address)->sendNow($mail);
            $this->state('sent');
        } catch (TransportExceptionInterface $error) {
            $beforeSmtp = str_starts_with($error->getMessage(), 'Connection could not be established with host');
            if ($beforeSmtp) {
                $this->state($attempt < $this->tries ? 'queued' : 'failed');
                throw new RuntimeException('Połączenie z serwerem pocztowym nie zostało ustanowione.');
            }
            $this->state('uncertain');
            Log::warning('Brak potwierdzenia sesji SMTP.', ['delivery' => $this->deliveryId]);
        }
    }

    public function failed(?\Throwable $error): void
    {
        DB::table('notification_deliveries')->where('id', $this->deliveryId)->where('state', 'queued')
            ->update(['state' => 'failed', 'updated_at' => now()]);
    }

    /** @param Collection<int,stdClass> $events
     * @param  Collection<string,stdClass>  $announcements
     */
    private function mail(Collection $events, Collection $announcements): AccountMail
    {
        $event = $events->first();
        $type = NotificationType::from($event->type);
        $same = $events->every(fn (stdClass $item) => $item->type === $type->value);
        if (! $same) {
            $lines = $events->countBy('type')->map(fn ($total, $key) => NotificationType::from($key)->title().' · '.$total)->implode("\n");

            return new AccountMail('Podsumowanie powiadomień', $lines, route('notifications.index'));
        }
        $template = DB::table('notification_templates')->where('type', $type->value)->first(['heading', 'body']);
        $announcement = $events->count() === 1 ? $announcements->get($event->reference ?? '') : null;
        $heading = $announcement->title ?? $template->heading ?? (match (true) {
            $type === NotificationType::Message && $events->count() > 1 => 'Nieprzeczytane wiadomości',
            default => $type->title(),
        });
        $body = $announcement->body ?? $template->body ?? (match ($type) {
            NotificationType::Message => 'Masz wiadomości do przeczytania. Otwórz skrzynkę, aby bezpiecznie sprawdzić rozmowy.',
            NotificationType::ListingRejected, NotificationType::ListingChanges => 'Zobacz decyzję i jej uzasadnienie w sekcji Moje ogłoszenia.',
            NotificationType::ListingExpired, NotificationType::ListingExpiring => 'Sprawdź termin i dostępne działania w sekcji Moje ogłoszenia.',
            NotificationType::SavedSearch => 'Otwórz zapisane kryteria, aby przejrzeć aktualne dopasowania.',
            NotificationType::FinanceUpdate => $events->pluck('label')->filter()->unique()->take(8)->implode("\n"),
            default => 'Sprawdź szczegóły w '.config('app.name').'.',
        });
        if ($events->count() > 1) {
            $body .= "\nPowiadomienia w podsumowaniu · ".$events->count();
        }
        $reference = $events->count() === 1 ? $event->reference : null;

        return new AccountMail($heading, $body, $type->url($reference));
    }

    private function state(string $state): void
    {
        DB::transaction(function () use ($state): void {
            DB::table('notification_deliveries')->where('id', $this->deliveryId)->update(['state' => $state, 'updated_at' => now()]);
            if ($state !== 'queued') {
                DB::table('notifications')->where('delivery_id', $this->deliveryId)->update(['mail_due_at' => null]);
            }
        });
    }
}

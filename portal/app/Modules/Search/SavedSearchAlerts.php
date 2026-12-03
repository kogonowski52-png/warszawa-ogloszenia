<?php

namespace App\Modules\Search;

use App\Modules\Identity\AccountMail;
use App\Modules\Notifications\NotificationType;
use App\Modules\Notifications\Notify;
use App\Modules\Users\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

final class SavedSearchAlerts
{
    public function __construct(private SearchQuery $search) {}

    public function tick(int|float $deadline = PHP_INT_MAX): void
    {
        if (! config('search.alerts')) {
            return;
        }
        $ceiling = (int) DB::table('listing_publications')->max('id');
        $due = DB::table('saved_searches')->where('next_check_at', '<=', now())->orderBy('next_check_at')->limit(12)->pluck('id');
        foreach ($due as $id) {
            if (hrtime(true) >= $deadline) {
                break;
            }
            DB::transaction(function () use ($id, $ceiling): void {
                $record = DB::table('saved_searches')->where('id', $id)->where('next_check_at', '<=', now())->lockForUpdate()->first();
                if (! $record) {
                    return;
                }
                $changes = ['next_check_at' => SavedSearches::next($record->frequency),
                    'publication_cursor' => max($ceiling, (int) $record->publication_cursor)];
                $account = User::query()->find($record->user_id);
                if (! $account?->isAvailable() || ! $account->email_verified_at) {
                    $changes['next_check_at'] = null;
                } elseif ($ceiling > $record->publication_cursor) {
                    $this->notify($account, $record, $ceiling, $changes);
                }
                DB::table('saved_searches')->where('id', $id)->update($changes);
            });
        }
    }

    /** @param array<string,mixed> $changes */
    private function notify(User $account, object $record, int $ceiling, array &$changes): void
    {
        try {
            $data = json_decode($record->criteria, true, flags: JSON_THROW_ON_ERROR);
            $criteria = SearchCriteria::parse($data['values'] ?? []);
        } catch (ValidationException) {
            DB::table('saved_searches')->where('id', $record->id)->update(['frequency' => 'off']);
            $changes['next_check_at'] = null;

            return;
        }
        $query = $this->search->matching($criteria)->withoutEagerLoads()
            ->whereExists(static fn ($match) => $match->selectRaw('1')->from('listing_publications')
                ->whereColumn('listing_publications.listing_id', 'listings.id')
                ->whereBetween('listing_publications.id', [$record->publication_cursor + 1, $ceiling]));
        $matches = $query->orderByDesc('listings.published_at')->limit(5)->get(['listings.title']);
        if ($matches->isEmpty()) {
            return;
        }
        $usesLegacyMail = ! DB::table('notification_preferences')->where(['user_id' => $account->id, 'topic' => 'searches'])->exists();
        app(Notify::class)->record($account->id, NotificationType::SavedSearch, 'saved:'.$record->id.':'.$ceiling,
            $record->public_id, $record->name, email: ! $usesLegacyMail);
        if ($usesLegacyMail) {
            $titles = implode("\n", $matches->pluck('title')->all());
            $mail = new AccountMail('Nowe ogłoszenia pasują do wyszukiwania',
                "Wyszukiwanie: {$record->name}\n{$titles}", route('search', $criteria->persistent()));
            Mail::to($account->email)->queue($mail->beforeCommit());
        }
        $changes['last_alert_at'] = now();
    }
}

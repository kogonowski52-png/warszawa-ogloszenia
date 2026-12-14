<?php

namespace App\Modules\GuestPublications;

use App\Modules\Listings\Listing;
use App\Modules\Listings\ListingDrafts;
use App\Modules\Listings\ListingInput;
use App\Modules\Listings\ListingLifecycle;
use App\Modules\Listings\PublicationRules;
use App\Modules\Security\AbuseSignals;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class GuestListings
{
    public function create(Request $request, ListingInput $input, ListingDrafts $drafts): RedirectResponse
    {
        abort_unless(GuestSettings::get()['listings'], 404);
        $key = $request->validate(['key' => ['required', 'ulid']])['key'];
        abort_unless($key === $request->session()->get('guest_listing_key'), 419);
        GuestCaptcha::verify($request, 'publication');
        $email = GuestForms::email($request, terms: true);
        app(AbuseSignals::class)->observe('guest-volume', (string) $request->ip());
        $owner = GuestAccess::address($email);
        $data = $input->validate(1, $request->all(), [], $owner);
        $listing = $drafts->create($owner, $data, $key);
        GuestAccess::rememberDraft($request, $owner, 'listing:'.$listing->id);

        return to_route('guest.listing.wizard', [$listing->public_id, 2]);
    }

    public function panel(Request $request, Listing $listing, PublicationRules $rules): View
    {
        $owner = self::actor($request, $listing, true);
        $verified = $listing->guest_verified_at !== null;
        $events = $verified ? DB::table('listing_events')->where('listing_id', $listing->id)->latest('id')
            ->limit(20)->get(['action', 'new_status', 'created_at']) : collect();
        $threads = $verified ? DB::table('guest_publication_threads')->where(['listing_id' => $listing->id, 'guest_owner_id' => $owner->id])
            ->whereNotNull('opened_at')->where('state', '<>', 'pending')->latest('updated_at')->simplePaginate(12, pageName: 'rozmowy') : null;
        $quote = $verified && $listing->progress === 9 && $listing->status !== 'deleted' ? $rules->evaluate($listing, $owner) : null;
        $orders = $verified ? DB::table('finance_orders as o')->where('o.guest_owner_id', $owner->id)
            ->whereIn('o.id', DB::table('finance_items')->where('listing_id', $listing->id)->select('order_id'))
            ->latest('o.id')->simplePaginate(10, ['o.public_id', 'o.number', 'o.status', 'o.gross'], 'zakupy') : null;
        $products = collect();
        if ($verified && GuestPurchases::enabled()) {
            $products = DB::table('finance_products')->where('state', 'active')
                ->where(fn ($query) => $query
                    ->when($quote && $quote['result'] === 'payment', fn ($query) => $query->orWhere('kind', $listing->publication_intent))
                    ->when(in_array($listing->status, ['published', 'awaiting_moderation', 'approved'], true)
                        && $listing->working()['visibility'] === 'public', fn ($query) => $query->orWhere('kind', 'listing_promo'))
                    ->orWhereRaw('0 = 1'))
                ->orderBy('id')->limit(20)->get(['sku', 'name']);
        }

        return view('guest.listing', compact('listing', 'verified', 'events', 'products', 'orders', 'threads'));
    }

    public function send(Request $request, Listing $listing): RedirectResponse
    {
        $owner = self::actor($request, $listing, true);
        abort_unless($listing->status === 'draft' && $listing->progress === 9 && $listing->guest_verified_at === null, 409);
        GuestAccess::issue($owner, 'verify', 'listing:'.$listing->id);

        return to_route('guest.listing.panel', $listing->public_id)->with('notice', 'Sprawdź pocztę i potwierdź adres e-mail. Link można zamówić ponownie po dwóch minutach.');
    }

    public function correct(Request $request, Listing $listing): RedirectResponse
    {
        $previous = self::actor($request, $listing, true);
        abort_unless($listing->status === 'draft' && $listing->guest_verified_at === null, 409);
        $next = GuestAccess::address(GuestForms::email($request));
        if ($previous->id !== $next->id) {
            DB::transaction(function () use ($previous, $next, $listing): void {
                $owners = GuestOwner::query()->whereKey([$previous->id, $next->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $current = Listing::query()->lockForUpdate()->findOrFail($listing->id);
                abort_unless($current->guest_owner_id === $previous->id && $current->status === 'draft'
                    && $current->guest_verified_at === null && $owners[$next->id]->isAvailable(), 409);
                abort_if(Listing::query()->where('guest_owner_id', $next->id)->where('status', 'draft')->count() >= GuestSettings::get(true)['drafts'], 409);
                $current->forceFill(['guest_owner_id' => $next->id])->save();
                DB::table('guest_publication_tokens')->where(['guest_owner_id' => $previous->id, 'scope' => 'listing:'.$listing->id])
                    ->whereNull('closed_at')->update(['closed_at' => now()]);
            }, 3);
            GuestAccess::rememberDraft($request, $next, 'listing:'.$listing->id);
        }

        return to_route('guest.listing.panel', $listing->public_id)->with('notice', 'Zapisano adres. Wyślij nowy link potwierdzający.');
    }

    public function act(Request $request, Listing $listing, ListingLifecycle $lifecycle): RedirectResponse
    {
        $owner = self::actor($request, $listing);
        $data = $request->validate(['action' => ['required', 'string', 'in:'.implode(',', array_keys(ListingLifecycle::OWNER_ACTIONS))]]);
        $lifecycle->ownerAction($listing, $owner, $data['action']);

        return to_route('guest.listing.panel', $listing->public_id)->with('notice', 'Status ogłoszenia zapisany.');
    }

    public static function actor(Request $request, Listing $listing, bool $allowDraft = false): GuestOwner
    {
        abort_unless($listing->guest_owner_id !== null, 404);

        return GuestAccess::actor($request, 'listing:'.$listing->id, $listing->guest_owner_id, $listing->guest_verified_at !== null, $allowDraft);
    }
}

<?php

namespace App\Modules\GuestPublications;

use App\Modules\Finance\Checkout;
use App\Modules\Finance\Finance;
use App\Modules\Finance\Providers\Providers;
use App\Modules\Finance\ShopController;
use App\Modules\Listings\Listing;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

final class GuestPurchases
{
    public const KINDS = ['publication', 'renewal', 'listing_promo'];

    public function __construct(private Checkout $checkout, private Providers $providers) {}

    public static function enabled(?string $mode = null): bool
    {
        return in_array($mode ?? Finance::mode(), ['SANDBOX', 'AUTOMATED_TEST'], true) && GuestSettings::get()['payments'];
    }

    public function quote(Request $request, Listing $listing, string $sku): View
    {
        $actor = GuestListings::actor($request, $listing);
        $quote = $this->checkout->quote($actor, self::cart($listing, $sku), []);
        $buyer = ['name' => $listing->guest_contact_name ?? $listing->working()['guest_contact_name'] ?? ''];
        $operators = $this->providers->available($quote['mode']);
        $preferredOperator = Finance::settings()['operator'];
        $key = (string) Str::uuid();
        $guestListing = $listing;
        $guestSku = $sku;

        return view('finance.checkout', compact('quote', 'buyer', 'operators', 'preferredOperator', 'key', 'guestListing', 'guestSku'));
    }

    public function place(Request $request, Listing $listing, string $sku): RedirectResponse
    {
        $actor = GuestListings::actor($request, $listing);
        $input = ShopController::checkoutInput($request);
        $input['save'] = false;
        $order = $this->checkout->place($actor, self::cart($listing, $sku), [], $input + ['purchase_ip' => (string) $request->ip()]);

        return to_route('guest.finance.order', $order->public_id);
    }

    /** @return list<array{sku:string,target:string,quantity:int}> */
    private static function cart(Listing $listing, string $sku): array
    {
        return [['sku' => $sku, 'target' => $listing->public_id, 'quantity' => 1]];
    }

    public static function orderActor(Request $request, stdClass $order): GuestOwner
    {
        abort_unless($order->guest_owner_id !== null && $order->company_id === null, 404);
        $listingIds = DB::table('finance_items')->where('order_id', $order->id)->distinct()->pluck('listing_id');
        abort_unless($listingIds->count() === 1 && $listingIds->first() !== null, 404);
        $listing = Listing::query()->where('guest_owner_id', $order->guest_owner_id)->findOrFail($listingIds->first());

        return GuestListings::actor($request, $listing);
    }
}

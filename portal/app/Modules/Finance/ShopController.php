<?php

namespace App\Modules\Finance;

use App\Modules\Advertising\AdBookings;
use App\Modules\Advertising\Ads;
use App\Modules\Companies\CompanyAccess;
use App\Modules\Companies\CompanyPlans;
use App\Modules\Finance\Providers\ProviderFailure;
use App\Modules\Finance\Providers\Providers;
use App\Modules\GuestPublications\GuestOwner;
use App\Modules\GuestPublications\GuestPurchases;
use App\Modules\Listings\Listing;
use App\Modules\Users\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use stdClass;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ShopController
{
    public const STATES = ['pending' => 'Oczekuje na płatność', 'verifying' => 'Trwa weryfikacja płatności', 'paid' => 'Opłacone',
        'fulfilling' => 'W realizacji', 'fulfilled' => 'Zrealizowane', 'cancelled' => 'Anulowane', 'expired' => 'Wygasłe',
        'partially_refunded' => 'Częściowy zwrot', 'refunded' => 'Zwrócone', 'review' => 'Wymaga wyjaśnienia'];

    public function __construct(private Checkout $checkout, private Providers $providers) {}

    public function shop(Request $request): View
    {
        $mode = Finance::mode();
        $available = Finance::seller($mode) !== null;
        $products = DB::table('finance_products')->whereIn('kind', ['publication', 'company', 'leads'])->orderBy('id')->get();
        $prices = DB::table('finance_prices')->whereIn('product_id', $products->pluck('id'))->where('starts_at', '<=', now())
            ->whereNull('category_id')->whereNull('account_type')->whereNull('company_tier')
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->orderByDesc('starts_at')->orderByDesc('id')->limit(100)->get()->unique('product_id')->keyBy('product_id');
        $listings = $sites = collect();
        if ($request->user()) {
            $listings = Listing::query()->where('owner_id', $request->user()->id)
                ->whereIn('status', ['draft', 'awaiting_payment', 'needs_changes', 'expired'])->latest('id')->limit(50)
                ->get(['public_id', 'title']);
            $actor = $this->user($request);
            $sites = DB::table('company_sites as c')->where(fn ($query) => $query->where('owner_id', $actor->id)
                ->orWhereExists(fn ($part) => $part->selectRaw('1')->from('company_members')->whereColumn('company_id', 'c.id')
                    ->where('user_id', $actor->id)->whereNull('revoked_at')))
                ->where('state', '<>', 'suspended')->orderBy('id')->limit(30)->get()
                ->filter(fn (stdClass $site): bool => CompanyAccess::permitted($site, $actor, 'billing_purchase'));
        }
        $target = $request->query('ogloszenie');

        return view('finance.shop', compact('products', 'prices', 'available', 'mode', 'listings', 'sites', 'target'));
    }

    public function cart(Request $request): View
    {
        $cart = $this->sessionCart($request);
        $quote = $problem = null;
        if ($cart['lines'] !== []) {
            try {
                $quote = $this->checkout->quote($this->user($request), array_values($cart['lines']), $cart['codes']);
            } catch (ValidationException $error) {
                $problem = collect($error->errors())->flatten()->first();
            }
        }

        return view('finance.cart', compact('cart', 'quote', 'problem'));
    }

    public function add(Request $request): RedirectResponse
    {
        $input = $request->validate(['sku' => ['required', 'string', 'max:40'], 'target' => ['nullable', 'regex:/\A(?:[0-9A-HJKMNP-TV-Z]{26}|[1-9][0-9]{0,17})\z/iD'], 'start' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'quantity' => ['required', 'integer', 'between:1,10'], 'service' => ['nullable', 'ulid']]);
        $cart = $this->sessionCart($request);
        $line = ['sku' => $input['sku'], 'target' => strtoupper($input['target'] ?? ''), 'quantity' => (int) $input['quantity'], 'start' => $input['start'] ?? null, 'service' => $input['service'] ?? null];
        $key = hash('sha256', $line['sku'].':'.$line['target']);
        $cart['lines'][$key] = $line;
        $actor = $this->user($request);
        $quote = $this->checkout->quote($actor, array_values($cart['lines']), $cart['codes'], requireAdHold: false);
        $delivery = Finance::decode($quote['items'][0]['delivery']);
        if ($delivery['delivery_type'] === 'ad_campaign' || ($delivery['delivery_type'] === 'sponsored_article' && ! empty($delivery['campaign_id']))) {
            AdBookings::hold($delivery['campaign_id'], $actor->id);
        }
        $request->session()->put('finance.cart', $cart);

        return redirect()->route('finance.cart')->with('status', 'Zapisano produkt w koszyku.');
    }

    public function update(Request $request): RedirectResponse
    {
        $input = $request->validate(['line' => ['required', 'regex:/\A[a-f0-9]{64}\z/D'],
            'quantity' => ['required', 'integer', 'between:0,10']]);
        $cart = $this->sessionCart($request);
        abort_unless(isset($cart['lines'][$input['line']]), 404);
        if ((int) $input['quantity'] === 0) {
            $removed = $cart['lines'][$input['line']];
            if (DB::table('finance_products')->where(['sku' => $removed['sku'], 'kind' => 'ad_campaign'])->exists()) {
                $actor = $this->user($request);
                $campaign = Ads::campaign($actor, $removed['target'], 'billing_purchase');
                AdBookings::releaseCart($campaign->id, $actor->id);
            }
            unset($cart['lines'][$input['line']]);
        } else {
            $cart['lines'][$input['line']]['quantity'] = (int) $input['quantity'];
            $this->checkout->quote($this->user($request), array_values($cart['lines']), $cart['codes']);
        }
        if ($cart['lines'] === []) {
            $cart['codes'] = [];
        }
        $request->session()->put('finance.cart', $cart);

        return redirect()->route('finance.cart');
    }

    public function coupon(Request $request): RedirectResponse
    {
        $input = $request->validate(['codes' => ['nullable', 'string', 'max:100', 'regex:/\A[a-zA-Z0-9, _-]+\z/D']]);
        $cart = $this->sessionCart($request);
        $codes = preg_split('/[\s,]+/', strtoupper(trim($input['codes'] ?? '')), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($codes !== []) {
            $this->checkout->quote($this->user($request), array_values($cart['lines']), $codes);
        }
        $cart['codes'] = $codes;
        $request->session()->put('finance.cart', $cart);

        return redirect()->route('finance.cart');
    }

    public function checkout(Request $request): View|RedirectResponse
    {
        $actor = $this->user($request);
        $cart = $this->sessionCart($request);
        if ($cart['lines'] === []) {
            return redirect()->route('finance.cart');
        }
        try {
            $quote = $this->checkout->quote($actor, array_values($cart['lines']), $cart['codes']);
        } catch (ValidationException $error) {
            return redirect()->route('finance.cart')->withErrors($error->errors());
        }
        $encrypted = DB::table('finance_buyers')->where('user_id', $actor->id)->value('profile_cipher');
        $buyer = $encrypted ? Finance::unseal($encrypted) : ['name' => $actor->name];
        if ($quote['company']) {
            $company = DB::table('company_sites')->where('id', $quote['company'])->firstOrFail();
            $buyer = array_replace($buyer, ['kind' => 'company', 'name' => $company->name, 'nip' => $company->nip]);
        }
        $operators = $this->providers->available($quote['mode']);
        $preferredOperator = Finance::settings()['operator'];
        $key = (string) Str::uuid();

        return view('finance.checkout', compact('quote', 'buyer', 'operators', 'preferredOperator', 'key'));
    }

    public function place(Request $request): RedirectResponse
    {
        if (Finance::mode() === 'DISABLED') {
            Finance::fail('Zakupy są chwilowo niedostępne.');
        }
        $input = self::checkoutInput($request);
        $cart = $this->sessionCart($request);
        $order = $this->checkout->place($this->user($request), array_values($cart['lines']), $cart['codes'],
            $input + ['purchase_ip' => (string) $request->ip()]);
        $request->session()->forget('finance.cart');

        return redirect()->route('finance.order', $order->public_id);
    }

    /** @return array<string,mixed> */
    public static function checkoutInput(Request $request): array
    {
        return $request->validate(['key' => ['required', 'uuid'], 'quote' => ['required', 'regex:/\A[a-f0-9]{64}\z/D'],
            'buyer' => ['required', 'array:kind,name,nip,line,postal,city'], 'buyer.kind' => ['required', Rule::in(['private', 'company'])],
            'buyer.name' => ['required', 'string', 'max:160'], 'buyer.nip' => ['nullable', 'digits:10'],
            'buyer.line' => ['required', 'string', 'max:160'], 'buyer.postal' => ['required', 'regex:/\A[0-9]{2}-[0-9]{3}\z/D'],
            'buyer.city' => ['required', 'string', 'max:100'], 'operator' => ['nullable', Rule::in(['payu', 'p24', 'test'])],
            'terms' => ['accepted'], 'immediate' => ['accepted'], 'save' => ['nullable', 'boolean']]);
    }

    public function orders(Request $request): View
    {
        $user = $this->user($request);
        $orders = DB::table('finance_orders')->whereNull('company_id')->where(fn ($query) => $query->where('user_id', $user->id)
            ->orWhereIn('guest_owner_id', GuestOwner::query()->where('claimed_user_id', $user->id)->select('id')))
            ->latest('id')->simplePaginate(20);
        $hasProfile = DB::table('finance_buyers')->where('user_id', $this->user($request)->id)->exists();

        return view('finance.orders', compact('orders', 'hasProfile'));
    }

    public function forgetBuyer(Request $request): RedirectResponse
    {
        DB::table('finance_buyers')->where('user_id', $this->user($request)->id)->delete();

        return back()->with('status', 'Usunięto zapisane dane do następnych zakupów.');
    }

    public function company(Request $request, string $company): View
    {
        $actor = $this->user($request);
        $site = CompanyAccess::site($company, $actor, 'billing_read');
        $orders = $this->companyOrders($site)->latest('id')->simplePaginate(20);
        $plans = CompanyPlans::active($site->id);
        $credits = DB::table('lead_grants')->where(['company_id' => $site->id, 'authority_id' => $site->owner_id])
            ->where('expires_at', '>', now())->where('starts_at', '<=', now())->groupBy('kind')
            ->selectRaw('kind, SUM(available) AS balance')->pluck('balance', 'kind');
        $canPurchase = CompanyAccess::permitted($site, $actor, 'billing_purchase');

        return view('finance.orders', compact('orders', 'site', 'plans', 'credits', 'canPurchase'));
    }

    public function companyCsv(Request $request, string $company): StreamedResponse
    {
        $site = CompanyAccess::site($company, $this->user($request), 'billing_read');
        $query = $this->companyOrders($site)->where('created_at', '>=', now()->subYear());

        return Reports::csv('zamowienia-firmy', $query, ['number', 'mode', 'status', 'gross', 'net', 'tax', 'refunded', 'created_at']);
    }

    public function order(Request $request, string $order): View
    {
        $sale = $this->owned($request, $order);
        $payment = DB::table('finance_payments')->where('order_id', $sale->id)->first();
        $items = DB::table('finance_items')->where('order_id', $sale->id)->orderBy('id')->get();
        $canRead = $request->routeIs('guest.finance.*') || $this->canSee($this->user($request), $sale, true);
        $docs = $canRead ? DB::table('finance_documents as d')->leftJoin('finance_ksef_jobs as k', 'k.document_id', '=', 'd.id')
            ->where('d.order_id', $sale->id)->get(['d.*', 'k.state as ksef_state', 'k.ksef_number']) : collect();
        $refunds = DB::table('finance_refunds')->where('order_id', $sale->id)->latest('id')->get();
        $claims = $canRead ? DB::table('finance_claims')->where('order_id', $sale->id)->latest('id')->limit(20)->get() : collect();
        $claimMessages = DB::table('finance_claim_messages')->whereIn('claim_id', $claims->pluck('id'))->latest('id')->limit(50)->get()->groupBy('claim_id');
        $canPay = $this->canPay($request, $sale, $payment);

        return view('finance.order', compact('sale', 'payment', 'items', 'docs', 'refunds', 'claims', 'claimMessages', 'canPay', 'canRead'));
    }

    public function pay(Request $request, string $order): RedirectResponse
    {
        $sale = $this->owned($request, $order);
        $payment = DB::table('finance_payments')->where('order_id', $sale->id)->first();
        abort_unless($this->canPay($request, $sale, $payment) && $payment, 409);

        return redirect()->away(Crypt::decryptString($payment->redirect_cipher));
    }

    public function testForm(Request $request, string $order): View
    {
        abort_unless(Finance::mode() === 'AUTOMATED_TEST', 404);
        $sale = $this->owned($request, $order);
        $payment = DB::table('finance_payments')->where(['order_id' => $sale->id, 'provider' => 'test'])->first();
        abort_unless($this->canPay($request, $sale, $payment), 409);

        return view('finance.test', compact('sale'));
    }

    public function testConfirm(Request $request, string $order, PaymentFlow $flow): RedirectResponse
    {
        abort_unless(Finance::mode() === 'AUTOMATED_TEST', 404);
        $sale = $this->owned($request, $order);
        $payment = DB::table('finance_payments')->where(['order_id' => $sale->id, 'provider' => 'test'])->first();
        abort_unless($this->canPay($request, $sale, $payment) && $payment, 409);
        $body = Finance::json(['reference' => $payment->reference, 'gross' => (int) $payment->gross, 'currency' => $payment->currency,
            'remote_id' => $payment->remote_id]);
        $notice = $this->providers->get('test', 'AUTOMATED_TEST')->notification('payment', $body,
            hash_hmac('sha256', $body, (string) config('finance.test_key')));
        abort_unless($flow->accept('test', 'payment', $notice), 409);

        return to_route($request->routeIs('guest.finance.*') ? 'guest.finance.order' : 'finance.order', $sale->public_id);
    }

    public function document(Request $request, string $order, string $document, string $format): Response
    {
        $sale = $this->owned($request, $order, true);
        $record = DB::table('finance_documents')->where(['order_id' => $sale->id, 'public_id' => $document])->firstOrFail();

        return $this->download($record, $format);
    }

    public function download(stdClass $document, string $format, bool $admin = false): Response
    {
        $packet = DB::table('finance_ksef_jobs')->where('document_id', $document->id)->first();
        abort_if(! $admin && $document->ksef_required && ! $packet?->ksef_number, 404);
        $docs = app(Documents::class);
        try {
            $bytes = match ($format) {
                'pdf' => $docs->pdf($document),
                'xml' => $docs->xml($document),
                'upo' => $packet?->upo_cipher ? Crypt::decryptString($packet->upo_cipher) : abort(404),
                default => abort(404),
            };
        } catch (ProviderFailure) {
            abort(409, 'Dokument oczekuje na weryfikację.');
        }

        return response($bytes, 200, ['Content-Type' => $format === 'pdf' ? 'application/pdf' : 'application/xml',
            'Content-Disposition' => 'attachment; filename="dokument-'.$document->public_id.'.'.($format === 'upo' ? 'upo.xml' : $format).'"',
            'Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex, nofollow']);
    }

    public function proforma(Request $request, string $order): RedirectResponse
    {
        $sale = $this->owned($request, $order, true);
        app(Documents::class)->proforma($sale->id);

        return back()->with('status', 'Dokument pro forma jest dostępny.');
    }

    public function claim(Request $request, string $order): RedirectResponse
    {
        $sale = $this->owned($request, $order, true);
        $actor = $this->orderActor($request, $sale);
        $data = $request->validate(['kind' => ['required', Rule::in(['complaint', 'withdrawal'])], 'body' => ['required', 'string', 'max:1800']]);
        DB::transaction(function () use ($actor, $sale, $data): void {
            DB::table('finance_orders')->where('id', $sale->id)->lockForUpdate()->firstOrFail();
            if (DB::table('finance_claims')->where(['order_id' => $sale->id, 'kind' => $data['kind']])->whereIn('state', ['open', 'review'])->exists()) {
                Finance::fail('Dla tego zamówienia jest już otwarte zgłoszenie tego typu.', 'body');
            }
            $scope = GuestOwner::key($actor, 'actor_id');
            $id = DB::table('finance_claims')->insertGetId($scope + ['public_id' => (string) Str::ulid(), 'order_id' => $sale->id,
                'kind' => $data['kind'], 'state' => 'open', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('finance_claim_messages')->insert($scope + ['claim_id' => $id,
                'body_cipher' => Finance::seal(['text' => $data['body']]), 'created_at' => now()]);
            Finance::audit('claim.opened', $sale->id, $actor instanceof User ? $actor->id : null, $id);
        }, 3);

        return back()->with('status', 'Zapisano zgłoszenie.');
    }

    public function refund(Request $request, string $order, Refunds $refunds): RedirectResponse
    {
        $sale = $this->owned($request, $order, true);
        $data = $request->validate(['key' => ['required', 'uuid'], 'reason' => ['required', 'string', 'max:900'],
            'gross' => ['required', 'integer', 'min:1', 'max:'.Finance::MAX_GROSS]]);
        $refunds->request($this->orderActor($request, $sale), $sale->id, (int) $data['gross'], $data['key'], $data['reason']);

        return back()->with('status', 'Zapisano wniosek o zwrot.');
    }

    private function canPay(Request $request, stdClass $order, ?stdClass $payment): bool
    {
        $actor = $this->orderActor($request, $order);
        $buyer = $actor instanceof GuestOwner ? GuestPurchases::enabled($order->mode)
            : ($order->company_id ? $order->user_id === $actor->id : $this->canSee($actor, $order, true));
        if (! $payment?->redirect_cipher || $payment->state !== 'open' || ! $buyer
            || $order->mode !== Finance::mode() || $order->paid_at || $order->status !== 'pending' || $order->expires_at <= now()->toDateTimeString()) {
            return false;
        }
        $site = $order->company_id ? DB::table('company_sites')->where('id', $order->company_id)->first() : null;

        return ! $site || ((int) $site->owner_id === (int) $order->authority_id && $actor instanceof User && CompanyAccess::permitted($site, $actor, 'billing_purchase'));
    }

    private function owned(Request $request, string $id, bool $billing = false): stdClass
    {
        $order = DB::table('finance_orders')->where('public_id', $id)->firstOrFail();
        if ($request->routeIs('guest.finance.*')) {
            $this->orderActor($request, $order);
        } else {
            abort_unless($this->canSee($this->user($request), $order, $billing), 404);
        }

        return $order;
    }

    private function orderActor(Request $request, stdClass $order): User|GuestOwner
    {
        if (! $request->routeIs('guest.finance.*')) {
            return $this->user($request);
        }
        $user = $request->user();
        if ($order->guest_owner_id !== null && $user instanceof User && $user->isAvailable()
            && $user->email_verified_at && $this->canSee($user, $order, true)) {
            return $user;
        }

        return GuestPurchases::orderActor($request, $order);
    }

    private function canSee(User $actor, stdClass $order, bool $billing): bool
    {
        if (! $order->company_id) {
            return (int) $order->user_id === $actor->id || ($order->guest_owner_id !== null && GuestOwner::query()
                ->whereKey($order->guest_owner_id)->where('claimed_user_id', $actor->id)->exists());
        }
        $site = DB::table('company_sites')->where(['id' => $order->company_id, 'owner_id' => $order->authority_id])->first();

        return $site && (CompanyAccess::permitted($site, $actor, 'billing_read') || (! $billing && $order->user_id === $actor->id
            && CompanyAccess::permitted($site, $actor, 'billing_purchase')));
    }

    private function companyOrders(stdClass $site): Builder
    {
        return DB::table('finance_orders')->where(['company_id' => $site->id, 'authority_id' => $site->owner_id]);
    }

    /** @return array{owner:int,lines:array<string,array{sku:string,target:?string,quantity:int}>,codes:list<string>} */
    private function sessionCart(Request $request): array
    {
        $owner = $this->user($request)->id;
        $cart = $request->session()->get('finance.cart');

        return ($cart['owner'] ?? null) === $owner ? $cart : ['owner' => $owner, 'lines' => [], 'codes' => []];
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}

<?php

namespace App\Modules\Finance;

use App\Modules\Advertising\AdOrders;
use App\Modules\Advertising\Ads;
use App\Modules\Cms\CmsSponsored;
use App\Modules\Companies\CompanyAccess;
use App\Modules\Companies\CompanyPlans;
use App\Modules\Finance\Providers\Providers;
use App\Modules\GuestPublications\GuestOwner;
use App\Modules\GuestPublications\GuestPurchases;
use App\Modules\Listings\Listing;
use App\Modules\Listings\PublicationRules;
use App\Modules\Monetization\Catalogue;
use App\Modules\Users\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

final class Checkout
{
    /** @param list<array{sku:string, target:?string, quantity:int, start?:?string, service?:?string}> $cart
     * @param  list<string>  $codes
     * @return array<string,mixed>
     */
    public function quote(User|GuestOwner $user, array $cart, array $codes, bool $lock = false, bool $requireAdHold = true): array
    {
        $mode = Finance::mode();
        $seller = Finance::seller($mode);
        if (! $seller || $mode === 'DISABLED') {
            Finance::fail('Zakupy są chwilowo niedostępne.');
        }
        $guest = $user instanceof GuestOwner;
        if ($guest && (! GuestPurchases::enabled($mode) || ! $user->isAvailable() || ! $user->email_verified_at
            || count($cart) !== 1 || $codes !== [])) {
            Finance::fail('Zakup dla publikacji bez konta jest niedostępny w tym trybie.');
        }
        if ($cart === [] || count($cart) > 5 || count($codes) > 3) {
            Finance::fail('Dodaj od jednej do pięciu pozycji.');
        }
        $items = [];
        $positions = [];
        $company = $authority = null;
        $total = 0;
        usort($cart, static fn (array $a, array $b): int => [$a['sku'], $a['target']] <=> [$b['sku'], $b['target']]);
        foreach ($cart as $line) {
            $product = DB::table('finance_products')->where(['sku' => $line['sku'], 'state' => 'active'])
                ->when($lock, fn ($query) => $query->sharedLock())->first();
            if (! $product || ! in_array($product->kind, Finance::DELIVERY, true) || ! $product->period_days
                || ($line['quantity'] < 1 || $line['quantity'] > 10)) {
                Finance::fail('Produkt jest niedostępny lub ilość jest nieprawidłowa.');
            }
            if ($guest && ! in_array($product->kind, GuestPurchases::KINDS, true)) {
                Finance::fail('Ten produkt wymaga konta.');
            }
            $data = Catalogue::options($product->kind, Finance::decode($product->delivery)) + ['days' => (int) $product->period_days, 'kind' => $product->kind];
            $data['delivery_type'] = $product->kind;
            Catalogue::validate($product->kind, $data, (int) $product->period_days);
            $target = Catalogue::target($product->kind, $data);
            $publication = in_array($product->kind, ['publication', 'renewal'], true);
            $category = $tier = null;
            if ($publication) {
                $listing = Listing::query()->where('public_id', $line['target'])->where(GuestOwner::key($user))
                    ->when($lock, fn ($query) => $query->lockForUpdate())->first();
                if (! $listing || ! in_array($listing->status, ['draft', 'awaiting_payment', 'needs_changes', 'expired'], true)
                    || ($guest && ! $listing->guest_verified_at) || $line['quantity'] !== 1 || $listing->publication_intent !== $product->kind) {
                    Finance::fail('Wybierz własne ogłoszenie oczekujące na płatną publikację.');
                }
                $pending = DB::table('finance_items as i')->join('finance_orders as o', 'i.order_id', '=', 'o.id')
                    ->where('i.listing_id', $listing->id)->whereIn('i.delivery->delivery_type', ['publication', 'renewal'])->where(function ($query): void {
                        $query->where(fn ($part) => $part->whereIn('o.status', ['pending', 'verifying'])->where('o.expires_at', '>', now()))
                            ->orWhere(fn ($part) => $part->whereIn('o.status', ['paid', 'fulfilling', 'review'])->whereNotNull('o.paid_at'));
                    })->when($lock, fn ($query) => $query->sharedLock())->first(['o.id']);
                if ($pending) {
                    Finance::fail('To ogłoszenie jest już w otwartym zamówieniu. Sprawdź jego status w historii zakupów.');
                }
                $rule = app(PublicationRules::class)->evaluate($listing, $user, $lock);
                if ($rule['result'] !== 'payment') {
                    Finance::fail('Wybrane ogłoszenie nie wymaga teraz wykupienia publikacji.');
                }
                $category = (int) $listing->working()['category_id'];
                $data += ['listing_id' => $listing->id, 'category_id' => $category, 'listing_kind' => $listing->working()['kind'],
                    'policy_fee' => max(1, (int) $rule['policy']['fee_grosze'])];
            } elseif ($target === 'listing') {
                $listing = Listing::query()->where('public_id', $line['target'])->where(GuestOwner::key($user))
                    ->when($lock, fn ($query) => $query->lockForUpdate())->first();
                if (! $listing || ($guest && ! $listing->guest_verified_at) || $line['quantity'] !== 1 || ! in_array($listing->status, ['published', 'awaiting_moderation', 'approved'], true)
                    || $listing->working()['visibility'] !== 'public'
                    || ($listing->status === 'published' && $listing->expires_at?->isPast())) {
                    Finance::fail('Wybierz publiczne ogłoszenie aktywne lub będące w moderacji.');
                }
                $category = (int) $listing->working()['category_id'];
                $data['listing_id'] = $listing->id;
            } elseif ($target === 'campaign') {
                if (count($cart) !== 1 || $line['quantity'] !== 1) {
                    Ads::fail('Kampanię reklamową opłać w osobnym zamówieniu.');
                }
                abort_unless($user instanceof User, 403);
                $data += AdOrders::target($user, $line['target'] ?? '', $data, $lock, $requireAdHold);
                $company = $data['company_id'];
                $authority = $data['authority_id'];
                $category = $data['category_id'];
                $tier = $company ? CompanyPlans::active($company)['code'] : null;
            } elseif ($target === 'brief') {
                if (! $user instanceof User || count($cart) !== 1 || $line['quantity'] !== 1 || $codes !== []) {
                    Finance::fail('Materiał reklamowy rozlicz w osobnym zamówieniu.');
                }
                $data += CmsSponsored::target($user, $line['target'] ?? '', (int) $product->id, $data, $lock, $requireAdHold);
                $company = $data['company_id'];
                $authority = $data['authority_id'];
                $tier = CompanyPlans::active($company)['code'];
            } elseif ($target === 'category') {
                if (! ctype_digit($line['target'] ?? '')) {
                    Finance::fail('Wybierz kategorię objętą pakietem.');
                }
                $category = DB::table('categories')->where('id', (int) $line['target'])->where('is_active', true)->value('id');
                if (! $category) {
                    Finance::fail('Wybierz kategorię objętą pakietem.');
                }
            } elseif ($target === 'personal') {
                if ($line['target'] !== '' || ($product->kind === 'bundle' && $line['quantity'] !== 1)) {
                    Finance::fail('Ten produkt jest przypisany do Twojego konta.');
                }
            } else {
                abort_unless($user instanceof User, 403);
                $site = DB::table('company_sites')->where('public_id', $line['target'])
                    ->when($lock, fn ($query) => $query->lockForUpdate())->first();
                if (! $site || $site->state === 'suspended' || ! CompanyAccess::permitted($site, $user, 'billing_purchase')
                    || ($company !== null && $company !== (int) $site->id)) {
                    Finance::fail('Wybierz jedną firmę, w której masz uprawnienie do składania zamówień.');
                }
                $company = (int) $site->id;
                $authority = (int) $site->owner_id;
                $category = $site->category_id;
                $tier = CompanyPlans::active($company)['code'];
                $data['company_id'] = $company;
                if ((in_array($product->kind, ['subscription', 'company_promo', 'bundle'], true) && $line['quantity'] !== 1)
                    || ($product->kind === 'company_promo' && $site->state !== 'published')) {
                    Finance::fail('Wybierz pojedynczy okres lub promocję opublikowanej wizytówki.');
                }
                if ($product->kind === 'company' && self::tierRank($tier) > self::tierRank($data['tier'] ?? '')) {
                    Finance::fail('Twoja firma ma już wyższy pakiet.');
                }
            }

            if ($product->kind === 'listing_package' && ! in_array(GuestOwner::accountType($user), $data['accounts'] ?? ['private', 'company'], true)) {
                Finance::fail('Pakiet jest niedostępny dla tego rodzaju konta.');
            }
            if ($target === 'category' && ! in_array((int) $category, $data['categories'] ?? [(int) $category], true)) {
                Finance::fail('Wybrana kategoria nie jest objęta pakietem.');
            }
            if (in_array($product->kind, ['listing_promo', 'company_promo'], true)) {
                $data['requested_at'] = Catalogue::schedule($line['start'] ?? null);
                if (($data['variant'] ?? null) === 'service') {
                    $data['entry_id'] = DB::table('company_entries')->where(['company_id' => $company, 'kind' => 'service',
                        'public_id' => $line['service'] ?? ''])->whereNotNull('public_data')->whereNull('removed_at')->value('id');
                    if (! $data['entry_id']) {
                        Finance::fail('Wybierz opublikowaną usługę wskazanej firmy.');
                    }
                }
                $duplicate = DB::table('finance_items as i')->join('finance_orders as o', 'o.id', '=', 'i.order_id')
                    ->where('i.sku', $product->sku)->where('o.mode', $mode)
                    ->when($target === 'listing', fn ($q) => $q->where('i.listing_id', $data['listing_id']),
                        fn ($q) => $q->where('o.company_id', $company))
                    ->whereIn('o.status', ['pending', 'verifying', 'paid', 'fulfilling'])->where('o.expires_at', '>', now())
                    ->when($lock, fn ($q) => $q->sharedLock())->exists();
                if ($duplicate) {
                    Finance::fail('Sprawdź otwarte zamówienie tej promocji w historii zakupów.');
                }
            }

            $price = DB::table('finance_prices as p')->join('finance_tax_rates as t', 'p.tax_id', '=', 't.id')
                ->where('p.product_id', $product->id)->where('p.starts_at', '<=', now())->where('t.effective_at', '<=', now())
                ->where(fn ($query) => $query->whereNull('p.ends_at')->orWhere('p.ends_at', '>', now()))
                ->where(fn ($query) => $query->whereNull('p.category_id')->orWhere('p.category_id', $category))
                ->where(fn ($query) => $query->whereNull('p.account_type')->orWhere('p.account_type', GuestOwner::accountType($user)))
                ->where(fn ($query) => $query->whereNull('p.company_tier')->orWhere('p.company_tier', $tier))
                ->when($target === 'campaign', fn ($query) => AdOrders::prices($query, $data))
                ->orderByRaw('(p.category_id IS NOT NULL) + (p.account_type IS NOT NULL) + (p.company_tier IS NOT NULL) DESC')
                ->orderByDesc('p.starts_at')->orderByDesc('p.id')->when($lock, fn ($query) => $query->sharedLock())
                ->first(['p.id', 'p.tax_id', 'p.gross', 't.code', 't.basis_points', 't.exemption']);
            if (! $price || ($seller->profile['vat'] === 'exempt' && $price->code !== 'zw')) {
                Finance::fail('Brak obowiązującej ceny lub stawki podatkowej dla produktu.');
            }
            if ($publication && $price->gross < $data['policy_fee']) {
                Finance::fail('Cena publikacji wymaga ponownego ustalenia dla tej kategorii.');
            }
            $data['category_id'] ??= $category;
            $unitGross = $target === 'campaign' ? AdOrders::gross($data, (int) $price->gross) : (int) $price->gross;
            if ($target === 'brief' && $unitGross <= 0) {
                Finance::fail('Cena publikacji sponsorowanej musi być dodatnia.');
            }
            $gross = $unitGross * (int) $line['quantity'];
            $total += $gross;
            $positions[hash('sha256', $line['sku'].':'.$line['target'])] = count($items);
            $items[] = ['product_id' => (int) $product->id, 'price_id' => (int) $price->id, 'listing_id' => $data['listing_id'] ?? null, 'tax_id' => (int) $price->tax_id,
                'sku' => $product->sku, 'name' => $product->name, 'product_version' => (int) $product->version,
                'quantity' => (int) $line['quantity'], 'unit_gross' => $unitGross, 'discount' => 0, 'gross' => $gross,
                'tax_code' => $price->code, 'tax_basis_points' => (int) $price->basis_points, 'tax_exemption' => $price->exemption,
                'delivery' => Finance::json($data)];
        }
        if ($total > Finance::MAX_GROSS) {
            Finance::fail('Wartość koszyka przekracza limit pojedynczego zamówienia.');
        }
        if ($company !== null && collect($items)->contains(fn (array $item): bool => ! isset(Finance::decode($item['delivery'])['company_id']))) {
            Finance::fail('Opłać publikację ogłoszenia i zakupy firmowe w osobnych zamówieniach.');
        }
        $coupons = $user instanceof User ? $this->discount($items, $codes, $user, $total, $lock) : [];
        foreach ($items as &$item) {
            $item['net'] = Finance::rounded($item['gross'] * 10000, 10000 + $item['tax_basis_points']);
            $item['tax'] = $item['gross'] - $item['net'];
        }
        unset($item);

        return ['mode' => $mode, 'seller' => $seller->profile, 'company' => $company, 'authority' => $authority, 'items' => $items, 'positions' => $positions,
            'coupons' => $coupons, 'gross' => array_sum(array_column($items, 'gross')),
            'net' => array_sum(array_column($items, 'net')), 'tax' => array_sum(array_column($items, 'tax')),
            'discount' => array_sum(array_column($items, 'discount')),
            'hash' => hash('sha256', Finance::json([$seller->id, $mode, $company, $authority, $items, $coupons]))];
    }

    /** @param list<array<string,mixed>> $items
     * @param  list<string>  $codes
     * @return list<int>
     */
    private function discount(array &$items, array $codes, User $user, int $total, bool $lock): array
    {
        $codes = array_values(array_unique(array_filter($codes)));
        sort($codes);
        if ($codes === []) {
            return [];
        }
        $coupons = DB::table('finance_coupons')->whereIn('code', $codes)->where('active', true)
            ->where('starts_at', '<=', now())->where('ends_at', '>', now())->orderBy('code')
            ->when($lock, fn ($query) => $query->lockForUpdate())->get();
        if ($coupons->count() !== count($codes) || (count($codes) > 1 && $coupons->contains(fn (stdClass $row): bool => ! $row->stackable))) {
            Finance::fail('Kod jest niedostępny lub nie można go połączyć z innym kodem.', 'coupon');
        }
        foreach ($coupons as $coupon) {
            $uses = DB::table('finance_coupon_uses')->where('coupon_id', $coupon->id)->whereIn('status', ['reserved', 'used']);
            // A locking read avoids a snapshot taken before another checkout reserved the final use.
            $count = (clone $uses)->when($lock, fn ($query) => $query->lockForUpdate())->count();
            $mine = $uses->where('user_id', $user->id)->when($lock, fn ($query) => $query->lockForUpdate())->count();
            $scope = Finance::decode($coupon->scope);
            $prior = $coupon->first_purchase_only && DB::table('finance_orders')->where('user_id', $user->id)
                ->where('mode', Finance::mode())->where(fn ($query) => $query->whereNotNull('paid_at')
                ->orWhere(fn ($pending) => $pending->whereIn('status', ['pending', 'verifying'])->where('expires_at', '>', now())))
                ->when($lock, fn ($query) => $query->sharedLock())->exists();
            if ($prior || $total < $coupon->min_gross || $count >= $coupon->max_uses || $mine >= $coupon->per_user
                || (isset($scope['accounts']) && ! in_array(GuestOwner::accountType($user), $scope['accounts'], true))
                || (isset($scope['users']) && ! in_array($user->id, $scope['users'], true))) {
                Finance::fail('Kod nie ma zastosowania do tego koszyka lub wyczerpano limit.', 'coupon');
            }

            $eligible = [];
            foreach ($items as $index => $item) {
                $category = Finance::decode($item['delivery'])['category_id'];
                if ((! isset($scope['skus']) || in_array($item['sku'], $scope['skus'], true))
                    && (! isset($scope['categories']) || in_array($category, $scope['categories'], true))
                    && ! in_array($item['sku'], $scope['exclude'] ?? [], true)) {
                    $eligible[$index] = $item['gross'];
                }
            }
            $base = array_sum($eligible);
            if ($base === 0) {
                Finance::fail('W koszyku nie ma żadnego produktu objętego rabatem.', 'coupon');
            }
            $discount = match ($coupon->kind) {
                'percent' => Finance::rounded($base * $coupon->value, 10000),
                'fixed' => (int) $coupon->value,
                default => $base,
            };
            $discount = min($base, $discount, (int) ($coupon->max_discount ?? $base));
            $remaining = $discount;
            foreach ($eligible as $index => $value) {
                $cut = min($value, $base === 0 ? 0 : Finance::rounded($remaining * $value, $base));
                $items[$index]['gross'] -= $cut;
                $items[$index]['discount'] += $cut;
                $remaining -= $cut;
                $base -= $value;
            }
        }

        return $coupons->pluck('id')->map(fn ($id): int => (int) $id)->all();
    }

    /** @param list<array{sku:string, target:?string, quantity:int, start?:?string, service?:?string}> $cart
     * @param  list<string>  $codes
     * @param  array<string,mixed>  $input
     */
    public function place(User|GuestOwner $user, array $cart, array $codes, array $input): stdClass
    {
        $hash = hash('sha256', Finance::json([$input['quote'], $input['buyer'], $input['operator'] ?? null, $input['save'] ?? false]));

        return DB::transaction(function () use ($user, $cart, $codes, $input, $hash): stdClass {
            $actor = GuestOwner::lock($user);
            $owner = GuestOwner::key($actor, 'user_id');
            $registeredId = $actor instanceof User ? $actor->id : null;
            $previous = DB::table('finance_orders')->where($owner + ['checkout_key' => $input['key']])->first();
            if ($previous) {
                abort_unless(hash_equals($previous->checkout_hash, $hash), 409);

                return $previous;
            }

            $quote = $this->quote($actor, $cart, $codes, true);
            if (! hash_equals($quote['hash'], $input['quote'])) {
                Finance::fail('Dostępność lub cena uległa zmianie. Sprawdź aktualne podsumowanie przed zakupem.');
            }
            $settings = Finance::settings();
            $operator = (string) ($input['operator'] ?? '');
            $provider = null;
            if ($quote['gross'] > 0) {
                if (! isset(app(Providers::class)->available($quote['mode'])[$operator])) {
                    Finance::fail('Wybierz dostępnego operatora płatności.', 'operator');
                }
                $provider = app(Providers::class)->get($operator, $quote['mode']);
            }
            $buyer = $input['buyer'];
            if (($buyer['kind'] === 'company') && ! self::validNip((string) ($buyer['nip'] ?? ''))) {
                Finance::fail('Podaj poprawny NIP nabywcy.', 'buyer.nip');
            }
            if ($quote['company'] !== null && ($buyer['kind'] !== 'company'
                || DB::table('company_sites')->where('id', $quote['company'])->value('nip') !== $buyer['nip'])) {
                Finance::fail('Dane faktury muszą odpowiadać NIP wybranej firmy.', 'buyer.nip');
            }
            $buyer['email'] = $actor instanceof GuestOwner ? $actor->email_cipher : $actor->email;
            $buyer['country'] = 'PL';
            if ($buyer['kind'] === 'private') {
                unset($buyer['nip']);
            }
            if ($actor instanceof User && ($input['save'] ?? false)) {
                DB::table('finance_buyers')->upsert([['user_id' => $actor->id, 'profile_cipher' => Finance::seal($buyer),
                    'updated_at' => now()]], ['user_id'], ['profile_cipher', 'updated_at']);
            }
            $buyer['purchase_ip'] = $input['purchase_ip'];
            $publicId = (string) Str::ulid();
            $paid = $quote['gross'] === 0;
            $sale = DB::table('finance_orders')->insertGetId($owner + [
                'public_id' => $publicId, 'number' => 'WU-'.$publicId,
                'company_id' => $quote['company'], 'authority_id' => $quote['authority'], 'checkout_key' => $input['key'],
                'checkout_hash' => $hash, 'mode' => $quote['mode'], 'status' => $paid ? 'paid' : 'pending',
                'delivery_status' => $paid ? 'queued' : 'waiting', 'gross' => $quote['gross'], 'net' => $quote['net'],
                'tax' => $quote['tax'], 'discount' => $quote['discount'], 'buyer_cipher' => Finance::seal($buyer),
                'seller_cipher' => Finance::seal($quote['seller']), 'created_at' => now(), 'paid_at' => $paid ? now() : null,
                'expires_at' => now()->addMinutes((int) $settings['expiry_minutes']),
                'terms' => Finance::json(['version' => $quote['seller']['terms_version'], 'url' => $quote['seller']['terms_url'],
                    'immediate' => true, 'accepted_at' => now()->toIso8601String()]),
            ]);
            DB::table('finance_items')->insert(array_map(static fn (array $item): array => $item + ['order_id' => $sale], $quote['items']));
            AdOrders::attach($quote['items'], $sale, $paid);
            CmsSponsored::attach($quote['items'], $sale);
            foreach ($quote['coupons'] as $coupon) {
                DB::table('finance_coupon_uses')->insert(['order_id' => $sale, 'coupon_id' => $coupon, 'user_id' => $actor->id,
                    'status' => $paid ? 'used' : 'reserved']);
            }
            Finance::audit('order.created', $sale, $registeredId, details: ['gross' => $quote['gross'], 'mode' => $quote['mode']]);
            if ($paid) {
                Finance::audit('order.zero_authorized', $sale, $registeredId);
                FinanceWork::queue('fulfil', $sale);
            } elseif ($provider !== null) {
                $payment = DB::table('finance_payments')->insertGetId(['reference' => (string) Str::ulid(), 'order_id' => $sale,
                    'provider' => $operator, 'merchant' => $provider->merchant(), 'mode' => $quote['mode'], 'state' => 'registering',
                    'gross' => $quote['gross'], 'currency' => 'PLN', 'created_at' => now()]);
                FinanceWork::queue('register', $payment);
            }
            if ($actor instanceof GuestOwner) {
                GuestOwner::audit($actor->id, 'order.created', 'order:'.$sale);
            }
            FinanceWork::queue('documents', $sale);

            return DB::table('finance_orders')->where('id', $sale)->firstOrFail();
        }, 3);
    }

    public static function validNip(string $nip): bool
    {
        if (! preg_match('/\A[0-9]{10}\z/D', $nip) || $nip === '0000000000') {
            return false;
        }
        $sum = 0;
        foreach ([6, 5, 7, 2, 3, 4, 5, 6, 7] as $position => $weight) {
            $sum += (int) $nip[$position] * $weight;
        }

        return $sum % 11 === (int) $nip[9];
    }

    public static function tierRank(string $tier): int
    {
        return (int) array_search($tier, ['free', 'premium', 'business', 'pro'], true);
    }
}

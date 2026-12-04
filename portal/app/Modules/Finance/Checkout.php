<?php

namespace App\Modules\Finance;

use App\Modules\Companies\CompanyAccess;
use App\Modules\Companies\CompanyPlans;
use App\Modules\Finance\Providers\Providers;
use App\Modules\Listings\Listing;
use App\Modules\Listings\PublicationRules;
use App\Modules\Users\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

final class Checkout
{
    /** @param list<array{sku:string, target:?string, quantity:int}> $cart
     * @param  list<string>  $codes
     * @return array<string,mixed>
     */
    public function quote(User $user, array $cart, array $codes, bool $lock = false): array
    {
        $mode = Finance::mode();
        $seller = Finance::seller($mode);
        if (! $seller || $mode === 'DISABLED') {
            Finance::fail('Zakupy są chwilowo niedostępne.');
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
            $data = Finance::decode($product->delivery) + ['days' => (int) $product->period_days, 'kind' => $product->kind];
            $data['delivery_type'] = $product->kind;
            $category = $tier = null;
            if ($product->kind === 'publication') {
                $listing = Listing::query()->where('public_id', $line['target'])->where('owner_id', $user->id)
                    ->when($lock, fn ($query) => $query->lockForUpdate())->first();
                if (! $listing || ! in_array($listing->status, ['draft', 'awaiting_payment', 'needs_changes', 'expired'], true)
                    || $line['quantity'] !== 1) {
                    Finance::fail('Wybierz własne ogłoszenie oczekujące na płatną publikację.');
                }
                $pending = DB::table('finance_items as i')->join('finance_orders as o', 'i.order_id', '=', 'o.id')
                    ->where('i.listing_id', $listing->id)->where(function ($query): void {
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
            } else {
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
                if ($product->kind === 'company' && self::tierRank($tier) > self::tierRank($data['tier'] ?? '')) {
                    Finance::fail('Twoja firma ma już wyższy pakiet.');
                }
            }

            $price = DB::table('finance_prices as p')->join('finance_tax_rates as t', 'p.tax_id', '=', 't.id')
                ->where('p.product_id', $product->id)->where('p.starts_at', '<=', now())->where('t.effective_at', '<=', now())
                ->where(fn ($query) => $query->whereNull('p.ends_at')->orWhere('p.ends_at', '>', now()))
                ->where(fn ($query) => $query->whereNull('p.category_id')->orWhere('p.category_id', $category))
                ->where(fn ($query) => $query->whereNull('p.account_type')->orWhere('p.account_type', $user->account_type))
                ->where(fn ($query) => $query->whereNull('p.company_tier')->orWhere('p.company_tier', $tier))
                ->orderByRaw('(p.category_id IS NOT NULL) + (p.account_type IS NOT NULL) + (p.company_tier IS NOT NULL) DESC')
                ->orderByDesc('p.starts_at')->orderByDesc('p.id')->when($lock, fn ($query) => $query->sharedLock())
                ->first(['p.id', 'p.tax_id', 'p.gross', 't.code', 't.basis_points', 't.exemption']);
            if (! $price || ($seller->profile['vat'] === 'exempt' && $price->code !== 'zw')) {
                Finance::fail('Brak obowiązującej ceny lub stawki podatkowej dla produktu.');
            }
            if ($product->kind === 'publication' && $price->gross < $data['policy_fee']) {
                Finance::fail('Cena publikacji wymaga ponownego ustalenia dla tej kategorii.');
            }
            $data['category_id'] ??= $category;
            $gross = (int) $price->gross * (int) $line['quantity'];
            $total += $gross;
            $positions[hash('sha256', $line['sku'].':'.$line['target'])] = count($items);
            $items[] = ['product_id' => (int) $product->id, 'price_id' => (int) $price->id, 'listing_id' => $data['listing_id'] ?? null, 'tax_id' => (int) $price->tax_id,
                'sku' => $product->sku, 'name' => $product->name, 'product_version' => (int) $product->version,
                'quantity' => (int) $line['quantity'], 'unit_gross' => (int) $price->gross, 'discount' => 0, 'gross' => $gross,
                'tax_code' => $price->code, 'tax_basis_points' => (int) $price->basis_points, 'tax_exemption' => $price->exemption,
                'delivery' => Finance::json($data)];
        }
        if ($total > Finance::MAX_GROSS) {
            Finance::fail('Wartość koszyka przekracza limit pojedynczego zamówienia.');
        }
        if ($company !== null && collect($items)->contains(fn (array $item): bool => Finance::decode($item['delivery'])['delivery_type'] === 'publication')) {
            Finance::fail('Opłać publikację ogłoszenia i zakupy firmowe w osobnych zamówieniach.');
        }
        $coupons = $this->discount($items, $codes, $user, $total, $lock);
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
            if ($total < $coupon->min_gross || $count >= $coupon->max_uses || $mine >= $coupon->per_user
                || (isset($scope['accounts']) && ! in_array($user->account_type, $scope['accounts'], true))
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

    /** @param list<array{sku:string, target:?string, quantity:int}> $cart
     * @param  list<string>  $codes
     * @param  array<string,mixed>  $input
     */
    public function place(User $user, array $cart, array $codes, array $input): stdClass
    {
        $hash = hash('sha256', Finance::json([$input['quote'], $input['buyer'], $input['operator'] ?? null, $input['save'] ?? false]));

        return DB::transaction(function () use ($user, $cart, $codes, $input, $hash): stdClass {
            $actor = User::query()->lockForUpdate()->findOrFail($user->id);
            abort_unless($actor->isAvailable() && $actor->email_verified_at, 403);
            $previous = DB::table('finance_orders')->where(['user_id' => $actor->id, 'checkout_key' => $input['key']])->first();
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
            $buyer['email'] = $actor->email;
            $buyer['country'] = 'PL';
            if ($buyer['kind'] === 'private') {
                unset($buyer['nip']);
            }
            if ($input['save'] ?? false) {
                DB::table('finance_buyers')->upsert([['user_id' => $actor->id, 'profile_cipher' => Finance::seal($buyer),
                    'updated_at' => now()]], ['user_id'], ['profile_cipher', 'updated_at']);
            }
            $buyer['purchase_ip'] = $input['purchase_ip'];
            $publicId = (string) Str::ulid();
            $paid = $quote['gross'] === 0;
            $sale = DB::table('finance_orders')->insertGetId([
                'public_id' => $publicId, 'number' => 'WU-'.$publicId, 'user_id' => $actor->id,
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
            foreach ($quote['coupons'] as $coupon) {
                DB::table('finance_coupon_uses')->insert(['order_id' => $sale, 'coupon_id' => $coupon, 'user_id' => $actor->id,
                    'status' => $paid ? 'used' : 'reserved']);
            }
            Finance::audit('order.created', $sale, $actor->id, details: ['gross' => $quote['gross'], 'mode' => $quote['mode']]);
            if ($paid) {
                Finance::audit('order.zero_authorized', $sale, $actor->id);
                FinanceWork::queue('fulfil', $sale);
            } elseif ($provider !== null) {
                $payment = DB::table('finance_payments')->insertGetId(['reference' => (string) Str::ulid(), 'order_id' => $sale,
                    'provider' => $operator, 'merchant' => $provider->merchant(), 'mode' => $quote['mode'], 'state' => 'registering',
                    'gross' => $quote['gross'], 'currency' => 'PLN', 'created_at' => now()]);
                FinanceWork::queue('register', $payment);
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

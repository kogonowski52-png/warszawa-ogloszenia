<?php

namespace App\Modules\Finance;

use App\Modules\Monetization\Catalogue;
use App\Modules\Users\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class FinanceConfiguration
{
    public function save(User $actor, Request $request, string $action): void
    {
        DB::transaction(function () use ($actor, $request, $action): void {
            $id = match ($action) {
                'product' => $this->product($request),
                'price' => $this->price($request),
                'coupon' => $this->coupon($request),
                'seller' => $this->seller($request, $actor),
                'seller-approve' => $this->approveSeller($request, $actor),
                'tax' => $this->tax($request),
                'settings' => $this->settings($request),
                default => abort(404),
            };
            Finance::audit('config.'.$action, actor: $actor->id, entity: $id);
        }, 3);
    }

    private function product(Request $request): int
    {
        $data = $request->validate(['id' => ['required', 'integer', 'exists:finance_products,id'], 'version' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:120'], 'description' => ['required', 'string', 'max:500'],
            'state' => ['required', Rule::in(['draft', 'active', 'inactive'])],
            'definition' => ['nullable', 'string', 'json', 'max:4000'], 'period_days' => ['nullable', 'integer', 'between:1,730']]);
        $query = DB::table('finance_products')->where('id', $data['id']);
        $product = (clone $query)->lockForUpdate()->firstOrFail();
        abort_unless($product->version === (int) $data['version'], 409);
        if ($data['state'] === 'active' && (! in_array($product->kind, Finance::DELIVERY, true) || empty($data['period_days'])
            || ! DB::table('finance_prices')->where('product_id', $product->id)->exists())) {
            Finance::fail('Aktywacja wymaga działającej realizacji, okresu i przynajmniej jednej wersji ceny.', 'state');
        }
        $definition = Finance::decode($product->delivery);
        if (isset($data['definition'])) {
            $definition = json_decode($data['definition'], true, 24);
            if (! is_array($definition)) {
                Finance::fail('Wprowadź obiekt JSON z definicją uprawnień.', 'definition');
            }
        }
        if ($data['state'] === 'active' || isset($data['definition'])) {
            Catalogue::validate($product->kind, $definition, (int) $data['period_days']);
        }
        if (isset($data['definition'])) {
            $data['delivery'] = Finance::json(Catalogue::options($product->kind, $definition));
        }
        unset($data['id'], $data['version'], $data['definition']);
        $query->update($data + ['version' => $product->version + 1]);

        return $product->id;
    }

    private function price(Request $request): int
    {
        $data = $request->validate(['product_id' => ['required', 'integer', 'exists:finance_products,id'],
            'tax_id' => ['required', 'integer', 'exists:finance_tax_rates,id'], 'gross' => ['required', 'integer', 'between:1,10000000'],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i'], 'ends_at' => ['nullable', 'date_format:Y-m-d\TH:i', 'after:starts_at'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'], 'account_type' => ['nullable', Rule::in(['private', 'company'])],
            'company_tier' => ['nullable', Rule::in(['free', 'premium', 'business', 'pro'])]]);
        DB::table('finance_products')->where('id', $data['product_id'])->lockForUpdate()->firstOrFail();
        $data['starts_at'] = $this->timestamp($data['starts_at']);
        $data['ends_at'] = isset($data['ends_at']) ? $this->timestamp($data['ends_at']) : null;

        return DB::table('finance_prices')->insertGetId($data);
    }

    private function coupon(Request $request): int
    {
        if ($request->boolean('disable')) {
            $data = $request->validate(['id' => ['required', 'integer', 'exists:finance_coupons,id']]);
            DB::table('finance_coupons')->where('id', $data['id'])->update(['active' => false]);

            return (int) $data['id'];
        }
        $data = $request->validate(['code' => ['required', 'regex:/\A[A-Z0-9_-]{3,32}\z/D', 'unique:finance_coupons,code'],
            'kind' => ['required', Rule::in(['percent', 'fixed', 'free'])], 'value' => ['required', 'integer', 'between:1,10000000'],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i'], 'ends_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:starts_at'],
            'max_uses' => ['required', 'integer', 'between:1,1000000'], 'per_user' => ['required', 'integer', 'between:1,1000'],
            'min_gross' => ['required', 'integer', 'between:0,10000000'], 'max_discount' => ['nullable', 'integer', 'between:1,10000000'],
            'stackable' => ['nullable', 'boolean'], 'first_purchase_only' => ['nullable', 'boolean'], 'scope' => ['nullable', 'array:skus,categories,users,accounts,exclude'],
            'scope.skus' => ['nullable', 'array', 'max:20'], 'scope.skus.*' => ['required', 'exists:finance_products,sku'],
            'scope.exclude' => ['nullable', 'array', 'max:20'], 'scope.exclude.*' => ['required', 'exists:finance_products,sku'],
            'scope.categories' => ['nullable', 'array', 'max:20'], 'scope.categories.*' => ['required', 'integer', 'exists:categories,id'],
            'scope.users' => ['nullable', 'array', 'max:20'], 'scope.users.*' => ['required', 'integer', 'exists:users,id'],
            'category_scope' => ['nullable', 'integer', 'exists:categories,id'], 'user_scope' => ['nullable', 'integer', 'exists:users,id'],
            'scope.accounts' => ['nullable', 'array', 'max:2'], 'scope.accounts.*' => [Rule::in(['private', 'company'])]]);
        if ($data['kind'] === 'percent' && $data['value'] > 10000) {
            Finance::fail('Podaj wartość procentową w punktach bazowych. 100% to 10 000.', 'value');
        }
        $scope = array_filter($data['scope'] ?? []);
        if (isset($data['category_scope'])) {
            $scope['categories'] = [(int) $data['category_scope']];
        }
        if (isset($data['user_scope'])) {
            $scope['users'] = [(int) $data['user_scope']];
        }
        unset($data['category_scope'], $data['user_scope']);
        foreach (['users', 'categories'] as $name) {
            if (isset($scope[$name])) {
                $scope[$name] = array_map('intval', $scope[$name]);
            }
        }
        $data['scope'] = Finance::json($scope);
        $data['starts_at'] = $this->timestamp($data['starts_at']);
        $data['ends_at'] = $this->timestamp($data['ends_at']);

        return DB::table('finance_coupons')->insertGetId($data);
    }

    private function seller(Request $request, User $actor): int
    {
        $data = $request->validate(['effective_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'seller' => ['required', 'array:environment,name,nip,line,postal,city,vat,exemption,invoice,ksef,bank,contact,terms_url,terms_version,legal_review'],
            'seller.environment' => ['required', Rule::in(['LIVE', 'SANDBOX', 'AUTOMATED_TEST'])],
            'seller.name' => ['required', 'string', 'max:160'], 'seller.nip' => ['required', 'digits:10'],
            'seller.line' => ['required', 'string', 'max:160'], 'seller.postal' => ['required', 'regex:/\A[0-9]{2}-[0-9]{3}\z/D'],
            'seller.city' => ['required', 'string', 'max:100'], 'seller.vat' => ['required', Rule::in(['active', 'exempt'])],
            'seller.exemption' => ['required_if:seller.vat,exempt', 'nullable', 'string', 'max:250'],
            'seller.invoice' => ['required', Rule::in(['none', 'company', 'both'])], 'seller.ksef' => ['required', Rule::in(['none', 'company'])],
            'seller.bank' => ['required', 'digits:26'], 'seller.contact' => ['required', 'email:rfc', 'max:254'],
            'seller.terms_url' => ['required', 'url:https', 'max:250'], 'seller.terms_version' => ['required', 'string', 'max:30'],
            'seller.legal_review' => ['accepted']]);
        $seller = $data['seller'];
        if (! Checkout::validNip($seller['nip']) || ($seller['ksef'] === 'company' && $seller['invoice'] === 'none')
            || ($seller['environment'] === 'AUTOMATED_TEST' && ! app()->environment('testing'))) {
            Finance::fail('Sprawdź NIP, tryb oraz zgodność wyboru faktur i KSeF.', 'seller');
        }
        $start = $this->timestamp($data['effective_at']);
        if (DB::table('finance_sellers')->where('effective_at', $start)->exists()) {
            Finance::fail('Wersja z tą datą już istnieje.', 'effective_at');
        }

        return DB::table('finance_sellers')->insertGetId(['effective_at' => $start, 'profile_cipher' => Finance::seal($seller), 'created_by' => $actor->id]);
    }

    private function approveSeller(Request $request, User $actor): int
    {
        $data = $request->validate(['id' => ['required', 'integer', 'exists:finance_sellers,id'], 'confirm' => ['accepted']]);
        $query = DB::table('finance_sellers')->where('id', $data['id']);
        $row = (clone $query)->lockForUpdate()->firstOrFail();
        abort_if($row->approved_at || $row->created_by === $actor->id, 409);
        $query->update(['approved_at' => now(), 'approved_by' => $actor->id]);

        return $row->id;
    }

    private function tax(Request $request): int
    {
        $data = $request->validate(['code' => ['required', Rule::in(array_keys(InvoiceXml::RATES))],
            'exemption' => ['required_if:code,zw', 'nullable', 'string', 'max:250'], 'effective_at' => ['required', 'date_format:Y-m-d\TH:i']]);
        $data['basis_points'] = InvoiceXml::RATES[$data['code']];
        $data['effective_at'] = $this->timestamp($data['effective_at']);
        if (DB::table('finance_tax_rates')->where(['code' => $data['code'], 'effective_at' => $data['effective_at']])->exists()) {
            Finance::fail('Taka wersja stawki już istnieje.', 'code');
        }

        return DB::table('finance_tax_rates')->insertGetId($data);
    }

    private function settings(Request $request): int
    {
        $data = $request->validate(['operator' => ['required', Rule::in(['p24', 'payu'])], 'expiry_minutes' => ['required', 'integer', 'between:5,30'],
            'refund_second_gross' => ['required', 'integer', 'between:1,100000000'],
            'prefixes' => ['required', 'array:invoice,correction,proforma,order,receipt'], 'prefixes.*' => ['required', 'regex:/\A[A-Z]{1,6}\z/D', 'distinct']]);
        if (count($data['prefixes']) !== count(Documents::LABELS)) {
            Finance::fail('Uzupełnij wszystkie serie dokumentów.', 'prefixes');
        }
        DB::table('finance_settings')->where('id', 1)->update(['options' => Finance::json($data)]);

        return 1;
    }

    private function timestamp(string $value): string
    {
        return Carbon::parse($value, 'Europe/Warsaw')->utc()->toDateTimeString();
    }
}

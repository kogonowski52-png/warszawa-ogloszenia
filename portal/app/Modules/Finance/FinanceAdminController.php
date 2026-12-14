<?php

namespace App\Modules\Finance;

use App\Modules\Finance\Providers\Providers;
use App\Modules\Users\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class FinanceAdminController
{
    public const SECTIONS = ['zamowienia', 'platnosci', 'dokumenty', 'zwroty', 'reklamacje', 'produkty', 'ceny', 'kupony',
        'podatki', 'operatorzy', 'ksef', 'uzgadnianie', 'raporty', 'audyt'];

    public const TITLES = ['zamowienia' => 'Zamówienia', 'platnosci' => 'Płatności', 'dokumenty' => 'Faktury i dokumenty',
        'zwroty' => 'Zwroty', 'reklamacje' => 'Reklamacje', 'produkty' => 'Produkty', 'ceny' => 'Ceny', 'kupony' => 'Kupony',
        'podatki' => 'Podatki i sprzedawca', 'operatorzy' => 'Operatorzy płatności', 'ksef' => 'KSeF 2.0',
        'uzgadnianie' => 'Uzgadnianie transakcji', 'raporty' => 'Raporty finansowe', 'audyt' => 'Audyt finansowy'];

    public const ABILITIES = ['zamowienia' => 'orders', 'platnosci' => 'payments', 'dokumenty' => 'documents',
        'zwroty' => 'refund_approve', 'reklamacje' => 'reconcile', 'produkty' => 'products', 'ceny' => 'prices', 'kupony' => 'coupons',
        'podatki' => 'tax', 'operatorzy' => 'providers', 'ksef' => 'ksef', 'uzgadnianie' => 'reconcile', 'raporty' => 'export', 'audyt' => 'reconcile'];

    public const ACTIONS = ['product' => 'products', 'price' => 'prices', 'coupon' => 'coupons', 'seller' => 'tax',
        'seller-approve' => 'tax', 'tax' => 'tax', 'settings' => 'providers', 'refund' => 'refund_approve', 'refund-request' => 'refund_request',
        'claim' => 'reconcile', 'settlements' => 'reconcile', 'issue' => 'reconcile', 'verify' => 'reconcile',
        'fulfil' => 'reconcile', 'ksef' => 'ksef', 'documents' => 'corrections', 'entitlements' => 'corrections'];

    public function dashboard(Request $request, Reports $reports): View
    {
        [$mode, $month, $from, $until] = $this->range($request);
        $summary = $reports->summary($mode, $from, $until);
        $runtime = Finance::mode();

        return view('finance.admin.dashboard', compact('mode', 'month', 'summary', 'runtime'));
    }

    public function section(Request $request, string $section): View
    {
        Gate::authorize('finance.'.self::ABILITIES[$section]);
        [$mode, $month, $from, $until] = $this->range($request);
        $title = self::TITLES[$section];
        $runtime = Finance::mode();
        $settings = Finance::settings();
        $caseFilter = match ($section) {
            'reklamacje' => $request->validate(['sprawa' => 'nullable|ulid'])['sprawa'] ?? null,
            'uzgadnianie' => $request->validate(['sprawa' => 'nullable|integer|min:1'])['sprawa'] ?? null,
            default => null,
        };
        $data = match ($section) {
            'zamowienia' => DB::table('finance_orders')->where('mode', $mode)->where('created_at', '>=', $from)->where('created_at', '<', $until)->latest('id')->simplePaginate(25),
            'platnosci' => DB::table('finance_payments')->where('mode', $mode)->latest('id')->simplePaginate(25),
            'dokumenty' => DB::table('finance_documents as d')->join('finance_orders as o', 'o.id', '=', 'd.order_id')
                ->leftJoin('finance_ksef_jobs as k', 'k.document_id', '=', 'd.id')->where('o.mode', $mode)
                ->latest('d.id')->select('d.*', 'k.state as ksef_state')->simplePaginate(25),
            'zwroty' => DB::table('finance_refunds as r')->join('finance_payments as p', 'p.id', '=', 'r.payment_id')->where('p.mode', $mode)
                ->latest('r.id')->select('r.*')->simplePaginate(25),
            'reklamacje' => DB::table('finance_claims as c')->join('finance_orders as o', 'o.id', '=', 'c.order_id')->where('o.mode', $mode)
                ->when($caseFilter, fn ($query, $id) => $query->where('c.public_id', $id))
                ->latest('c.id')->select('c.*', 'o.public_id as order_public')->simplePaginate(25),
            'produkty' => DB::table('finance_products')->orderBy('id')->simplePaginate(25),
            'ceny' => DB::table('finance_prices as p')->join('finance_products as f', 'f.id', '=', 'p.product_id')
                ->join('finance_tax_rates as t', 't.id', '=', 'p.tax_id')->latest('p.id')->select('p.*', 'f.sku', 't.code')->simplePaginate(25),
            'kupony' => DB::table('finance_coupons')->latest('id')->simplePaginate(25),
            'podatki' => DB::table('finance_sellers')->latest('effective_at')->simplePaginate(20),
            'ksef' => DB::table('finance_ksef_jobs as k')->join('finance_documents as d', 'd.id', '=', 'k.document_id')
                ->join('finance_orders as o', 'o.id', '=', 'd.order_id')->where('o.mode', $mode)
                ->latest('k.updated_at')->select('k.*', 'd.number', 'd.public_id')->simplePaginate(25),
            'uzgadnianie' => DB::table('finance_issues as i')->leftJoin('finance_orders as o', 'o.id', '=', 'i.order_id')
                ->where(fn ($query) => $query->where('o.mode', $mode)->orWhereNull('i.order_id'))->latest('i.id')
                ->when($caseFilter, fn ($query, $id) => $query->where('i.id', $id))
                ->select('i.*', 'o.public_id as order_public')->simplePaginate(25),
            'audyt' => DB::table('finance_audit as a')->leftJoin('finance_orders as o', 'o.id', '=', 'a.order_id')
                ->where(fn ($query) => $query->where('o.mode', $mode)->orWhereNull('a.order_id'))->latest('a.id')
                ->select('a.id', 'a.created_at', 'a.actor_id', 'a.event', 'a.entity_id', 'a.order_id', 'a.details', 'o.public_id as order_public')->simplePaginate(25),
            'raporty' => app(Reports::class)->summary($mode, $from, $until),
            default => app(Providers::class)->available($runtime),
        };
        $products = in_array($section, ['ceny', 'kupony'], true) ? DB::table('finance_products')->orderBy('sku')->limit(300)->get(['id', 'name', 'sku']) : collect();
        $taxes = in_array($section, ['ceny', 'podatki'], true) ? DB::table('finance_tax_rates')->latest('effective_at')->limit(50)->get() : collect();
        $messages = $section === 'reklamacje' && $data instanceof Paginator ? DB::table('finance_claim_messages')->whereIn('claim_id', $data->pluck('id'))->latest('id')
            ->limit(100)->get()->groupBy('claim_id') : collect();

        return view('finance.admin.section', compact('section', 'mode', 'month', 'title', 'runtime', 'settings', 'data', 'products', 'taxes', 'messages'));
    }

    public function order(string $order): View
    {
        $sale = DB::table('finance_orders')->where('public_id', $order)->firstOrFail();
        $items = DB::table('finance_items')->where('order_id', $sale->id)->orderBy('id')->get();
        $goods = DB::table('finance_audit')->where('order_id', $sale->id)->latest('id')->limit(40)->get();
        $payment = Gate::allows('finance.payments') ? DB::table('finance_payments')->where('order_id', $sale->id)
            ->first(['id', 'provider', 'state', 'gross', 'remote_id']) : null;

        return view('finance.admin.order', compact('sale', 'items', 'goods', 'payment'));
    }

    public function document(string $document, string $format, ShopController $delivery): Response
    {
        $row = DB::table('finance_documents')->where('public_id', $document)->firstOrFail();

        return $delivery->download($row, $format, true);
    }

    public function csv(Request $request, string $section): StreamedResponse
    {
        [$mode, , $from, $until] = $this->range($request);
        $query = match ($section) {
            'orders' => DB::table('finance_orders')->where('mode', $mode)->where('created_at', '>=', $from)->where('created_at', '<', $until),
            'payments' => DB::table('finance_payments')->where('mode', $mode)->where('created_at', '>=', $from)->where('created_at', '<', $until),
            'settlements' => DB::table('finance_settlements')->where('mode', $mode)->where('settled_on', '>=', Reports::localDate($from))
                ->where('settled_on', '<', Reports::localDate($until)),
            'issues' => DB::table('finance_issues')->where('created_at', '>=', $from)->where('created_at', '<', $until)
                ->where(fn ($q) => $q->whereNull('order_id')->orWhereIn('order_id', DB::table('finance_orders')->select('id')->where('mode', $mode))),
            default => DB::table('finance_'.$section)->whereIn('order_id', DB::table('finance_orders')->select('id')->where('mode', $mode))
                ->where($section === 'documents' ? 'issued_on' : 'created_at', '>=', $section === 'documents' ? Reports::localDate($from) : $from)
                ->where($section === 'documents' ? 'issued_on' : 'created_at', '<', $section === 'documents' ? Reports::localDate($until) : $until),
        };
        $columns = match ($section) {
            'orders' => ['number', 'mode', 'status', 'gross', 'net', 'tax', 'discount', 'refunded', 'created_at', 'paid_at'],
            'payments' => ['reference', 'order_id', 'provider', 'merchant', 'mode', 'remote_id', 'state', 'gross', 'currency', 'captured_at'],
            'refunds' => ['public_id', 'order_id', 'payment_id', 'remote_id', 'gross', 'state', 'confirmed_at'],
            'documents' => ['number', 'order_id', 'payment_id', 'kind', 'net', 'tax', 'gross', 'issued_on', 'sold_on', 'ksef_required'],
            'settlements' => ['provider', 'merchant', 'mode', 'entry_ref', 'remote_id', 'kind', 'gross', 'fee', 'net', 'settled_on'],
            'issues' => ['kind', 'order_id', 'state', 'created_at', 'resolved_at'],
            default => abort(404),
        };
        Finance::audit('report.export', actor: $request->user()?->id, details: ['section' => $section, 'mode' => $mode]);

        return Reports::csv($section.'-'.strtolower($mode), $query, $columns);
    }

    public function mutate(Request $request, string $action): RedirectResponse
    {
        Gate::authorize('finance.'.self::ACTIONS[$action]);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        match ($action) {
            'product', 'price', 'coupon', 'seller', 'seller-approve', 'tax', 'settings' => app(FinanceConfiguration::class)->save($actor, $request, $action),
            default => app(FinanceOperations::class)->save($actor, $request, $action),
        };

        return back()->with('status', 'Zapisano operację finansową.');
    }

    /** @return array{string,string,string,string} */
    private function range(Request $request): array
    {
        $values = $request->validate(['mode' => ['nullable', Rule::in(['SANDBOX', 'AUTOMATED_TEST', 'LIVE'])],
            'month' => ['nullable', 'regex:/\A20[2-9][0-9]-(0[1-9]|1[0-2])\z/D']]);
        $start = Carbon::parse(($values['month'] ?? now('Europe/Warsaw')->format('Y-m')).'-01', 'Europe/Warsaw');
        $end = $start->copy()->addMonth();
        $mode = $values['mode'] ?? (config('portal.demo') ? 'AUTOMATED_TEST' : (Finance::mode() === 'DISABLED' ? 'LIVE' : Finance::mode()));

        return [$mode, $start->format('Y-m'), $start->utc()->toDateTimeString(), $end->utc()->toDateTimeString()];
    }
}

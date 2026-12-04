<?php

namespace App\Modules\Finance;

use App\Modules\Finance\Providers\ProviderFailure;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;
use DOMDocument;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

final class Documents implements BillingProvider
{
    public const LABELS = ['invoice' => 'Faktura', 'correction' => 'Faktura korygująca', 'proforma' => 'Pro forma',
        'order' => 'Potwierdzenie zamówienia', 'receipt' => 'Potwierdzenie płatności'];

    public function issue(int $orderId): void
    {
        DB::transaction(function () use ($orderId): void {
            $order = DB::table('finance_orders')->where('id', $orderId)->lockForUpdate()->firstOrFail();
            $this->create($order, 'order', 'order:'.$orderId);
            if (! $order->paid_at) {
                return;
            }
            if ($order->captured_payment_id) {
                $this->create($order, 'receipt', 'receipt:'.$orderId);
            }
            $seller = Finance::unseal($order->seller_cipher);
            $buyer = Finance::unseal($order->buyer_cipher);
            $company = $buyer['kind'] === 'company';
            if ($order->gross === 0 || ! ($seller['invoice'] === 'both' || ($company && $seller['invoice'] === 'company'))) {
                return;
            }
            $requiresKsef = $company && $seller['ksef'] === 'company';
            $invoice = $this->create($order, 'invoice', 'invoice:'.$orderId, ksef: $requiresKsef);
            foreach (DB::table('finance_refunds')->where(['order_id' => $orderId, 'state' => 'confirmed'])->orderBy('total_after')->limit(40)->get() as $refund) {
                $this->create($order, 'correction', 'refund:'.$refund->id, $refund, $invoice, $requiresKsef);
            }
        }, 3);
    }

    public function proforma(int $orderId): void
    {
        DB::transaction(function () use ($orderId): void {
            $order = DB::table('finance_orders')->where('id', $orderId)->lockForUpdate()->firstOrFail();
            if ($order->status !== 'pending' || $order->paid_at || $order->gross === 0 || $order->expires_at <= now()->toDateTimeString()) {
                Finance::fail('Pro forma jest dostępna dla aktywnego zamówienia oczekującego na płatność.', 'document');
            }
            $this->create($order, 'proforma', 'proforma:'.$orderId);
        }, 3);
    }

    private function create(stdClass $order, string $kind, string $key, ?stdClass $refund = null, ?stdClass $original = null, bool $ksef = false): stdClass
    {
        $existing = DB::table('finance_documents')->where('issue_key', $key)->first();
        if ($existing) {
            return $existing;
        }
        $items = DB::table('finance_items')->where('order_id', $order->id)->orderBy('id')
            ->get(['name', 'quantity', 'tax_code', 'tax_basis_points', 'tax_exemption', 'net', 'tax', 'gross', 'unit_gross', 'discount'])
            ->map(static fn (stdClass $item): array => (array) $item)->all();

        if ($refund) {
            $items = $this->refundLines($items, $refund);
        }
        $date = now(config('portal.display_timezone', 'Europe/Warsaw'));
        $prefix = Finance::settings()['prefixes'][$kind];
        if ($order->mode !== 'LIVE') {
            $prefix = 'TEST-'.$prefix;
        }
        $series = $prefix.'/'.$date->format('Y/m');
        DB::table('finance_sequences')->insertOrIgnore(['series' => $series, 'last_number' => 0]);
        $counter = DB::table('finance_sequences')->where('series', $series);
        $next = (int) (clone $counter)->lockForUpdate()->value('last_number') + 1;
        $counter->update(['last_number' => $next]);
        $number = $series.'/'.str_pad((string) $next, 6, '0', STR_PAD_LEFT);
        $seller = Finance::unseal($order->seller_cipher);
        $buyer = Finance::unseal($order->buyer_cipher);
        unset($buyer['purchase_ip']);
        $snapshot = ['seller' => $seller, 'buyer' => $buyer, 'lines' => $items, 'currency' => $order->currency, 'mode' => $order->mode,
            'order' => $order->number, 'original_number' => $original?->number, 'original_date' => $original?->issued_on,
            'refund_reason' => $refund ? 'Zwrot płatności za usługi portalu' : null];

        $id = DB::table('finance_documents')->insertGetId(['public_id' => (string) Str::ulid(), 'order_id' => $order->id,
            'payment_id' => in_array($kind, ['invoice', 'correction', 'receipt'], true) ? $order->captured_payment_id : null,
            'refund_id' => $refund?->id, 'original_id' => $original?->id, 'kind' => $kind, 'number' => $number, 'issue_key' => $key,
            'snapshot_cipher' => Finance::seal($snapshot), 'net' => array_sum(array_column($items, 'net')), 'tax' => array_sum(array_column($items, 'tax')),
            'gross' => array_sum(array_column($items, 'gross')), 'issued_on' => $date->toDateString(),
            'sold_on' => $order->paid_at && in_array($kind, ['invoice', 'correction', 'receipt'], true)
                ? Carbon::parse($order->paid_at, 'UTC')->setTimezone(config('portal.display_timezone'))->toDateString() : null,
            'ksef_required' => $ksef]);
        Finance::audit(in_array($kind, ['invoice', 'correction'], true) && ! $ksef ? 'invoice.created' : 'document.created',
            $order->id, entity: $id, details: ['kind' => $kind, 'ksef' => $ksef]);
        if ($ksef) {
            DB::table('finance_ksef_jobs')->insert(['document_id' => $id,
                'environment' => $order->mode === 'LIVE' ? 'production' : 'test', 'state' => 'queued', 'updated_at' => now()]);
            FinanceWork::queue('ksef', $id);
        }

        return DB::table('finance_documents')->where('id', $id)->firstOrFail();
    }

    /** @param list<array<string,mixed>> $items
     * @return list<array<string,mixed>>
     */
    private function refundLines(array $items, stdClass $refund): array
    {
        $before = $refund->total_after - $refund->gross;
        $after = $refund->total_after;
        $result = [];
        foreach ($items as $item) {
            $prior = min($before, $item['gross']);
            $current = min($after, $item['gross']);
            $before -= $prior;
            $after -= $current;
            if ($current === $prior) {
                continue;
            }
            // Derive deltas from cumulative amounts, so the final penny reconciles to the original tax.
            $sum = $item['gross'];
            $gross = $prior - $current;
            $net = Finance::rounded($prior * $item['net'], $sum) - Finance::rounded($current * $item['net'], $sum);
            $result[] = array_replace($item, ['quantity' => 1, 'gross' => $gross, 'unit_gross' => $gross,
                'discount' => 0, 'net' => $net, 'tax' => $gross - $net]);
        }

        return $result;
    }

    public function pdf(stdClass $document): string
    {
        $snapshot = Finance::unseal($document->snapshot_cipher);
        $ksef = $document->ksef_required ? DB::table('finance_ksef_jobs')->where('document_id', $document->id)->first() : null;
        $qr = null;
        if ($ksef?->ksef_number && $ksef->xml_digest) {
            $digest = rtrim(strtr(base64_encode(hex2bin($ksef->xml_digest)), '+/', '-_'), '=');
            $host = $ksef->environment === 'production' ? 'qr.ksef.mf.gov.pl' : 'qr-test.ksef.mf.gov.pl';
            $date = Carbon::parse($document->issued_on)->format('d-m-Y');
            $url = 'https://'.$host.'/invoice/'.$snapshot['seller']['nip'].'/'.$date.'/'.$digest;
            $qr = 'data:image/png;base64,'.base64_encode((new Writer(new GDLibRenderer(160, 4)))->writeString($url));
        }
        $brand = public_path(config('portal.logo_asset'));
        $logo = null;
        if (is_file($brand) && pathinfo($brand, PATHINFO_EXTENSION) === 'svg') {
            $icon = new DOMDocument;
            if ($icon->load($brand, LIBXML_NONET) && $icon->documentElement && ! $icon->doctype) {
                foreach (iterator_to_array($icon->getElementsByTagName('text')) as $text) {
                    $text->parentNode?->removeChild($text);
                }
                $icon->documentElement->setAttribute('width', '46');
                $icon->documentElement->setAttribute('viewBox', '0 0 46 46');
                $logo = 'data:image/svg+xml;base64,'.base64_encode($icon->saveXML($icon->documentElement));
            }
        }
        $options = new Options(['isRemoteEnabled' => false, 'isPhpEnabled' => false, 'isJavascriptEnabled' => false,
            'defaultFont' => 'DejaVu Sans', 'fontCache' => storage_path('framework/cache/data')]);
        $pdf = new Dompdf($options);
        $pdf->setPaper('A4');
        $pdf->loadHtml(view('finance.pdf', compact('document', 'snapshot', 'ksef', 'qr', 'logo'))->render(), 'UTF-8');
        $pdf->render();

        return $pdf->output();
    }

    public function xml(stdClass $document): string
    {
        $packet = DB::table('finance_ksef_jobs')->where('document_id', $document->id)->first();
        if ($packet?->xml_cipher) {
            return Crypt::decryptString($packet->xml_cipher);
        }
        if (! in_array($document->kind, ['invoice', 'correction'], true)) {
            throw new ProviderFailure('not_invoice', false);
        }

        return app(InvoiceXml::class)->generate($document);
    }
}

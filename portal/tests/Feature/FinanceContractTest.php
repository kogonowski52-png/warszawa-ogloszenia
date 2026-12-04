<?php

namespace Tests\Feature;

use App\Modules\Finance\Finance;
use App\Modules\Finance\KsefApi;
use App\Modules\Finance\KsefWork;
use App\Modules\Finance\Providers\PayUProvider;
use App\Modules\Finance\Providers\ProviderFailure;
use App\Modules\Finance\Providers\Przelewy24Provider;
use App\Modules\Users\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

final class FinanceContractTest extends TestCase
{
    use RefreshDatabase;

    private const REFERENCE = '01KG0KAK000000000000000151';

    public function test_przelewy24_signatures_status_verification_and_refund_result(): void
    {
        Http::preventStrayRequests();
        $provider = new Przelewy24Provider('SANDBOX', ['merchant' => '101', 'pos' => '102', 'crc' => 'fixture-crc', 'key' => 'fixture-api-key']);
        $fields = ['merchantId' => 101, 'posId' => 102, 'sessionId' => self::REFERENCE, 'amount' => 1230,
            'originAmount' => 1230, 'currency' => 'PLN', 'orderId' => 451321, 'methodId' => 5, 'statement' => 'test / próba'];
        $signature = hash('sha384', Finance::json($fields + ['crc' => 'fixture-crc']));
        $notice = $provider->notification('payment', Finance::json($fields + ['sign' => $signature]), '');
        $this->assertSame(self::REFERENCE, $notice['reference']);
        $this->assertSame(1230, $notice['gross']);
        $this->assertSame('451321', $notice['remote_id']);
        Http::fake([
            'https://sandbox.przelewy24.pl/api/v1/transaction/by/sessionId/*' => Http::response(['data' => [
                'status' => 1, 'orderId' => 451321, 'sessionId' => self::REFERENCE, 'currency' => 'PLN', 'amount' => 1230,
            ]]),
            'https://sandbox.przelewy24.pl/api/v1/transaction/verify' => Http::response(['data' => ['status' => 'success']]),
            'https://sandbox.przelewy24.pl/api/v1/transaction/refund' => Http::response(['data' => [['orderId' => 451321,
                'sessionId' => self::REFERENCE, 'amount' => 500, 'status' => true]]]),
        ]);
        $payment = (object) ['reference' => self::REFERENCE, 'merchant' => '101', 'gross' => 1230, 'currency' => 'PLN', 'remote_id' => '451321'];
        $this->assertSame('captured', $provider->verify($payment, '451321')['state']);
        Http::assertSent(static fn (Request $request): bool => $request->method() === 'PUT'
            && str_ends_with($request->url(), '/transaction/verify') && $request['merchantId'] === 101
            && $request['sign'] === hash('sha384', Finance::json(['sessionId' => self::REFERENCE, 'orderId' => 451321,
                'amount' => 1230, 'currency' => 'PLN', 'crc' => 'fixture-crc'])));
        $refund = (object) ['public_id' => '01KG0KAK000000000000000152', 'gross' => 500];
        $this->assertSame('pending', $provider->refund($payment, $refund)['state']);
        $refundFields = ['orderId' => 451321, 'sessionId' => self::REFERENCE, 'refundsUuid' => $refund->public_id,
            'merchantId' => 101, 'amount' => 500, 'currency' => 'PLN', 'status' => 0];
        $this->assertSame('confirmed', $provider->notification('refund', Finance::json($refundFields + [
            'sign' => hash('sha384', Finance::json($refundFields + ['crc' => 'fixture-crc'])),
        ]), '')['state']);
        $this->expectException(ProviderFailure::class);
        $provider->notification('payment', Finance::json(array_replace($fields, ['amount' => 999, 'sign' => $signature])), '');
    }

    public function test_payu_oauth_hosted_checkout_signature_and_authoritative_status(): void
    {
        Http::preventStrayRequests();
        $host = 'https://secure.snd.payu.com';
        $order = ['orderId' => 'PAYU-FIXTURE', 'extOrderId' => self::REFERENCE, 'status' => 'COMPLETED', 'totalAmount' => '1230',
            'currencyCode' => 'PLN', 'merchantPosId' => '321'];
        Http::fake([
            $host.'/pl/standard/user/oauth/authorize' => Http::response(['access_token' => 'oauth-fixture', 'expires_in' => 1800]),
            $host.'/api/v2_1/orders' => Http::response(['status' => ['statusCode' => 'SUCCESS'], 'orderId' => 'PAYU-FIXTURE',
                'extOrderId' => self::REFERENCE, 'redirectUri' => $host.'/pay/fixture'], 302),
            $host.'/api/v2_1/orders/PAYU-FIXTURE' => Http::response(['orders' => [$order]]),
            $host.'/api/v2_1/orders/PAYU-FIXTURE/refunds' => Http::sequence()->push(['orderId' => 'PAYU-FIXTURE', 'refund' => [
                'refundId' => 'REFUND-1', 'extRefundId' => 'REF-LOCAL', 'currencyCode' => 'PLN', 'amount' => '700', 'status' => 'PENDING',
            ]])->push(['refunds' => [['refundId' => 'REFUND-1', 'extRefundId' => 'REF-LOCAL', 'currencyCode' => 'PLN', 'amount' => '700', 'status' => 'FINALIZED']]]),
        ]);
        $provider = new PayUProvider('SANDBOX', ['merchant' => '321', 'secret' => 'fixture-oauth', 'signature' => 'fixture-second']);
        $payment = (object) ['reference' => self::REFERENCE, 'merchant' => '321', 'gross' => 1230, 'currency' => 'PLN', 'remote_id' => 'PAYU-FIXTURE'];
        $sale = (object) ['number' => 'TEST-1', 'public_id' => self::REFERENCE,
            'buyer_cipher' => Finance::seal(['email' => 'buyer@example.test', 'purchase_ip' => '192.0.2.20'])];
        $this->assertSame($host.'/pay/fixture', $provider->register($payment, $sale)['redirect']);
        $body = Finance::json(['order' => $order]);
        $header = 'sender=checkout;signature='.md5($body.'fixture-second').';algorithm=MD5;content=DOCUMENT';
        $this->assertSame('completed', $provider->notification('payment', $body, $header)['state']);
        $this->assertSame('captured', $provider->verify($payment, 'PAYU-FIXTURE')['state']);
        $refund = (object) ['public_id' => 'REF-LOCAL', 'gross' => 700, 'remote_id' => 'REFUND-1'];
        $this->assertSame('pending', $provider->refund($payment, $refund)['state']);
        $this->assertSame('confirmed', $provider->refundStatus($payment, $refund)['state']);
        Http::assertSentCount(5);
        $this->expectException(ProviderFailure::class);
        $provider->notification('payment', $body.' ', $header);
    }

    public function test_ksef_challenge_encrypted_submission_status_and_upo_on_http_fixtures(): void
    {
        Http::preventStrayRequests();
        config(['finance.mode' => 'AUTOMATED_TEST', 'finance.test_key' => str_repeat('Q', 40), 'finance.ksef.test_token' => 'isolated-test-token-only']);
        $keys = openssl_pkey_new(['private_key_bits' => 2048]);
        $csr = openssl_csr_new(['commonName' => 'synthetic.test'], $keys);
        $cert = openssl_csr_sign($csr, null, $keys, 2);
        openssl_x509_export($cert, $pem);
        $public = preg_replace('/-----[^-]+-----|\s+/', '', $pem);
        $id = str_repeat('A', 43).'=';
        $valid = now()->addHour()->toIso8601String();
        $auth = ['token' => 'operation-token-fixture', 'validUntil' => $valid];
        $access = ['token' => 'access-token-fixture', 'validUntil' => $valid];
        $number = 'TEST-FV/2026/12/123456';
        $ksefNumber = '9918002307-20261204-ABCDEF-123456-AB'; // Synthetic response held inside a rolled-back test.
        $hash = null;
        $host = 'https://api-test.ksef.mf.gov.pl/v2';
        Http::fake([
            $host.'/security/public-key-certificates' => Http::response([['certificate' => $public, 'publicKeyId' => $id,
                'validFrom' => now()->subHour()->toIso8601String(), 'validTo' => $valid, 'usage' => ['KsefTokenEncryption', 'SymmetricKeyEncryption']]]),
            $host.'/auth/challenge' => Http::response(['challenge' => 'AUTH_CHALLENGE', 'timestampMs' => 1796385540000]),
            $host.'/auth/ksef-token' => Http::response(['referenceNumber' => 'AUTH-123456', 'authenticationToken' => $auth], 202),
            $host.'/auth/AUTH-123456' => Http::response(['status' => ['code' => 200]]),
            $host.'/auth/token/redeem' => Http::response(['accessToken' => $access, 'refreshToken' => $auth]),
            $host.'/sessions/online' => Http::response(['referenceNumber' => 'SESSION-123456', 'validUntil' => $valid], 201),
            $host.'/sessions/online/SESSION-123456/invoices' => function (Request $request) use (&$hash) {
                $hash = $request['invoiceHash'];
                $encrypted = base64_decode($request['encryptedInvoiceContent'], true);
                $this->assertSame($request['encryptedInvoiceSize'], strlen($encrypted));
                $this->assertSame($request['encryptedInvoiceHash'], base64_encode(hash('sha256', $encrypted, true)));

                return Http::response(['referenceNumber' => 'INVOICE-123456'], 202);
            },
            $host.'/sessions/online/SESSION-123456/close' => Http::response('', 204),
            $host.'/sessions/SESSION-123456/invoices/INVOICE-123456' => static function () use (&$hash, $number, $ksefNumber) {
                return Http::response(['status' => ['code' => 200], 'referenceNumber' => 'INVOICE-123456', 'invoiceHash' => $hash,
                    'invoiceNumber' => $number, 'ksefNumber' => $ksefNumber]);
            },
            $host.'/sessions/SESSION-123456/invoices/INVOICE-123456/upo' => Http::response('<UPO><NumerKSeF>'.$ksefNumber.'</NumerKSeF></UPO>', 200,
                ['Content-Type' => 'application/xml']),
        ]);
        $actor = User::forceCreate(['name' => 'KSeF fixture', 'email' => 'fake-ksef@example.test', 'email_verified_at' => now()]);
        $snapshot = ['name' => 'Dane syntetyczne', 'nip' => '9918002307', 'line' => 'Ulica 1', 'postal' => '00-001', 'city' => 'Warszawa'];
        $sale = DB::table('finance_orders')->insertGetId(['public_id' => self::REFERENCE, 'number' => 'KSEF-TEST', 'user_id' => $actor->id,
            'checkout_key' => (string) Str::uuid(), 'checkout_hash' => str_repeat('a', 64), 'mode' => 'AUTOMATED_TEST',
            'net' => 1000, 'tax' => 230, 'gross' => 1230, 'discount' => 0, 'buyer_cipher' => Finance::seal($snapshot),
            'seller_cipher' => Finance::seal($snapshot), 'terms' => '{}', 'created_at' => now(), 'expires_at' => now()->addMinutes(30)]);
        $doc = DB::table('finance_documents')->insertGetId(['public_id' => (string) Str::ulid(), 'order_id' => $sale, 'kind' => 'invoice',
            'number' => $number, 'issue_key' => 'ksef-fixture', 'snapshot_cipher' => Finance::seal(['seller' => $snapshot, 'buyer' => $snapshot, 'lines' => [
                ['name' => 'Pakiet', 'quantity' => 1, 'tax_code' => '23', 'tax_exemption' => null, 'net' => 1000, 'tax' => 230, 'gross' => 1230],
            ]]), 'net' => 1000, 'tax' => 230, 'gross' => 1230, 'issued_on' => '2026-12-04', 'sold_on' => '2026-12-04', 'ksef_required' => true]);
        DB::table('finance_ksef_jobs')->insert(['document_id' => $doc, 'environment' => 'test', 'state' => 'queued', 'updated_at' => now()]);
        for ($count = 0; $count < 6; $count++) {
            app(KsefWork::class)->advance($doc);
        }
        $this->assertDatabaseHas('finance_ksef_jobs', ['document_id' => $doc, 'state' => 'accepted', 'ksef_number' => $ksefNumber, 'auth_cipher' => null]);
        Http::assertSent(static fn (Request $request): bool => str_ends_with($request->url(), '/auth/ksef-token')
            && $request['publicKeyId'] === $id && strlen(base64_decode($request['encryptedToken'])) === 256
            && $request['contextIdentifier'] === ['type' => 'Nip', 'value' => '9918002307']);
        $this->expectException(ProviderFailure::class);
        new KsefApi('production', 'AUTOMATED_TEST');
    }
}

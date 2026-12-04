<?php

namespace App\Modules\Finance;

use App\Modules\Finance\Providers\ProviderFailure;
use App\Modules\Finance\Providers\ProviderHttp;
use DOMDocument;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use stdClass;

final class KsefWork
{
    public function advance(int $id): void
    {
        $job = DB::table('finance_ksef_jobs')->where('document_id', $id)->firstOrFail();
        if (in_array($job->state, ['accepted', 'rejected', 'review'], true)) {
            return;
        }
        $document = DB::table('finance_documents')->where('id', $id)->firstOrFail();
        $order = DB::table('finance_orders')->where('id', $document->order_id)->firstOrFail(['mode']);
        $api = new KsefApi($job->environment, $order->mode);
        $data = Finance::unseal($document->snapshot_cipher);
        $auth = $job->auth_cipher ? Finance::unseal($job->auth_cipher) : [];
        $bearer = $this->authenticate($api, $job, $auth, $data['seller']['nip']);
        if ($bearer === null) {
            return;
        }
        match ($job->state) {
            'queued' => $this->open($api, $job, $document, $bearer),
            'opening' => $this->uncertain($job, $document, 'ksef_open_uncertain'),
            'sending' => $this->discover($api, $job, $document, $bearer),
            'closing' => $this->close($api, $job, $bearer),
            'checking' => $this->status($api, $job, $document, $bearer),
            'upo' => $this->upo($api, $job, $document, $bearer),
            default => throw new ProviderFailure('ksef_unknown_state', false),
        };
    }

    private function authenticate(KsefApi $api, stdClass $job, array $auth, string $nip): ?string
    {
        if (isset($auth['access']['validUntil']) && Carbon::parse($auth['access']['validUntil'])->isAfter(now()->addSeconds(25))) {
            return $this->bearer($auth['access']['token'] ?? null);
        }
        if (isset($auth['refresh']['validUntil']) && Carbon::parse($auth['refresh']['validUntil'])->isAfter(now()->addMinute())) {
            $result = $api->json('POST', '/auth/token/refresh', $this->bearer($auth['refresh']['token'] ?? null));
            $auth['access'] = $result['accessToken'] ?? [];
            $this->save($job, ['auth_cipher' => Finance::seal($auth)]);

            return null;
        }
        if (isset($auth['operation'], $auth['reference'])) {
            if (Carbon::parse($auth['operation']['validUntil'])->isPast()) {
                $this->save($job, ['auth_cipher' => null]);

                return null;
            }
            $operationToken = $this->bearer($auth['operation']['token'] ?? null);
            $result = $api->json('GET', '/auth/'.$auth['reference'], $operationToken);
            $code = ProviderHttp::amount($result['status']['code'] ?? null);
            if ($code === 100) {
                throw new ProviderFailure('ksef_auth_pending');
            }
            if ($code !== 200) {
                throw new ProviderFailure('ksef_auth_rejected', false);
            }
            $result = $api->json('POST', '/auth/token/redeem', $operationToken);
            $this->save($job, ['auth_cipher' => Finance::seal(['access' => $result['accessToken'] ?? [],
                'refresh' => $result['refreshToken'] ?? []])]);

            return null;
        }
        $challenge = $api->json('POST', '/auth/challenge');
        $timestamp = $challenge['timestampMs'] ?? null;
        if (! is_int($timestamp) || ! is_string($challenge['challenge'] ?? null)) {
            throw new ProviderFailure('ksef_challenge', false);
        }
        $packet = $api->rsa('KsefTokenEncryption', $api->token.'|'.$timestamp);
        $result = $api->json('POST', '/auth/ksef-token', null, [
            'challenge' => $challenge['challenge'], 'contextIdentifier' => ['type' => 'Nip', 'value' => $nip],
            'encryptedToken' => $packet['encrypted'], 'publicKeyId' => $packet['id'],
        ]);
        $this->save($job, ['auth_cipher' => Finance::seal(['reference' => KsefApi::reference($result['referenceNumber'] ?? null),
            'operation' => $result['authenticationToken'] ?? []])]);

        return null;
    }

    private function open(KsefApi $api, stdClass $job, stdClass $document, string $bearer): void
    {
        $xml = app(InvoiceXml::class)->generate($document);
        $key = random_bytes(32);
        $iv = random_bytes(16);
        $encrypted = $api->rsa('SymmetricKeyEncryption', $key);
        $this->save($job, ['state' => 'opening', 'xml_cipher' => Crypt::encryptString($xml), 'xml_digest' => hash('sha256', $xml)], false);
        $result = $api->json('POST', '/sessions/online', $bearer, [
            'formCode' => ['systemCode' => 'FA (3)', 'schemaVersion' => '1-0E', 'value' => 'FA'],
            'encryption' => ['encryptedSymmetricKey' => $encrypted['encrypted'], 'publicKeyId' => $encrypted['id'], 'initializationVector' => base64_encode($iv)],
        ]);
        $reference = KsefApi::reference($result['referenceNumber'] ?? null);
        $cipher = openssl_encrypt($xml, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
        if ($cipher === false) {
            throw new ProviderFailure('ksef_crypto', false);
        }
        $this->save($job, ['state' => 'sending', 'session_ref' => $reference], false);
        $result = $api->json('POST', '/sessions/online/'.$reference.'/invoices', $bearer, [
            'invoiceHash' => base64_encode(hash('sha256', $xml, true)), 'invoiceSize' => strlen($xml),
            'encryptedInvoiceHash' => base64_encode(hash('sha256', $cipher, true)), 'encryptedInvoiceSize' => strlen($cipher),
            'encryptedInvoiceContent' => base64_encode($cipher),
        ]);
        $this->save($job, ['state' => 'closing', 'invoice_ref' => KsefApi::reference($result['referenceNumber'] ?? null)]);
    }

    private function discover(KsefApi $api, stdClass $job, stdClass $document, string $bearer): void
    {
        $response = $api->json('GET', '/sessions/'.$job->session_ref.'/invoices', $bearer);
        foreach ($response['invoices'] ?? [] as $invoice) {
            if (($invoice['invoiceHash'] ?? '') === $this->hash($job)) {
                $this->save($job, ['state' => 'closing', 'invoice_ref' => KsefApi::reference($invoice['referenceNumber'] ?? null)]);

                return;
            }
        }
        $this->uncertain($job, $document, 'ksef_send_uncertain');
    }

    private function close(KsefApi $api, stdClass $job, string $bearer): void
    {
        // Persist the next step so a lost response never causes a second invoice submission.
        $this->save($job, ['state' => 'checking'], false);
        $api->request('POST', '/sessions/online/'.$job->session_ref.'/close', $bearer);
        $this->save($job, []);
    }

    private function status(KsefApi $api, stdClass $job, stdClass $document, string $bearer): void
    {
        $path = '/sessions/'.$job->session_ref.'/invoices/'.$job->invoice_ref;
        $result = $api->json('GET', $path, $bearer);
        $code = ProviderHttp::amount($result['status']['code'] ?? null);
        if ($code < 200) {
            throw new ProviderFailure('ksef_processing');
        }
        if (($result['invoiceHash'] ?? '') !== $this->hash($job) || ($result['referenceNumber'] ?? '') !== $job->invoice_ref) {
            $this->uncertain($job, $document, 'ksef_invoice_mismatch');

            return;
        }
        if ($code !== 200) {
            $this->save($job, ['state' => 'rejected', 'last_code' => $code, 'auth_cipher' => null], false);
            Finance::issue('ksef:'.$job->document_id, 'ksef_rejected', $document->order_id, ['status' => $code]);

            return;
        }
        $number = KsefApi::reference($result['ksefNumber'] ?? null);
        if (($result['invoiceNumber'] ?? '') !== $document->number || ! preg_match('/\A[A-Z0-9]{10}-[0-9]{8}-[0-9A-F]{6}-?[0-9A-F]{6}-[0-9A-F]{2}\z/D', $number)) {
            $this->uncertain($job, $document, 'ksef_invoice_mismatch');

            return;
        }
        $this->save($job, ['state' => 'upo', 'ksef_number' => $number, 'last_code' => $code]);
    }

    private function upo(KsefApi $api, stdClass $job, stdClass $document, string $bearer): void
    {
        $xml = $api->request('GET', '/sessions/'.$job->session_ref.'/invoices/'.$job->invoice_ref.'/upo', $bearer)->body();
        $dom = new DOMDocument;
        if (! @$dom->loadXML($xml, LIBXML_NONET) || $dom->doctype || ! str_contains($dom->textContent, $job->ksef_number)) {
            throw new ProviderFailure('ksef_upo_response', false);
        }
        DB::transaction(function () use ($job, $document, $xml): void {
            $this->save($job, ['state' => 'accepted', 'auth_cipher' => null, 'upo_cipher' => Crypt::encryptString($xml)], false);
            Finance::audit('invoice.created', $document->order_id, entity: $job->document_id, details: ['ksef' => true]);
        }, 3);
    }

    private function bearer(mixed $body): string
    {
        if (! is_string($body) || strlen($body) > 8192 || ! preg_match('/\A[A-Za-z0-9._~+\/=\-]+\z/D', $body)) {
            throw new ProviderFailure('ksef_bearer_invalid', false);
        }

        return $body;
    }

    private function hash(stdClass $job): string
    {
        return base64_encode(hex2bin($job->xml_digest));
    }

    private function uncertain(stdClass $job, stdClass $document, string $kind): void
    {
        $this->save($job, ['state' => 'review', 'auth_cipher' => null], false);
        Finance::issue('ksef:'.$job->document_id, $kind, $document->order_id);
    }

    private function save(stdClass $job, array $fields, bool $again = true): void
    {
        DB::table('finance_ksef_jobs')->where('document_id', $job->document_id)->update($fields + ['updated_at' => now()]);
        if ($again) {
            FinanceWork::queue('ksef', $job->document_id, true);
        }
    }
}

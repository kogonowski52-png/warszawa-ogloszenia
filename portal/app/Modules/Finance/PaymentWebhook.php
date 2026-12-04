<?php

namespace App\Modules\Finance;

use App\Modules\Finance\Providers\ProviderFailure;
use App\Modules\Finance\Providers\Providers;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

final class PaymentWebhook
{
    public function __invoke(Request $request, Providers $providers, PaymentFlow $flow): Response
    {
        $operator = (string) $request->route('operator');
        $kind = (string) $request->route('kind');
        $mode = Finance::mode();
        abort_if($mode === 'DISABLED' || ($operator === 'test' && $mode !== 'AUTOMATED_TEST'), 404);
        abort_unless($request->isSecure() || ($operator === 'test' && app()->environment('testing')), 403);
        $length = (int) $request->header('Content-Length', '0');
        abort_if($length > 16384, 413);
        abort_unless($request->isJson(), 415);
        $body = $request->getContent();
        abort_if($body === '' || strlen($body) > 16384, 413);
        try {
            $provider = $providers->get($operator, $mode);
            $signature = $operator === 'test' ? $request->header('X-Test-Signature') : $request->header('OpenPayU-Signature');
            $notice = $provider->notification($kind, $body, (string) $signature);
            $accepted = $flow->accept($operator, $kind, $notice);
        } catch (ProviderFailure $error) {
            Log::notice('Odrzucone powiadomienie płatnicze.', ['operator' => $operator, 'code' => $error->reason]);

            return response('', 400);
        }
        if (! $accepted) {
            return response('', 409);
        }

        return response('', 200);
    }
}

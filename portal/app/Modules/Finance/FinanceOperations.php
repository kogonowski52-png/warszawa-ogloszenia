<?php

namespace App\Modules\Finance;

use App\Modules\Monetization\Credits;
use App\Modules\Users\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class FinanceOperations
{
    public function save(User $actor, Request $request, string $action): void
    {
        if ($action === 'settlements') {
            $data = $request->validate(['file' => ['required', 'file', 'max:256'],
                'operator' => ['required', Rule::in(['p24', 'payu'])], 'mode' => ['required', Rule::in(['LIVE', 'SANDBOX'])],
                'merchant' => ['required', 'regex:/\A[0-9]{1,18}\z/D']]);
            app(Reconciliation::class)->import($actor, $data['operator'], $data['mode'], $data['merchant'], $data['file']->getPathname());

            return;
        }
        $data = $request->validate(['id' => ['required', 'integer', 'min:1']]);
        $id = (int) $data['id'];
        match ($action) {
            'refund' => app(Refunds::class)->decide($actor, $id, $request->validate(['approve' => ['required', 'boolean']])['approve'] == 1),
            'refund-request' => $this->refund($actor, $request, $id),
            'claim' => $this->claim($actor, $request, $id),
            'issue' => $this->issue($actor, $request, $id),
            'verify', 'fulfil', 'ksef', 'documents' => $this->retry($actor, $id, $action),
            'entitlements' => $this->entitlements($actor, $id),
            default => abort(404),
        };
    }

    private function refund(User $actor, Request $request, int $id): void
    {
        $values = $request->validate(['key' => ['required', 'uuid'], 'gross' => ['required', 'integer', 'between:1,100000000'],
            'reason' => ['required', 'string', 'max:900']]);
        app(Refunds::class)->request($actor, $id, (int) $values['gross'], $values['key'], $values['reason']);
    }

    private function claim(User $actor, Request $request, int $id): void
    {
        $values = $request->validate(['state' => ['required', Rule::in(['review', 'resolved', 'rejected'])],
            'decision' => ['required', 'string', 'max:1800']]);
        DB::transaction(function () use ($actor, $values, $id): void {
            $query = DB::table('finance_claims')->where('id', $id);
            $claim = (clone $query)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($claim->state, ['open', 'review'], true), 409);
            $query->update(['state' => $values['state'], 'updated_at' => now()]);
            DB::table('finance_claim_messages')->insert(['claim_id' => $id, 'actor_id' => $actor->id,
                'body_cipher' => Finance::seal(['text' => $values['decision']]), 'created_at' => now()]);
            Finance::audit('claim.decided', $claim->order_id, $actor->id, $id, ['previous' => $claim->state, 'state' => $values['state']]);
        }, 3);
    }

    private function issue(User $actor, Request $request, int $id): void
    {
        $data = $request->validate(['decision' => ['required', 'string', 'max:900']]);
        DB::transaction(function () use ($actor, $data, $id): void {
            $query = DB::table('finance_issues')->where(['id' => $id, 'state' => 'open']);
            $issue = (clone $query)->lockForUpdate()->firstOrFail();
            $query->update(['state' => 'resolved', 'resolved_at' => now(), 'resolved_by' => $actor->id,
                'details' => Finance::json(Finance::decode($issue->details) + ['resolution_cipher' => Finance::seal(['reason' => $data['decision']])])]);
            Finance::audit('reconcile.resolved', $issue->order_id, $actor->id, $id);
        }, 3);
    }

    private function retry(User $actor, int $id, string $kind): void
    {
        DB::transaction(function () use ($actor, $id, $kind): void {
            $order = null;
            if ($kind === 'ksef') {
                $job = DB::table('finance_ksef_jobs')->where('document_id', $id)->firstOrFail();
                abort_if(in_array($job->state, ['accepted', 'rejected', 'review'], true), 409);
                $order = DB::table('finance_documents')->where('id', $id)->value('order_id');
            } elseif ($kind === 'verify') {
                $payment = DB::table('finance_payments')->where('id', $id)->firstOrFail();
                abort_if($payment->state === 'captured', 409);
                $order = $payment->order_id;
            } else {
                $sale = DB::table('finance_orders')->where('id', $id)->lockForUpdate()->firstOrFail();
                abort_if($kind === 'fulfil' && ($sale->status !== 'paid' || $sale->delivery_status !== 'queued'), 409);
                $order = $id;
            }
            FinanceWork::queue($kind, $id, true);
            Finance::audit('work.retry', $order, $actor->id, $id, ['kind' => $kind]);
        }, 3);
    }

    private function entitlements(User $actor, int $id): void
    {
        DB::transaction(function () use ($actor, $id): void {
            $sale = DB::table('finance_orders')->where('id', $id)->lockForUpdate()->firstOrFail();
            abort_unless($sale->status === 'refunded' && $sale->delivery_status === 'done', 409);
            if ($sale->company_id) {
                DB::table('company_sites')->where('id', $sale->company_id)->lockForUpdate()->firstOrFail();
            }
            $ids = DB::table('finance_items')->where('order_id', $id)->pluck('id');
            $published = DB::table('listing_publication_grants')->whereIn('finance_item_id', $ids)->whereNull('consumed_at')
                ->whereNull('revoked_at')->update(['revoked_at' => now()]);
            $plans = DB::table('company_grants')->whereIn('finance_item_id', $ids)->whereNull('revoked_at')->update(['revoked_at' => now()]);
            $leads = DB::table('lead_grants')->whereIn('finance_item_id', $ids)->where('expires_at', '>', now())->lockForUpdate()->get();
            foreach ($leads as $grant) {
                DB::table('lead_grants')->where('id', $grant->id)->update(['available' => 0, 'expires_at' => DB::raw('GREATEST(UTC_TIMESTAMP(6), starts_at + INTERVAL 1 MICROSECOND)')]);
                DB::table('lead_ledger')->insertOrIgnore(['company_id' => $grant->company_id, 'grant_id' => $grant->id, 'actor_id' => $actor->id,
                    'entry_key' => 'finance:revoked:'.$grant->id, 'kind' => 'correction', 'units' => -$grant->available,
                    'created_at' => now()]);
            }
            Credits::revokeOrder($sale);
            Finance::audit('order.entitlements_adjusted', $id, $actor->id, details: ['publications' => $published, 'plans' => $plans, 'credit_groups' => $leads->count()]);
        }, 3);
    }
}

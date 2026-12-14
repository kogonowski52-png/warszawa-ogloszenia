<?php

namespace App\Modules\Administration;

use App\Modules\Finance\Finance;
use App\Modules\Users\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use stdClass;

/**
 * @phpstan-type Source array{Builder,string,string,string,string,string}
 * @phpstan-type Cursor array{string,string,int}
 */
final class AuditProjection
{
    public const MODULES = ['central' => 'Administracja', 'accounts' => 'Konta', 'moderation' => 'Moderacja',
        'payments' => 'Płatności', 'advertising' => 'Reklamy', 'configuration' => 'Konfiguracja',
        'permissions' => 'Uprawnienia', 'bulk' => 'Operacje masowe'];

    private const PERMISSION_EVENTS = ['admin.user.roles', 'admin.user.permissions', 'admin.user.sessions', 'administrator.installed'];

    /** @return array<string,mixed> */
    public function filters(Request $request): array
    {
        return $request->validate([
            'module' => ['nullable', Rule::in(array_keys(self::MODULES))], 'operation' => 'nullable|regex:/\A[a-z0-9._-]{2,64}\z/',
            'object' => 'nullable|regex:/\A[a-z0-9._-]{2,48}\z/',
            'record' => 'nullable|regex:/\A[a-zA-Z0-9._-]{1,72}\z/', 'operator' => 'nullable|integer|min:1',
            'correlation' => 'nullable|regex:/\A[a-zA-Z0-9._:-]{1,96}\z/', 'since' => 'nullable|date_format:Y-m-d',
            'until' => ['nullable', 'date_format:Y-m-d', ...($request->filled('since') ? ['after_or_equal:since'] : [])],
            'cursor_time' => 'nullable|required_with:cursor_source,cursor_id|date_format:Y-m-d H:i:s.u',
            'cursor_source' => 'nullable|required_with:cursor_time,cursor_id|regex:/\A[a-z-]{2,30}\z/',
            'cursor_id' => 'nullable|required_with:cursor_time,cursor_source|integer|min:1',
        ]);
    }

    /**
     * @param  array<string,mixed>  $input
     * @return list<stdClass>
     */
    public function page(User $actor, array $input, int $limit = 26): array
    {
        $until = isset($input['until']) ? Carbon::parse($input['until'], 'Europe/Warsaw')->addDay()->utc() : ($input['snapshot_until'] ?? now()->addMicrosecond());
        $since = isset($input['since']) ? Carbon::parse($input['since'], 'Europe/Warsaw')->utc() : $until->copy()->subDays(30);
        $items = [];
        foreach ($this->sources($actor, $input['module'] ?? null) as $source => $data) {
            [$query, $module, $action, $date, $objectKey, $correlation] = $data;
            if (($input['correlation'] ?? null) && $correlation === 'NULL') {
                continue;
            }
            $query->where($date, '>=', $since->format('Y-m-d H:i:s.u'))->where($date, '<', $until->format('Y-m-d H:i:s.u'))
                ->when($input['operation'] ?? null, fn ($q, $value) => $q->where($action, $value))
                ->when($input['operator'] ?? null, fn ($q, $value) => $q->where('a.actor_id', $value))
                ->when($input['correlation'] ?? null, fn ($q, $value) => $q->where($correlation, $value))
                ->when($input['record'] ?? null, fn ($q, $value) => $q->whereRaw("CAST($objectKey AS CHAR) = ?", [$value]));
            if (isset($input['object'])) {
                $query->having('object_type', '=', $input['object']);
            }
            if (isset($input['cursor_time'])) {
                $this->before($query, $date, $source, [$input['cursor_time'], $input['cursor_source'], (int) $input['cursor_id']]);
            }
            $query->addSelect('a.id as event_id', 'a.actor_id', $action.' as operation')
                ->selectRaw("DATE_FORMAT($date, '%Y-%m-%d %H:%i:%s.%f') AS occurred_at, $objectKey AS object_key, $correlation AS correlation, ? AS module, ? AS source", [$module, $source]);
            array_push($items, ...$query->orderByDesc($date)->orderByDesc('a.id')->limit($limit)->get()->all());
        }
        usort($items, static fn (stdClass $left, stdClass $right): int => [$right->occurred_at, $right->source, $right->event_id]
            <=> [$left->occurred_at, $left->source, $left->event_id]);

        return array_slice($items, 0, $limit);
    }

    /** @return array{cursor_time:string,cursor_source:string,cursor_id:int} */
    public static function cursor(stdClass $row): array
    {
        return ['cursor_time' => Carbon::parse($row->occurred_at, 'UTC')->format('Y-m-d H:i:s.u'),
            'cursor_source' => $row->source, 'cursor_id' => $row->event_id];
    }

    /** @param Cursor $cursor */
    private function before(Builder $query, string $date, string $source, array $cursor): void
    {
        [$at, $previous, $id] = $cursor;
        if ($source !== $previous) {
            $query->where($date, $source < $previous ? '<=' : '<', $at);

            return;
        }
        $query->where(static fn ($q) => $q->where($date, '<', $at)
            ->orWhere(static fn ($same) => $same->where($date, $at)->where('a.id', '<', $id)));
    }

    /** @return array<string,Source> */
    private function sources(User $actor, ?string $selected): array
    {
        $sources = $this->central($actor);
        if ($actor->can('users.read')) {
            $account = DB::table('account_events as a')->selectRaw("'account' AS object_type, NULL AS fields, NULL AS result");
            $accountReason = $actor->can('users.status')
                ? "CASE WHEN a.kind = 'admin.user.status' THEN JSON_UNQUOTE(JSON_EXTRACT(a.details,'$.reason')) ELSE NULL END"
                : 'NULL';
            $account->selectRaw("$accountReason AS reason");
            $sources['account'] = [(clone $account)->whereNotIn('a.kind', self::PERMISSION_EVENTS), 'accounts', 'a.kind', 'a.occurred_at', 'a.subject_id', 'NULL'];
            if ($actor->canAny(['users.roles', 'users.permissions', 'users.sessions'])) {
                $sources['permission'] = [$account->whereIn('a.kind', self::PERMISSION_EVENTS), 'permissions', 'a.kind', 'a.occurred_at', 'a.subject_id', 'NULL'];
            }
        }
        if ($actor->can('listings.review')) {
            $listings = DB::table('listing_events as a')->join('listings as l', 'l.id', '=', 'a.listing_id')
                ->where(fn ($q) => $q->where('a.action', 'like', 'review.%')->orWhere('a.action', 'like', 'report.%')->orWhereIn('a.action', ['submit', 'publish', 'reject']))
                ->selectRaw("'listing' AS object_type, JSON_OBJECT('previous', a.old_status, 'status', a.new_status) AS fields, a.reason AS reason, NULL AS result");
            $sources['listing'] = [$listings, 'moderation', 'a.action', 'a.created_at', 'l.public_id', 'a.event_key'];
        }
        if ($actor->can('requests.moderate')) {
            $requests = DB::table('request_events as a')->join('service_requests as j', 'j.id', '=', 'a.request_id')
                ->selectRaw("'job' AS object_type, JSON_OBJECT('previous', a.previous_state, 'status', a.next_state) AS fields, NULL AS reason, NULL AS result");
            $sources['request'] = [$requests, 'moderation', 'a.kind', 'a.created_at', 'j.public_id', 'NULL'];
        }
        if ($actor->can('companies.moderate')) {
            $reviews = DB::table('company_review_history as a')->join('company_reviews as r', 'r.id', '=', 'a.review_id')
                ->selectRaw("'company-review' AS object_type, NULL AS fields, NULL AS reason, NULL AS result");
            $sources['company-review'] = [$reviews, 'moderation', 'a.action', 'a.created_at', 'r.public_id', 'NULL'];
        }
        if ($actor->can('finance.reconcile')) {
            $mode = config('portal.demo') ? 'AUTOMATED_TEST' : (Finance::mode() === 'DISABLED' ? 'LIVE' : Finance::mode());
            $finance = DB::table('finance_audit as a')->leftJoin('finance_orders as o', 'o.id', '=', 'a.order_id')
                ->where(fn ($q) => $q->where('o.mode', $mode)->orWhereNull('a.order_id'))
                ->selectRaw("'finance-order' AS object_type, NULL AS fields, NULL AS reason, NULL AS result");
            $sources['finance'] = [$finance, 'payments', 'a.event', 'a.created_at', 'o.public_id', 'NULL'];
        }
        if ($actor->can('monetization.reports')) {
            $monetization = DB::table('mon_audit as a')->selectRaw("'benefit' AS object_type, NULL AS fields, NULL AS reason, NULL AS result");
            $sources['monetization'] = [$monetization, 'payments', 'a.action', 'a.created_at', 'a.entity_id', 'NULL'];
        }
        if ($actor->canAny(['advertising.moderate', 'advertising.reports', 'adsense.configure', 'adsense.moderate', 'adsense.reports'])) {
            $ads = DB::table('ad_audit as a')->leftJoin('ad_campaigns as c', 'c.id', '=', 'a.campaign_id')
                ->selectRaw("'campaign' AS object_type, NULL AS fields, NULL AS reason, NULL AS result");
            $ads->where(static function ($allowed) use ($actor): void {
                if ($actor->can('advertising.reports')) {
                    $allowed->orWhere('a.action', 'not like', 'adsense.%');
                } elseif ($actor->can('advertising.moderate')) {
                    $allowed->orWhereIn('a.action', ['admin.campaign', 'admin.creative', 'campaign.submitted', 'creative.submitted', 'sponsored.approved', 'sponsored.rejected']);
                }
                if ($actor->can('adsense.configure')) {
                    $allowed->orWhere('a.action', 'like', 'adsense.%');
                } else {
                    if ($actor->can('adsense.moderate')) {
                        $allowed->orWhereIn('a.action', ['adsense.review', 'adsense.category']);
                    }
                    if ($actor->can('adsense.reports')) {
                        $allowed->orWhere('a.action', 'like', 'adsense.report.%');
                    }
                }
            });
            $sources['advertising'] = [$ads, 'advertising', 'a.action', 'a.created_at', 'c.public_id', 'NULL'];
        }

        return array_filter($sources, static fn (array $source): bool => $selected === null || $source[1] === $selected);
    }

    /** @return array<string,Source> */
    private function central(User $actor): array
    {
        $configuration = ['appearance' => 'portal.appearance', 'portal_media' => 'portal.media', 'installation' => 'admin.maintenance',
            'backup' => 'admin.backups'];
        $cases = OperationsController::auditTypes() + ['queue' => 'admin.queue', 'audit' => 'admin.audit.export'];
        $cases['finance-claim'] = 'finance.reconcile';
        $cases['finance-issue'] = 'finance.reconcile';
        $central = DB::table('admin_audit_events as a')->select('a.object_type', 'a.fields', 'a.reason', 'a.result');
        $types = static fn (array $abilities): array => array_keys(array_filter($abilities, $actor->can(...)));
        $groups = [
            'central' => [(clone $central)->where(fn ($scope) => $scope->whereIn('a.object_type', $types($cases))
                ->whereNotIn('a.object_type', ['finance-claim', 'finance-issue', 'listing'])
                ->when($actor->can('listings.review'), fn ($q) => $q->orWhere(fn ($listing) => $listing->where('a.object_type', 'listing')
                    ->where('a.operation', 'not like', 'listing.bulk.%')->where('a.operation', 'not like', 'listing.category.%')))), 'central'],
            'configuration' => [(clone $central)->whereIn('a.object_type', $types($configuration)), 'configuration'],
        ];
        if ($actor->can('listings.review') || $actor->can('listings.control')) {
            $groups['bulk'] = [(clone $central)->where(static fn ($q) => $q->where('a.object_type', 'listing-batch')
                ->orWhere(fn ($list) => $list->where('a.object_type', 'listing')->where(fn ($ops) => $ops
                    ->where('a.operation', 'like', 'listing.bulk.%')->orWhere('a.operation', 'like', 'listing.category.%')))), 'bulk'];
        }
        if ($actor->can('finance.reconcile')) {
            $groups['finance-case'] = [(clone $central)->whereIn('a.object_type', ['finance-claim', 'finance-issue']), 'payments'];
        }
        $sources = [];
        foreach ($groups as $key => [$query, $module]) {
            $sources[$key] = [$query, $module, 'a.operation', 'a.occurred_at', 'a.object_key', 'a.correlation'];
        }

        return $sources;
    }
}

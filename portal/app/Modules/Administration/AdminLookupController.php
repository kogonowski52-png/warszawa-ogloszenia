<?php

namespace App\Modules\Administration;

use App\Modules\Identity\AccountAudit;
use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

/** @phpstan-type Result array{label: string, reference: string, url: string} */
final class AdminLookupController
{
    public function __invoke(Request $request): View
    {
        $term = $request->isMethod('post')
            ? trim($request->validate(['q' => 'required|string|min:3|max:80'])['q'])
            : '';
        $groups = [];
        /** @var User $actor */
        $actor = $request->user();
        if (mb_strlen($term) >= 3) {
            $groups = $this->lookup($term, $actor);
        }

        return view('admin.lookup', compact('term', 'groups'));
    }

    /** @return array<string, list<Result>> */
    private function lookup(string $term, User $actor): array
    {
        $results = [];
        $publicId = Str::isUlid($term) ? strtoupper($term) : null;
        $prefix = addcslashes($term, '\\%_').'%';
        if ($actor->can('listings.manage')) {
            $items = DB::table('listings')
                ->when($publicId !== null, fn ($query) => $query->where('public_id', $publicId),
                    fn ($query) => $query->where('title', 'like', $prefix))
                ->orderByDesc('id')->limit(6)->get(['public_id', 'title']);
            $results['Ogłoszenia'] = $items->map(fn (stdClass $row): array => $this->result($row->title, $row->public_id,
                route('admin.listings.show', $row->public_id)))->all();
        }
        if ($actor->can('users.read')) {
            $results['Użytkownicy'] = $this->accounts($actor, $term, $publicId);
        }
        if ($actor->can('companies.moderate')) {
            $items = DB::table('company_sites')->where(function ($query) use ($term, $prefix, $publicId): void {
                $query->where('name', 'like', $prefix);
                if (preg_match('/\A[0-9]{10}\z/', $term)) {
                    $query->orWhere('nip', $term);
                }
                if ($publicId !== null) {
                    $query->orWhere('public_id', $publicId);
                }
            })->orderByDesc('id')->limit(6)->get(['public_id', 'name']);
            $results['Firmy'] = $items->map(fn (stdClass $row): array => $this->result($row->name, $row->public_id,
                route('admin.companies.show', $row->public_id)))->all();
        }
        if ($actor->can('finance.orders')) {
            $items = DB::table('finance_orders')->where('number', $term)
                ->when($publicId !== null, fn ($query) => $query->orWhere('public_id', $publicId))
                ->limit(6)->get(['public_id', 'number']);
            $results['Zamówienia'] = $items->map(fn (stdClass $row): array => $this->result($row->number, $row->public_id,
                route('admin.finance.order', $row->public_id)))->all();
        }
        if ($actor->can('finance.documents')) {
            $items = DB::table('finance_documents')->where('number', $term)
                ->whereIn('kind', ['invoice', 'correction', 'proforma'])->limit(6)->get(['public_id', 'number']);
            $results['Dokumenty'] = $items->map(fn (stdClass $row): array => $this->result($row->number, $row->public_id,
                route('admin.finance.document', [$row->public_id, 'pdf'])))->all();
        }
        if ($publicId !== null && $actor->can('advertising.moderate')) {
            $items = DB::table('ad_campaigns')->where('public_id', $publicId)->limit(1)->get(['public_id', 'name']);
            $results['Kampanie'] = $items->map(fn (stdClass $row): array => $this->result($row->name, $row->public_id,
                route('admin.ads.index', ['tab' => 'moderacja', 'kampania' => $row->public_id])))->all();
        }
        if ($publicId !== null && $actor->can('listings.reports')) {
            $items = DB::table('listing_reports')->where('public_id', $publicId)->limit(1)->get(['public_id']);
            $results['Zgłoszenia'] = $items->map(fn (stdClass $row): array => $this->result('Zgłoszenie ogłoszenia', $row->public_id,
                route('admin.listings.reports', ['sprawa' => $row->public_id])))->all();
        }

        return array_filter($results);
    }

    /** @return list<Result> */
    private function accounts(User $actor, string $term, ?string $publicId): array
    {
        $query = User::query();
        if ($publicId !== null) {
            $query->where('public_id', $publicId);
        } elseif ($actor->can('users.private') && filter_var($term, FILTER_VALIDATE_EMAIL)) {
            $query->where('email', mb_strtolower($term));
            if (! $actor->isSuperadmin()) {
                $query->whereDoesntHave('roles.permissions', fn ($query) => $query->where('permissions.slug', 'portal-admin'))
                    ->whereDoesntHave('permissions', fn ($query) => $query->where('permissions.slug', 'portal-admin'));
            }
            AccountAudit::record('admin.user.lookup', null, $actor);
        } else {
            return [];
        }

        return $query->limit(6)->get(['public_id', 'name'])
            ->map(fn (User $account): array => $this->result($account->name, $account->public_id,
                route('admin.users.show', $account->public_id)))->all();
    }

    /** @return Result */
    private function result(string $label, string $reference, string $url): array
    {
        return compact('label', 'reference', 'url');
    }
}

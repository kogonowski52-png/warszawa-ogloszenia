<?php

namespace App\Modules\Cms;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class CmsNewsletterAdmin
{
    public function index(): View
    {
        $items = DB::table('cms_newsletters')->latest('id')->simplePaginate(15);
        $counts = DB::table('cms_newsletter_deliveries')->whereIn('newsletter_id', collect($items->items())->pluck('id'))
            ->selectRaw('newsletter_id,state,COUNT(*) AS total')->groupBy('newsletter_id', 'state')->get()->groupBy('newsletter_id');
        $subscribers = DB::table('cms_subscribers')->whereNotNull('confirmed_at')->whereNull('unsubscribed_at')->whereNull('excluded_at')->count();
        $exclusions = DB::table('cms_subscribers')->whereNotNull('excluded_at')->orderByDesc('excluded_at')->limit(30)
            ->get(['public_id', 'excluded_at']);
        $categories = DB::table('cms_categories')->where('visible', true)->orderBy('position')->pluck('label', 'id');
        $locations = DB::table('locations')->where('is_active', true)->orderBy('name')->limit(180)->pluck('name', 'id');

        return view('cms.admin.newsletters', compact('items', 'counts', 'subscribers', 'exclusions', 'categories', 'locations'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['subject' => 'required|string|max:140', 'body' => 'required|string|max:16000', 'template' => 'required|in:digest,plain',
            'category_id' => ['nullable', 'integer', Rule::exists('cms_categories', 'id')->where('visible', true)],
            'location_id' => ['nullable', 'integer', Rule::exists('locations', 'id')->where('is_active', true)]]);
        $actor = Cms::operator($request);
        DB::table('cms_newsletters')->insert(['public_id' => (string) Str::ulid(), 'created_by' => $actor->id, 'subject' => $data['subject'],
            'body' => Cms::json(preg_split('/\R{2,}/u', $data['body'], -1, PREG_SPLIT_NO_EMPTY) ?: [$data['body']]),
            'template' => $data['template'], 'category_id' => $data['category_id'] ?? null, 'location_id' => $data['location_id'] ?? null, 'created_at' => now()]);

        return to_route('admin.cms.newsletters')->with('notice', 'Zapisano szkic newslettera.');
    }

    public function preview(string $identifier): View
    {
        $issue = DB::table('cms_newsletters')->where('public_id', $identifier)->firstOrFail();

        return view('cms.admin.newsletter-preview', ['issue' => $issue, 'contents' => Cms::decode($issue->body)]);
    }

    public function action(Request $request, string $identifier, string $action): RedirectResponse
    {
        $actor = Cms::operator($request);
        $input = $request->validate(['at' => 'nullable|date_format:Y-m-d\TH:i', 'offset' => 'nullable|in:+01:00,+02:00']);
        DB::transaction(function () use ($identifier, $action, $actor, $input): void {
            $query = DB::table('cms_newsletters')->where('public_id', $identifier);
            $campaign = (clone $query)->lockForUpdate()->firstOrFail();
            switch ($action) {
                case 'test':
                    abort_unless(CmsNewsletter::testMail() && str_ends_with($actor->email, '.test'), 422, 'Użyj wydzielonej skrzynki testowej.');
                    Mail::to($actor->email)->queue((new EditorialMail('Próba newslettera · '.$campaign->subject,
                        Cms::decode($campaign->body), $campaign->template))->onQueue('portal-newsletter')->afterCommit());
                    break;
                case 'schedule':
                    $at = Cms::at($input['at'] ?? null, $input['offset'] ?? null);
                    abort_unless(CmsNewsletter::testMail() && $campaign->state === 'draft' && $at && $at->isFuture(), 422, 'Wybierz przyszły termin w aktywnym środowisku testowym.');
                    $query->update(['state' => 'scheduled', 'scheduled_at' => $at]);
                    break;
                case 'cancel':
                    abort_unless(in_array($campaign->state, ['draft', 'scheduled', 'sending'], true), 409);
                    $query->update(['state' => 'cancelled', 'finished_at' => now()]);
                    break;
            }
            Cms::audit('newsletter.'.$action, actor: $actor, detail: $identifier);
        }, 3);

        return to_route('admin.cms.newsletters')->with('notice', 'Zapisano operację newslettera.');
    }

    public function exclude(Request $request): RedirectResponse
    {
        $fields = $request->validate(['subscriber' => 'required|ulid', 'exclude' => 'required|boolean']);
        DB::transaction(function () use ($fields, $request): void {
            $query = DB::table('cms_subscribers')->where('public_id', $fields['subscriber']);
            $row = (clone $query)->lockForUpdate()->firstOrFail();
            $query->update(['excluded_at' => $fields['exclude'] ? now() : null, 'access_version' => $row->access_version + 1]);
            Cms::audit('newsletter.exclusion', actor: Cms::operator($request), detail: $row->public_id);
        }, 3);

        return to_route('admin.cms.newsletters')->with('notice', 'Zapisano listę wykluczeń.');
    }
}

<?php

namespace App\Modules\ServiceRequests;

use App\Modules\Catalog\CatalogTree;
use App\Modules\GuestPublications\GuestJobs;
use App\Modules\GuestPublications\GuestOwner;
use App\Modules\GuestPublications\GuestSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class RequestWizard
{
    public function __construct(private RequestEditor $editor, private RequestForms $forms, private RequestWorkflow $workflow,
        private CatalogTree $tree, private RequestImages $images) {}

    public function start(Request $request): View
    {
        $key = (string) Str::uuid();
        $proof = $request->session()->get('jobs.guest');
        $resume = is_string($proof) ? DB::table('service_requests')->where('guest_digest', hash('sha256', $proof))->value('public_id') : null;

        $guestPublications = $request->user() === null && GuestSettings::get()['requests'];
        $guestKey = $guestPublications ? (string) Str::uuid() : null;
        if ($guestKey !== null) {
            $request->session()->put('guest_job_key', $guestKey);
        }

        return view('jobs.start', compact('key', 'resume', 'guestPublications', 'guestKey'));
    }

    public function begin(Request $request): RedirectResponse
    {
        if ($request->user() === null && ! GuestSettings::get()['requests'] && ! $request->session()->has('jobs.guest')) {
            return redirect()->guest(route('login'));
        }
        $key = $request->validate(['key' => 'required|uuid'])['key'];

        return to_route('jobs.editor', [$this->editor->begin($request, $key), 1]);
    }

    public function edit(Request $request, string $id, int $step): View|RedirectResponse
    {
        abort_unless(isset(RequestForms::STEPS[$step]), 404);
        $job = $this->editor->draft($request, $id);
        $data = RequestData::decode($job->draft_data);
        if ($step > 1 && ! isset($data['service_group'])) {
            return to_route('jobs.editor', [$id, 1]);
        }
        if ($step > 2 && ! isset($data['category_id'])) {
            return to_route('jobs.editor', [$id, 2]);
        }
        $groups = $this->forms->groups();
        $categories = $step === 2 ? $this->forms->categories()->only($this->tree->descendants('category', (int) $data['service_group'])) : collect();
        $guestPublication = $job->guest_owner_id !== null;
        if ($guestPublication && $step === 2 && ($allowed = GuestSettings::get()['categories']) !== []) {
            $categories = $categories->only($allowed);
        }
        $fields = $step === 3 ? $this->forms->definitions((int) $data['category_id']) : [];
        $places = $step === 6 ? $this->tree->places() : collect();
        $contact = in_array($step, [6, 9], true) ? RequestData::privateContact($job->id) : [];
        $photos = $step === 5 || $step === 10 ? DB::table('request_images')->where('request_id', $job->id)->whereNull('removed_at')->orderBy('position')->get() : collect();
        $snapshot = $step === 10 ? $this->workflow->snapshot($data) : [];
        $key = (string) Str::uuid();
        $canSubmit = $guestPublication ? $job->guest_verified_at !== null : ($request->user()?->hasVerifiedEmail() ?? false);
        if ($step === 10 && ! $canSubmit && ! $guestPublication) {
            $request->session()->put('url.intended', route('jobs.editor', [$id, 10]));
        }

        return view('jobs.editor', compact('step', 'job', 'data', 'groups', 'categories', 'fields', 'places', 'contact', 'photos', 'snapshot', 'key', 'canSubmit', 'guestPublication'));
    }

    public function save(Request $request, string $id, int $step): JsonResponse|RedirectResponse
    {
        abort_unless(in_array($step, [1, 2, 3, 4, 6, 7, 8, 9], true), 404);
        $result = $this->editor->save($request, $id, $step);
        if ($request->expectsJson()) {
            return response()->json($result);
        }

        return to_route('jobs.editor', [$id, $step + 1])->with('notice', 'Szkic zapisany.');
    }

    public function upload(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $this->images->store($request, $id);

        return $request->expectsJson() ? response()->json(['saved' => true]) : to_route('jobs.editor', [$id, 5])->with('notice', 'Zdjęcia zapisane.');
    }

    public function imageAction(Request $request, string $id, string $photo): RedirectResponse
    {
        $this->images->edit($request, $id, $photo);

        return to_route('jobs.editor', [$id, 5])->with('notice', 'Zdjęcie zaktualizowane.');
    }

    public function image(Request $request, string $id, string $photo, string $size): BinaryFileResponse
    {
        return RequestImages::response($this->editor->draft($request, $id), $photo, (int) $size, public: false);
    }

    public function submit(Request $request, string $id): RedirectResponse
    {
        $version = (int) $request->validate(['version' => 'required|integer|min:1'])['version'];
        $guest = $request->routeIs('guest.job.*');
        $actor = $guest ? GuestJobs::actor($request, RequestData::row($id)) : $request->user();
        DB::transaction(function () use ($request, $id, $actor, $version): void {
            if ($actor instanceof GuestOwner) {
                GuestOwner::lock($actor);
            }
            $this->workflow->submit($this->editor->draft($request, $id, lock: true), $actor, $version);
        }, 3);

        return to_route($guest ? 'guest.job.panel' : 'jobs.customer', $id)->with('notice', 'Zlecenie przekazano do moderacji.');
    }
}

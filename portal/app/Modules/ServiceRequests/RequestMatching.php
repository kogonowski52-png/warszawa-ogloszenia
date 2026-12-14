<?php

namespace App\Modules\ServiceRequests;

use App\Modules\Catalog\CatalogTree;
use App\Modules\Companies\CompanyData;
use App\Modules\GuestPublications\GuestOwner;
use App\Modules\Notifications\NotificationType;
use App\Modules\Notifications\Notify;
use App\Modules\Users\User;
use Illuminate\Support\Facades\DB;
use stdClass;

final class RequestMatching
{
    public function __construct(private CatalogTree $tree, private Notify $notify) {}

    public function tick(int $deadline): void
    {
        for ($round = 0; $round < 4 && hrtime(true) < $deadline; $round++) {
            $work = DB::table('request_match_work')->orderBy('queued_at')->orderBy('request_id')->first();
            if ($work === null) {
                return;
            }
            DB::transaction(fn () => $this->batch($work->request_id, $deadline), 3);
        }
    }

    private function batch(int $id, int $deadline): void
    {
        $job = DB::table('service_requests')->where('id', $id)->lockForUpdate()->first();
        $queue = DB::table('request_match_work')->where('request_id', $id);
        $work = (clone $queue)->lockForUpdate()->first();
        if ($work === null) {
            return;
        }
        if (! $job || ! RequestData::accepts($job) || $job->published_version !== $work->revision) {
            $queue->delete();

            return;
        }
        $categories = $this->tree->descendants('category', $job->category_id);
        $path = array_column($this->tree->path('category', $job->category_id), 'id');
        $related = array_values(array_unique([...$path, ...$categories]));
        $topics = DB::table('company_topics')->whereIn('category_id', $related)->where('company_id', '>', $work->cursor_company)
            ->select('company_id')->distinct();
        $customer = RequestData::customerUserId($job);
        $companies = CompanyData::publicQuery()->where('c.id', '>', $work->cursor_company)->when($customer !== null, static fn ($q) => $q->where('c.owner_id', '<>', $customer)
            ->whereNotExists(static fn ($q) => $q->from('company_members as m')->whereColumn('m.company_id', 'c.id')->where('m.user_id', $customer)))
            ->where(static fn ($q) => $q->whereIn('c.category_id', $related)->orWhereIn('c.id', $topics))
            ->leftJoin('request_company_preferences as p', static function ($join): void {
                $join->on('p.company_id', '=', 'c.id')->on('p.authority_id', '=', 'c.owner_id');
            })->orderBy('c.id')->limit(40)->select(['c.id', 'c.public_id', 'c.owner_id', 'c.category_id',
                'c.location_id', 'c.lat', 'c.lng', 'c.radius_km', 'c.rating_rank', 'c.rating_count', 'c.verified_until', 'p.enabled', 'p.options'])->get();
        $ids = $companies->pluck('id')->all();
        $specialties = DB::table('company_topics')->whereIn('company_id', $ids)->whereIn('category_id', $related)->get()->groupBy('company_id');
        $territory = DB::table('company_areas')->whereIn('company_id', $ids)->get()->groupBy('company_id');
        $services = DB::table('company_entries')->whereIn('company_id', $ids)->where('kind', 'service')->whereIn('category_id', $related)
            ->whereNotNull('public_data')->whereNull('removed_at')->distinct()->pluck('company_id')->flip();
        $place = $job->location_id ? array_column($this->tree->path('location', $job->location_id), 'id') : [];
        $public = RequestData::decode($job->public_data);
        $settings = RequestData::options();
        $notified = $work->notified;
        $cursor = $work->cursor_company;
        $known = DB::table('request_matches')->where('request_id', $job->id)->whereIn('company_id', $ids)->get()->keyBy('company_id');
        $updates = [];
        $done = true;
        foreach ($companies as $company) {
            if (hrtime(true) >= $deadline) {
                $done = false;
                break;
            }
            $cursor = $company->id;
            $preferences = RequestData::decode($company->options);
            if ($company->enabled === 0 || ! $this->preferences($job, $company, $preferences, $related, $place)) {
                continue;
            }
            $exact = $company->category_id === $job->category_id || $specialties->get($company->id, collect())->contains('category_id', $job->category_id);
            $area = array_intersect($place, $territory->get($company->id, collect())->pluck('location_id')->all());
            $same = $company->location_id !== null && in_array($company->location_id, $place, true);
            $distance = self::distance($job, $company);
            $near = $distance !== null && $distance <= (int) ($preferences['radius'] ?? $company->radius_km ?? 25);
            if ((! $job->remote_work && ! $same && $area === [] && ! $near) || (! empty($public['verified_only']) && $company->verified_until <= now()->toDateTimeString())) {
                continue;
            }
            $signals = [$exact ? 'Dokładna specjalizacja' : 'Powiązana kategoria' => $exact ? 47 : 27];
            if ($same || $area !== [] || $near || $job->remote_work) {
                $signals[$job->remote_work ? 'Zlecenie zdalne' : ($near ? 'W zasięgu dojazdu' : 'Obsługiwany obszar')] = 27;
            }
            if ($services->has($company->id)) {
                $signals['Opublikowana usługa z tej branży'] = 12;
            }
            if ($company->verified_until > now()->toDateTimeString()) {
                $signals['Zweryfikowana firma'] = 8;
            }
            if ($company->rating_count > 0) {
                $signals['Ocena z opinii'] = min(6, (int) round((float) $company->rating_rank));
            }
            $score = array_sum($signals);
            if ($score < (int) $settings['minimum_match']) {
                continue;
            }
            $scope = ['request_id' => $job->id, 'company_id' => $company->id];
            $previous = $known->get($company->id);
            $updates[] = $scope + ['authority_id' => $company->owner_id, 'revision' => $job->published_version,
                'score' => $score, 'reasons' => RequestData::json(array_keys($signals)), 'created_at' => now(),
                'ignored_at' => $previous?->authority_id === $company->owner_id ? $previous->ignored_at : null,
                'invited_at' => $previous?->authority_id === $company->owner_id ? $previous->invited_at : null];
            if ($job->public_listing && $notified < (int) $settings['max_alerts'] && ! $previous?->ignored_at
                && ($previous === null || $previous->revision !== $job->published_version)) {
                $this->notify->record($company->owner_id, NotificationType::RequestMatch, "match:{$job->id}:{$job->published_version}:{$company->id}",
                    $company->public_id, $job->title, frequency: $preferences['frequency'] ?? null, inApp: $preferences['in_app'] ?? true);
                $notified++;
            }
        }
        if ($updates !== []) {
            DB::table('request_matches')->upsert($updates, ['request_id', 'company_id'],
                ['authority_id', 'revision', 'score', 'reasons', 'created_at', 'ignored_at', 'invited_at']);
        }
        if ($done && $companies->count() < 40) {
            $queue->delete();
        } else {
            $queue->update(['cursor_company' => $cursor, 'notified' => $notified, 'queued_at' => now()]);
        }
    }

    private function preferences(stdClass $job, stdClass $company, array $options, array $categories, array $places): bool
    {
        return (empty($options['categories']) || array_intersect($options['categories'], $categories) !== [])
            && (empty($options['places']) || array_intersect($options['places'], $places) !== [] || (bool) $job->remote_work)
            && (empty($options['schedules']) || in_array($job->schedule, $options['schedules'], true))
            && (! isset($options['budget']) || $job->budget_public_high === null || $job->budget_public_high >= $options['budget'])
            && (! isset($options['radius']) || $job->remote_work || ($distance = self::distance($job, $company)) === null || $distance <= $options['radius']);
    }

    private static function distance(stdClass $job, stdClass $company): ?float
    {
        if (! isset($job->lat, $job->lng, $company->lat, $company->lng)) {
            return null;
        }
        $a = deg2rad((float) $job->lat);
        $b = deg2rad((float) $company->lat);
        $lng = deg2rad((float) $job->lng - (float) $company->lng);
        $half = sin(($a - $b) / 2) ** 2 + cos($a) * cos($b) * sin($lng / 2) ** 2;

        return 12742 * asin(min(1, sqrt(max(0, $half))));
    }

    public function invite(stdClass $job, User|GuestOwner $actor, string $company): void
    {
        abort_unless(RequestData::accepts($job), 409);
        $site = CompanyData::published($company);
        $base = DB::table('request_matches')->where('request_id', $job->id);
        $target = (clone $base)->where(['company_id' => $site->id, 'authority_id' => $site->owner_id, 'revision' => $job->published_version]);
        $match = (clone $target)->first();
        abort_unless($match !== null, 404);
        if ($match->invited_at !== null) {
            return;
        }
        abort_if((clone $base)->whereNotNull('invited_at')->count() >= (int) RequestData::options()['max_alerts'], 409, 'Osiągnięto limit zaproszeń.');
        $target->update(['invited_at' => now()]);
        $this->notify->record($site->owner_id, NotificationType::RequestMatch, "invite:{$job->id}:{$site->id}:{$site->owner_id}", $site->public_id,
            'Klient zaprosił Cię do złożenia oferty');
        RequestData::event($job, $actor, 'match.invited', details: ['company' => $site->public_id]);
    }
}

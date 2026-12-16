<?php

namespace App\Modules\Cms;

use App\Modules\Users\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use stdClass;

final class CmsIntegration
{
    public const SCOPES = ['draft.write', 'draft.read', 'draft.submit', 'topics.read'];

    private function token(Request $request, string $scope): stdClass
    {
        abort_if(empty(Cms::settings()['api']), 404);
        $raw = $request->bearerToken();
        abort_unless(is_string($raw) && preg_match('/\Acm15_[A-Za-z0-9]{64}\z/D', $raw), 401);
        $token = DB::table('cms_tokens')->where('digest', hash('sha256', $raw))->whereNull('revoked_at')->where('expires_at', '>', now())->first();
        abort_unless($token !== null, 401);
        abort_unless(in_array($scope, Cms::decode($token->scopes), true), 403);

        return $token;
    }

    private function actor(stdClass $token): User
    {
        $actor = User::query()->whereKey($token->owner_id)->first();
        abort_unless($actor && $actor->isAvailable() && $actor->hasVerifiedEmail() && $actor->can('cms.author'), 403);

        return $actor;
    }

    public function status(Request $request, string $entry): JsonResponse
    {
        $actor = $this->actor($this->token($request, 'draft.read'));
        $row = Cms::entry($entry);
        abort_unless((int) $row->owner_id === $actor->id, 404);

        return response()->json(self::statusData($row));
    }

    public function topics(Request $request): JsonResponse
    {
        $actor = $this->actor($this->token($request, 'topics.read'));
        $cursor = (int) ($request->validate(['before' => 'nullable|integer|min:1'])['before'] ?? PHP_INT_MAX);
        $rows = DB::table('cms_topics')->where('assigned_to', $actor->id)->whereNull('entry_id')->where('id', '<', $cursor)
            ->orderByDesc('id')->limit(30)->get(['id', 'title', 'source_url', 'source_date', 'created_at']);

        return response()->json(['topics' => $rows]);
    }

    public function create(Request $request, CmsWorkflow $workflow): JsonResponse
    {
        $type = $request->validate(['type' => 'required|in:news,article,guide,event,interview,ranking,roundup,announcement,page,help'])['type'];
        $provenance = $request->validate(['reference' => 'nullable|string|max:120', 'draft_origin' => 'nullable|in:manual,assisted,source']);
        $metadata = ['origin' => 'integration', 'reference' => $provenance['reference'] ?? null, 'draft_origin' => $provenance['draft_origin'] ?? 'manual'];
        $data = $this->payload($request);

        return $this->write($request, 'draft.write', fn (User $actor): array => self::statusData($workflow->create($actor, $type, $data, $metadata)), 201);
    }

    public function update(Request $request, string $entry, CmsWorkflow $workflow): JsonResponse
    {
        $version = (int) $request->validate(['version' => 'required|integer|min:1'])['version'];
        $data = $this->payload($request);

        return $this->write($request, 'draft.write', function (User $actor) use ($workflow, $entry, $version, $data): array {
            $current = Cms::entry($entry, true);
            abort_unless((int) $current->owner_id === $actor->id && in_array($current->state, ['draft', 'changes'], true), 404);

            return self::statusData($workflow->save($actor, $entry, $version, $data, 'Aktualizacja z integracji'));
        });
    }

    public function submit(Request $request, string $entry, CmsWorkflow $workflow): JsonResponse
    {
        $version = (int) $request->validate(['version' => 'required|integer|min:1'])['version'];

        return $this->write($request, 'draft.submit', function (User $actor) use ($workflow, $entry, $version): array {
            $current = Cms::entry($entry, true);
            abort_unless((int) $current->owner_id === $actor->id, 404);
            $workflow->change($actor, $entry, $version, 'submit', 'Przekazano przez integrację');

            return self::statusData(Cms::entry($entry));
        });
    }

    private function payload(Request $request): array
    {
        abort_unless($request->isJson() && strlen($request->getContent()) <= 131072, 415);

        return $request->only(['title', 'subtitle', 'lead', 'category_id', 'location_id', 'tags', 'blocks', 'sources', 'event']);
    }

    private function write(Request $request, string $scope, callable $action, int $status = 200): JsonResponse
    {
        $candidate = $this->token($request, $scope);
        $key = $request->header('Idempotency-Key');
        if (! is_string($key) || ! Str::isUuid($key)) {
            throw ValidationException::withMessages(['idempotency_key' => 'Przekaż UUID w nagłówku Idempotency-Key.']);
        }
        $fingerprint = hash('sha256', $request->method().':'.$request->path().':'.$request->getContent());
        $receipt = DB::transaction(function () use ($candidate, $key, $fingerprint, $action, $status): array {
            $token = DB::table('cms_tokens')->where('id', $candidate->id)->whereNull('revoked_at')->where('expires_at', '>', now())->lockForUpdate()->first();
            abort_unless($token !== null, 401);
            $actor = $this->actor($token);
            $indices = ['token_id' => $token->id, 'request_key' => $key];
            $previous = DB::table('cms_api_actions')->where($indices)->first();
            if ($previous) {
                abort_unless(hash_equals($previous->fingerprint, $fingerprint), 409);

                return Cms::decode($previous->response);
            }
            $result = ['body' => $action($actor), 'status' => $status];
            DB::table('cms_api_actions')->insert($indices + ['fingerprint' => $fingerprint, 'response' => Cms::json($result), 'created_at' => now()]);
            DB::table('cms_tokens')->where('id', $token->id)->update(['used_at' => now()]);
            Cms::audit('api.write', actor: $actor, detail: $token->public_id);

            return $result;
        }, 3);

        return response()->json($receipt['body'], $receipt['status']);
    }

    private static function statusData(stdClass $row): array
    {
        return ['id' => $row->public_id, 'type' => $row->type, 'state' => $row->state, 'version' => (int) $row->version];
    }
}

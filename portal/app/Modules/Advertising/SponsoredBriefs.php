<?php

namespace App\Modules\Advertising;

use App\Modules\Users\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class SponsoredBriefs
{
    public const STATES = ['draft' => 'Szkic', 'commissioned' => 'Zlecono redakcji', 'review' => 'Do moderacji',
        'approved' => 'Zaakceptowano brief', 'rejected' => 'Odrzucono'];

    public static function change(Request $request, User $actor, string $reason): void
    {
        $data = $request->validate(['id' => 'nullable|ulid', 'advertiser' => 'required_without:id|integer|exists:ad_advertisers,id',
            'subject' => 'required_without:id|string|max:140', 'instructions' => 'required_without:id|string|max:1800',
            'creative' => 'nullable|ulid', 'editor' => 'nullable|ulid', 'planned_at' => 'nullable|date_format:Y-m-d\TH:i',
            'state' => 'required_with:id|in:commissioned,review,approved,rejected']);
        $id = $data['id'] ?? null;
        $query = DB::table('ad_sponsored_briefs')->where('public_id', $id)->whereNull('created_by');
        $current = $id ? (clone $query)->lockForUpdate()->firstOrFail() : null;
        $advertiser = $current->advertiser_id ?? (int) $data['advertiser'];
        $material = isset($data['creative']) ? DB::table('ad_creatives')->where('public_id', $data['creative'])
            ->where('advertiser_id', $advertiser)->where('state', 'approved')->firstOrFail() : null;
        $editor = isset($data['editor']) ? User::query()->where('public_id', $data['editor'])->where('status', 'active')->firstOrFail() : null;
        if ($editor !== null && ! $editor->hasPermission('advertising.moderate')) {
            Ads::fail('Wybierz aktywnego redaktora z uprawnieniem moderacji reklam.');
        }
        $plan = isset($data['planned_at']) ? Ads::date($data['planned_at'])->toDateTimeString() : ($current->planned_at ?? null);
        $properties = ['creative_id' => $material->id ?? $current->creative_id ?? null,
            'editor_id' => $editor->id ?? $current->editor_id ?? null, 'planned_at' => $plan, 'updated_at' => now()];
        $state = $current ? $data['state'] : 'draft';
        if ($current) {
            $allowed = match ($current->state) {
                'draft', 'rejected' => ['commissioned'],
                'commissioned' => ['review', 'rejected'],
                'review' => ['approved', 'rejected'],
                'approved' => ['review', 'rejected'],
                default => [],
            };
            if (! in_array($state, $allowed, true) || ($state === 'commissioned' && ! $properties['editor_id'])
                || ($state === 'approved' && (! $plan || $plan < now()->toDateTimeString()))) {
                Ads::fail('Przejście wymaga wcześniejszego etapu, redaktora lub przyszłego terminu zgodnego z decyzją.');
            }
            $query->update($properties + ['state' => $state, 'decided_at' => in_array($state, ['approved', 'rejected'], true) ? now() : null]);
        } else {
            $id = (string) Str::ulid();
            $product = DB::table('finance_products')->where(['sku' => 'ad-sponsored-article', 'state' => 'draft'])->firstOrFail();
            DB::table('ad_sponsored_briefs')->insert($properties + ['public_id' => $id, 'advertiser_id' => $advertiser, 'product_id' => $product->id,
                'subject' => $data['subject'], 'instructions' => $data['instructions'], 'state' => $state, 'created_at' => now()]);
        }
        Ads::audit('sponsored.'.$state, null, $actor->id, ['brief' => $id, 'reason' => $reason]);
    }
}

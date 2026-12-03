<?php

namespace App\Modules\Companies;

use App\Modules\Identity\AccountAudit;
use App\Modules\Users\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use stdClass;

final class CompanyData
{
    /** @return array<string,mixed> */
    public static function decode(?string $value): array
    {
        return $value === null ? [] : json_decode($value, true, flags: JSON_THROW_ON_ERROR);
    }

    /** @param array<mixed> $value */
    public static function json(array $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    public static function publicQuery(): Builder
    {
        return DB::table('company_sites as c')->join('users as owner', 'owner.id', '=', 'c.owner_id')
            ->where('c.state', 'published')->where('owner.status', 'active')->whereNotNull('owner.email_verified_at')
            ->select('c.*');
    }

    public static function published(string $publicId): stdClass
    {
        $site = self::publicQuery()->where('c.public_id', $publicId)->first();
        abort_unless($site !== null, 404);

        return $site;
    }

    public static function slug(stdClass $site): string
    {
        return $site->slug.'-'.$site->public_id;
    }

    public static function url(stdClass $site): string
    {
        return route('companies.show', self::slug($site));
    }

    /** @param array<string,mixed> $detail */
    public static function audit(int $company, User $actor, string $action, array $detail = []): void
    {
        DB::table('company_changes')->insert(['company_id' => $company, 'actor_id' => $actor->id, 'action' => $action,
            'detail' => self::json($detail), 'created_at' => now()]);
        AccountAudit::record('company.'.$action, null, $actor, ['company' => $company, ...$detail]);
    }

    /** @return array<int,string> */
    public static function categories(): array
    {
        return Cache::remember('companies.allowed_categories', 120, static fn (): array => DB::table('categories as c')
            ->leftJoin('company_categories as a', 'a.category_id', '=', 'c.id')->where('c.is_active', true)
            ->where(static fn ($q) => $q->whereNull('a.allowed')->orWhere('a.allowed', true))
            ->orderBy('c.name')->pluck('c.name', 'c.id')->all());
    }

    /** @return array<int,string> */
    public static function locations(): array
    {
        return Cache::remember('companies.locations', 120, static fn (): array => DB::table('locations')
            ->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all());
    }

    /** @return array{image_kib:int,quota_mb:int,case_days:int,invite_per_day:int} */
    public static function options(): array
    {
        return Cache::remember('companies.options', 60, static fn (): array => self::decode(DB::table('company_settings')->where('id', 1)->value('options')));
    }
}

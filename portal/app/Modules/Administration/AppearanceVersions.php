<?php

namespace App\Modules\Administration;

use App\Modules\Core\Appearance;
use App\Modules\Core\PortalInstallation;
use App\Modules\Users\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

final class AppearanceVersions
{
    /** @return array<string,mixed>|null */
    public static function current(): ?array
    {
        $id = PortalInstallation::state()->appearance_version;

        return $id === null ? null : self::decode(self::find((int) $id));
    }

    /** @return array<string,mixed> */
    public static function working(): array
    {
        $draft = PortalInstallation::state()->appearance_draft;

        return $draft === null ? Appearance::get()
            : array_replace(Appearance::defaults(), self::decode(self::find((int) $draft)));
    }

    public static function find(int $id): stdClass
    {
        $row = DB::table('portal_appearance_versions')->where('id', $id)->first();
        abort_if($row === null, 404);

        return $row;
    }

    /** @return array<string,mixed> */
    public static function decode(stdClass $row): array
    {
        return json_decode($row->settings, true, flags: JSON_THROW_ON_ERROR);
    }

    /** @param array<string,mixed> $settings */
    public function write(User $actor, array $settings, string $operation, ?int $expected, ?int $source = null): int
    {
        $id = DB::transaction(function () use ($actor, $settings, $operation, $expected, $source): int {
            $state = PortalInstallation::lock();
            $base = $state->appearance_draft ?? $state->appearance_version;
            if ($expected !== null && $expected !== (int) $base) {
                throw ValidationException::withMessages(['version' => 'Wygląd został zmieniony. Otwórz bieżącą wersję i ponów zapis.']);
            }
            $refs = self::mediaReferences($settings);
            if ($refs !== [] && DB::table('portal_media')->whereIn('public_id', $refs)->whereNull('removed_at')->count() !== count($refs)) {
                throw ValidationException::withMessages(['media' => 'Wybierz grafiki dostępne w bibliotece portalu.']);
            }
            $id = DB::table('portal_appearance_versions')->insertGetId([
                'actor_id' => $actor->id, 'based_on' => $source ?? $base, 'operation' => $operation,
                'settings' => json_encode($settings, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'media_refs' => json_encode($refs, JSON_THROW_ON_ERROR), 'created_at' => now(),
            ]);
            DB::table('portal_installation')->where('id', 1)->update($operation === 'draft'
                ? ['appearance_draft' => $id]
                : ['appearance_version' => $id, 'appearance_draft' => null]);
            AdminAudit::record($actor, 'appearance.'.$operation, 'appearance', (string) $id, [
                'previous_version' => $state->appearance_version, 'source_version' => $source ?? $base,
            ]);

            return $id;
        }, 3);
        PortalInstallation::forget();

        return $id;
    }

    /**
     * @param  array<string,mixed>  $settings
     * @return list<string>
     */
    public static function mediaReferences(array $settings): array
    {
        return array_values(array_unique(array_filter([
            $settings['logo_media'] ?? null, $settings['hero_media'] ?? null, $settings['favicon_media'] ?? null,
            $settings['banner_media'] ?? null, ...array_values($settings['category_media'] ?? []),
            ...array_values($settings['location_media'] ?? []),
        ], 'is_string')));
    }
}

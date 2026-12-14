<?php

namespace App\Modules\Administration;

use App\Modules\Cms\Cms;
use App\Modules\Core\Appearance;
use App\Modules\Core\PortalInstallation;
use App\Modules\Security\SafeImageEncoder;
use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use stdClass;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

final class PortalMediaController
{
    public const KINDS = ['logo' => 'Logo', 'favicon' => 'Favicon', 'hero' => 'Zdjęcie główne',
        'category' => 'Kategoria', 'location' => 'Lokalizacja', 'banner' => 'Baner', 'image' => 'Grafika'];

    private const SIZES = [320, 760, 1600];

    public function index(Request $request): View
    {
        $filters = $request->validate(['kind' => ['nullable', Rule::in(array_keys(self::KINDS))], 'q' => 'nullable|string|max:80']);
        $rows = DB::table('portal_media')->whereNull('removed_at')
            ->when($filters['kind'] ?? null, fn ($query, $kind) => $query->where('kind', $kind))
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->where('label', 'like', addcslashes($term, '\\%_').'%'))
            ->latest('id')->simplePaginate(24)->withQueryString();
        $selected = AppearanceVersions::mediaReferences(Appearance::get());

        return view('admin.media', compact('rows', 'filters', 'selected'));
    }

    public function upload(Request $request, SafeImageEncoder $encoder): RedirectResponse
    {
        $payload = $request->validate([
            'image' => 'required|file|max:6144', 'kind' => ['required', Rule::in(array_keys(self::KINDS))],
            'label' => 'required|string|max:120', 'alt_text' => 'nullable|string|max:160',
            'licence' => 'required|string|max:250', 'previous' => 'nullable|ulid',
            'caption' => 'nullable|string|max:240', 'credit' => 'nullable|string|max:150',
            'source_url' => 'nullable|string|max:500', 'acquired_on' => 'nullable|date_format:Y-m-d',
        ]);
        /** @var UploadedFile $file */
        $file = $payload['image'];
        /** @var User $actor */
        $actor = $request->user();
        $this->storeImage($actor, $file, $payload, $encoder);

        return to_route('admin.media.index')->with('notice', 'Zapisano warianty WebP.');
    }

    public function storeImage(User $actor, UploadedFile $file, array $payload, SafeImageEncoder $encoder, ?callable $attach = null): void
    {
        if (isset($payload['source_url']) && Cms::url($payload['source_url']) === null) {
            throw ValidationException::withMessages(['source_url' => 'Podaj adres źródła HTTPS.']);
        }
        $path = $file->getRealPath();
        abort_unless($file->isValid() && is_string($path), 422);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        $asset = $encoder->encode($path, $mime ?: null, self::directory(), self::SIZES, 4600, 8_000_000, 82);

        try {
            DB::transaction(function () use ($actor, $payload, $asset, $attach): void {
                PortalInstallation::lock();
                $previous = isset($payload['previous']) ? $this->asset($payload['previous']) : null;
                if ($previous && $previous->kind !== $payload['kind']) {
                    throw ValidationException::withMessages(['previous' => 'Nowy plik musi mieć ten sam typ co poprzednia wersja.']);
                }
                $digest = hash_file('sha256', self::path($asset['file_key'], max(self::SIZES)));
                throw_if($digest === false, \RuntimeException::class, 'Nie można odczytać zapisanego obrazu.');
                $id = (string) Str::ulid();
                $rowId = DB::table('portal_media')->insertGetId($asset + [
                    'public_id' => $id, 'previous_id' => $previous?->id, 'uploaded_by' => $actor->id,
                    'kind' => $payload['kind'], 'label' => $payload['label'], 'alt_text' => $payload['alt_text'] ?? '',
                    'caption' => $payload['caption'] ?? '', 'credit' => $payload['credit'] ?? '',
                    'source_url' => $payload['source_url'] ?? null, 'acquired_on' => $payload['acquired_on'] ?? null,
                    'licence' => $payload['licence'], 'digest' => $digest, 'created_at' => now(),
                ]);
                if ($attach !== null) {
                    $attach((int) $rowId);
                }
                AdminAudit::record($actor, 'media.upload', 'portal_media', $id, ['kind' => $payload['kind'], 'previous' => $previous?->public_id]);
            }, 3);
        } catch (Throwable $error) {
            $this->removeFiles($asset['file_key']);
            throw $error;
        }

    }

    public function remove(Request $request, string $asset): RedirectResponse
    {
        $key = DB::transaction(function () use ($request, $asset): string {
            PortalInstallation::lock();
            $row = $this->asset($asset, lock: true);
            if (DB::table('portal_appearance_versions')->whereJsonContains('media_refs', $asset)->exists()) {
                throw ValidationException::withMessages(['image' => 'Grafika jest używana w konfiguracji lub jej historii.']);
            }
            if (DB::table('cms_version_media')->where('media_id', $row->id)->exists()
                || DB::table('cms_sponsor_media')->where('media_id', $row->id)->exists()
                || DB::table('cms_categories')->where('media_id', $row->id)->exists()
                || DB::table('cms_authors')->where('avatar_id', $row->id)->exists()) {
                throw ValidationException::withMessages(['image' => 'Grafika jest przypisana do treści, kategorii lub profilu autora.']);
            }
            DB::table('portal_media')->where('id', $row->id)->update(['removed_at' => now()]);
            /** @var User $actor */
            $actor = $request->user();
            AdminAudit::record($actor, 'media.remove', 'portal_media', $asset, ['kind' => $row->kind]);

            return $row->file_key;
        }, 3);
        $this->removeFiles($key);

        return to_route('admin.media.index')->with('notice', 'Wycofano grafikę.');
    }

    public function publicFile(string $asset, int $size): BinaryFileResponse
    {
        abort_unless(in_array($asset, AppearanceVersions::mediaReferences(Appearance::get()), true), 404);

        return $this->file($asset, $size, public: true);
    }

    public function privateFile(string $asset, int $size): BinaryFileResponse
    {
        return $this->file($asset, $size, public: false);
    }

    public function editorialFile(string $asset, int $size): BinaryFileResponse
    {
        return $this->file($asset, $size, public: true);
    }

    public function previewFile(int $version, string $asset, int $size): BinaryFileResponse
    {
        abort_unless(in_array($asset, AppearanceVersions::mediaReferences(AppearanceVersions::decode(AppearanceVersions::find($version))), true), 404);

        return $this->privateFile($asset, $size);
    }

    private function asset(string $id, bool $lock = false): stdClass
    {
        $row = DB::table('portal_media')->where('public_id', $id)->whereNull('removed_at')
            ->when($lock, fn ($query) => $query->lockForUpdate())->first();
        abort_if($row === null, 404);

        return $row;
    }

    private function file(string $asset, int $size, bool $public): BinaryFileResponse
    {
        abort_unless(in_array($size, self::SIZES, true), 404);
        $path = self::path($this->asset($asset)->file_key, $size);
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => 'image/webp', 'Cache-Control' => $public ? 'public, max-age=300' : 'private, no-store',
        ]);
    }

    private static function directory(): string
    {
        return storage_path('app/private/portal-media');
    }

    private static function path(string $key, int $size): string
    {
        return self::directory().'/'.substr($key, 0, 2).'/'.$key.'-'.$size.'.webp';
    }

    private function removeFiles(string $key): void
    {
        File::delete(array_map(static fn (int $size): string => self::path($key, $size), self::SIZES));
    }
}

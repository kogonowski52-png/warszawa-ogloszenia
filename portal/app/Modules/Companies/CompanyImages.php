<?php

namespace App\Modules\Companies;

use App\Modules\Security\SafeImageEncoder;
use App\Modules\Users\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use stdClass;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class CompanyImages
{
    private const SIZES = [240, 1280];

    public function __construct(private SafeImageEncoder $encoder) {}

    public function store(stdClass $site, User $actor, UploadedFile $file, string $kind, ?string $target, string $label): void
    {
        $path = $file->getRealPath();
        $name = $file->getClientOriginalName();
        if (! is_string($path) || ! in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true)
            || preg_match('/\.(?:php[0-9]*|phtml|html?|svg|phar)(?:\.|$)/i', $name)) {
            throw ValidationException::withMessages(['image' => 'Wybierz zdjęcie JPEG, PNG lub WebP.']);
        }
        $asset = $this->encoder->encode($path, $file->getMimeType(), self::directory(), self::SIZES, 5000, 10_000_000, 82);
        try {
            DB::transaction(function () use ($site, $actor, $asset, $kind, $target, $label): void {
                $site = $kind === 'review'
                    ? DB::table('company_sites')->where('id', $site->id)->lockForUpdate()->first()
                    : CompanyAccess::site($site->public_id, $actor, $kind === 'logo' || $kind === 'cover' ? 'profile' : 'portfolio', lock: true);
                abort_unless($site !== null, 404);
                $entry = null;
                $review = null;
                if ($kind === 'entry') {
                    $entry = DB::table('company_entries')->where(['company_id' => $site->id, 'public_id' => $target])
                        ->whereNull('removed_at')->whereIn('kind', ['project', 'service'])->first(['id', 'kind']);
                    abort_unless($entry !== null, 404);
                } elseif ($kind === 'review') {
                    $review = DB::table('company_reviews')->where(['company_id' => $site->id, 'public_id' => $target, 'user_id' => $actor->id, 'state' => 'pending'])
                        ->first(['id']);
                    abort_unless($review !== null, 404);
                }
                $assets = DB::table('company_assets')->where('company_id', $site->id);
                $active = (clone $assets)->whereNull('removed_at');
                $context = (clone $active)->where(['kind' => $kind, 'entry_id' => $entry?->id, 'review_id' => $review?->id]);
                if ($kind === 'logo' || $kind === 'cover') {
                    (clone $context)->update(['removed_at' => now()]);
                } else {
                    $limit = match ($kind) {
                        'review' => 3, 'gallery' => CompanyPlans::limit($site->id, 'gallery'),
                        'entry' => $entry?->kind === 'service' ? 1 : CompanyPlans::limit($site->id, 'portfolio'),
                        default => throw new \InvalidArgumentException('Unsupported company image'),
                    };
                    $quantity = $kind === 'entry' && $entry?->kind === 'project'
                        ? (clone $active)->whereIn('entry_id', DB::table('company_entries')->select('id')->where('company_id', $site->id)->where('kind', 'project'))->count()
                        : (clone $context)->count();
                    abort_if($quantity >= $limit, 422, 'Osiągnięto limit zdjęć w pakiecie lub sekcji.');
                }
                abort_if((clone $assets)->sum('bytes') + $asset['bytes'] > CompanyData::options()['quota_mb'] * 1048576, 422, 'Osiągnięto limit miejsca na zdjęcia.');
                if ($label === 'main') {
                    (clone $context)->where('label', 'main')->update(['label' => 'other']);
                }
                DB::table('company_assets')->insert(['public_id' => (string) Str::ulid(), 'company_id' => $site->id, 'kind' => $kind, 'entry_id' => $entry?->id,
                    'review_id' => $review?->id, 'label' => $label, 'position' => (clone $context)->count(), 'uploader_id' => $actor->id, 'created_at' => now()] + $asset);
                if ($kind !== 'review') {
                    CompanyProfiles::touch($site->id);
                }
                CompanyData::audit($site->id, $actor, 'image_added', ['kind' => $kind]);
            }, 3);
        } catch (\Throwable $error) {
            $this->removeFile($asset['file_key']);
            throw $error;
        }
    }

    public function change(stdClass $site, User $actor, string $publicId, string $action, int $position = 0, string $label = 'other'): void
    {
        $file = DB::table('company_assets')->where(['company_id' => $site->id, 'public_id' => $publicId])->whereNull('removed_at')->first();
        abort_unless($file !== null, 404);
        if ($file->kind === 'review') {
            abort_unless($file->uploader_id === $actor->id && DB::table('company_reviews')->where(['id' => $file->review_id, 'state' => 'pending'])->exists(), 404);
        } else {
            abort_unless(CompanyAccess::permitted($site, $actor, in_array($file->kind, ['logo', 'cover'], true) ? 'profile' : 'portfolio'), 404);
        }
        if ($action === 'remove') {
            $patch = ['removed_at' => now()];
        } else {
            if ($label === 'main') {
                DB::table('company_assets')->where(['company_id' => $site->id, 'kind' => $file->kind, 'entry_id' => $file->entry_id, 'review_id' => $file->review_id])
                    ->where('label', 'main')->update(['label' => 'other']);
            }
            $patch = ['label' => $label, 'position' => $position];
        }
        DB::table('company_assets')->where('id', $file->id)->update($patch);
        if ($file->kind !== 'review') {
            CompanyProfiles::touch($site->id);
        }
        CompanyData::audit($site->id, $actor, 'image_'.$action, ['asset' => $publicId]);
    }

    public function deliver(stdClass $site, string $publicId, string $size, bool $public): BinaryFileResponse
    {
        $query = DB::table('company_assets as a')->where(['a.company_id' => $site->id, 'a.public_id' => $publicId]);
        if ($public) {
            $query->whereNotNull('a.published_at')->where(static fn ($q) => $q->whereNull('a.review_id')
                ->orWhereExists(static fn ($review) => $review->from('company_reviews as r')->selectRaw('1')
                    ->whereColumn('r.id', 'a.review_id')->where('r.state', 'published')))
                ->where(static fn ($q) => $q->whereNull('a.entry_id')->orWhereExists(static fn ($item) => $item->from('company_entries as e')
                    ->selectRaw('1')->whereColumn('e.id', 'a.entry_id')->whereNotNull('e.public_data')));
        }
        $key = $query->value('a.file_key');
        abort_unless(is_string($key), 404);
        $path = self::path($key, $size === 'miniatura' ? 240 : 1280);
        abort_unless(is_file($path), 404);

        return response()->file($path, ['Content-Type' => 'image/webp', 'Cache-Control' => $public ? 'public,max-age=60' : 'private,no-store']);
    }

    public function removeFile(string $key): void
    {
        foreach (self::SIZES as $size) {
            File::delete(self::path($key, $size));
        }
    }

    private static function path(string $key, int $size): string
    {
        abort_unless(preg_match('/\A[0-9a-f]{32}\z/', $key) === 1, 404);

        return self::directory().'/'.substr($key, 0, 2)."/$key-$size.webp";
    }

    public static function directory(): string
    {
        return storage_path('app/private/company-images');
    }
}

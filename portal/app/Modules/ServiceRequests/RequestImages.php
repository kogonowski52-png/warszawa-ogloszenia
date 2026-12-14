<?php

namespace App\Modules\ServiceRequests;

use App\Modules\GuestPublications\GuestSettings;
use App\Modules\Security\SafeImageEncoder;
use FilesystemIterator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use stdClass;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class RequestImages
{
    private const SIZES = [240, 1280];

    public function __construct(private SafeImageEncoder $encoder, private RequestEditor $editor) {}

    public function store(Request $request, string $id): void
    {
        $limit = (int) RequestData::options()['image_kib'];
        $input = $request->validate(['images' => 'required|array|max:8', 'images.*' => "required|file|max:$limit",
            'upload_key' => 'required|uuid', 'rights' => 'accepted', 'private' => 'required|boolean']);
        $paths = [];
        try {
            DB::transaction(function () use ($request, $id, $input, &$paths): void {
                $job = $this->editor->draft($request, $id, lock: true);
                $images = DB::table('request_images')->where('request_id', $job->id);
                $used = (clone $images)->whereNull('removed_at')->count();
                $maxImages = (int) RequestData::options()['max_images'];
                if ($job->guest_owner_id !== null) {
                    $maxImages = min($maxImages, (int) GuestSettings::get()['images']);
                }
                $position = (int) $images->max('position');
                foreach ($input['images'] as $index => $file) {
                    $digest = hash('sha256', $input['upload_key'].':'.$index);
                    $key = substr($digest, 0, 36);
                    if ((clone $images)->where('upload_key', $key)->exists()) {
                        continue;
                    }
                    abort_if(++$used > $maxImages, 422, 'Limit zdjęć został osiągnięty.');
                    $name = $file->getClientOriginalName();
                    if (! in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true)
                        || preg_match('/\.(?:php[0-9]*|phtml|html?|svg|phar)(?:\.|$)/i', $name)) {
                        throw ValidationException::withMessages(['images' => 'Wybierz zdjęcia JPG, PNG lub WebP.']);
                    }
                    $encoded = $this->encoder->encode((string) $file->getRealPath(), $file->getMimeType(), self::directory(), self::SIZES, 5000, 10000000, 82);
                    $paths[] = $encoded['file_key'];
                    $images->insert($encoded + ['public_id' => (string) Str::ulid(), 'request_id' => $job->id, 'upload_key' => $key,
                        'position' => ++$position, 'private' => (bool) $input['private'], 'created_at' => now()]);
                }
                if ($paths !== []) {
                    $this->editor->touch($job);
                }
            });
        } catch (\Throwable $error) {
            foreach ($paths as $key) {
                self::removeFiles($key);
            }
            throw $error;
        }
    }

    public function edit(Request $request, string $id, string $photo): void
    {
        $input = $request->validate(['action' => 'required|in:remove,public,private,cover,up,down']);
        DB::transaction(function () use ($request, $id, $photo, $input): void {
            $job = $this->editor->draft($request, $id, lock: true);
            $query = DB::table('request_images')->where('request_id', $job->id)->whereNull('removed_at');
            $item = (clone $query)->where('public_id', $photo)->first();
            abort_unless($item !== null, 404);
            $action = $input['action'];
            $changes = match ($action) {
                'remove' => ['removed_at' => now(), 'public_position' => null],
                'private' => ['private' => true, 'public_position' => null, 'cover' => false],
                'public' => ['private' => false],
                'cover' => ['cover' => true],
                default => [],
            };
            if ($action === 'cover') {
                abort_if($item->private, 409);
                (clone $query)->update(['cover' => false]);
            }
            if ($action === 'up' || $action === 'down') {
                $direction = $action === 'up' ? '<' : '>';
                $other = (clone $query)->where('position', $direction, $item->position)
                    ->orderBy('position', $action === 'up' ? 'desc' : 'asc')->first();
                if ($other === null) {
                    return;
                }
                $changes['position'] = $other->position;
                (clone $query)->where('id', $other->id)->update(['position' => $item->position]);
            }
            (clone $query)->where('id', $item->id)->update($changes);
            $this->editor->touch($job, $job->public_cover === $item->public_id && array_key_exists('public_position', $changes)
                ? ['public_cover' => (clone $query)->whereNotNull('public_position')->orderBy('public_position')->value('public_id')]
                : []);
        }, 3);
    }

    public static function response(stdClass $job, string $photo, int $size, bool $public): BinaryFileResponse
    {
        abort_unless(in_array($size, self::SIZES, true), 404);
        $query = DB::table('request_images')->where(['request_id' => $job->id, 'public_id' => $photo])->whereNull('removed_at');
        $item = ($public ? $query->whereNotNull('public_position') : $query)->first();
        abort_unless($item !== null, 404);
        $file = self::path($item->file_key, $size);
        abort_unless(is_file($file), 404);

        return response()->file($file, ['Content-Type' => 'image/webp', 'Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex']);
    }

    private static function directory(): string
    {
        return storage_path('app/private/request-images');
    }

    private static function path(string $key, int $size): string
    {
        return self::directory().'/'.substr($key, 0, 2)."/$key-$size.webp";
    }

    public static function cleanOrphans(int $deadline): void
    {
        $state = Cache::get('jobs.image-scan', ['bucket' => 0, 'offset' => 0]);
        $folder = self::directory().'/'.sprintf('%02x', $state['bucket']);
        if (! is_dir($folder)) {
            Cache::put('jobs.image-scan', ['bucket' => ($state['bucket'] + 1) % 256, 'offset' => 0], 604800);

            return;
        }
        $keys = [];
        $index = 0;
        $complete = true;
        foreach (new FilesystemIterator($folder) as $file) {
            if (hrtime(true) >= $deadline || $index >= $state['offset'] + 160) {
                $complete = false;
                break;
            }
            if ($index++ < $state['offset'] || ! $file->isFile() || $file->getMTime() > now()->subDay()->timestamp) {
                continue;
            }
            if (preg_match('/\A([0-9a-f]{32})-(240|1280)\.webp\z/D', $file->getFilename(), $match)) {
                $keys[$match[1]] = true;
            }
        }
        if ($keys !== []) {
            $found = DB::table('request_images')->whereIn('file_key', array_keys($keys))->pluck('file_key')->all();
            foreach (array_diff(array_keys($keys), $found) as $key) {
                self::removeFiles($key);
            }
        }
        Cache::put('jobs.image-scan', $complete ? ['bucket' => ($state['bucket'] + 1) % 256, 'offset' => 0]
            : ['bucket' => $state['bucket'], 'offset' => $index], 604800);
    }

    public static function removeFiles(string $key): void
    {
        foreach (self::SIZES as $size) {
            File::delete(self::path($key, $size));
        }
    }
}

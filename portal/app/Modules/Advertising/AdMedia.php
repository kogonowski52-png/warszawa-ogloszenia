<?php

namespace App\Modules\Advertising;

use App\Modules\Users\User;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

final class AdMedia
{
    /** @param array<string,mixed> $input */
    public static function upload(stdClass $campaign, User $actor, array $input, ?UploadedFile $file, ?UploadedFile $logo = null): string
    {
        $format = DB::table('ad_formats')->where(['code' => $input['format'], 'enabled' => true])->first();
        if (! $format) {
            Ads::fail('Wybierz dostępny format.', 'format');
        }
        $previous = isset($input['previous']) ? self::owned($actor, $input['previous'], 'ads_manage') : null;
        abort_if($previous && (int) $previous->advertiser_id !== (int) $campaign->advertiser_id, 404);
        if (! self::safeUrl($input['destination'])) {
            Ads::fail('Podaj pełny adres HTTPS publicznej witryny.', 'destination');
        }
        if ($logo !== null && $format->code !== 'native') {
            Ads::fail('Osobne logo jest dostępne w reklamie natywnej.', 'logo');
        }
        if ($file === null && $format->code !== 'native') {
            Ads::fail('Dodaj statyczny plik JPG, PNG lub WebP.', 'image');
        }
        abort_if(in_array($campaign->state, ['ended', 'blocked'], true), 409);
        $storage = [];
        $publicId = (string) Str::ulid();
        try {
            $storage = $file ? self::render($file, $format) : [];
            if ($logo !== null) {
                $icon = self::render($logo, (object) ['code' => 'native', 'width' => 160, 'height' => 160, 'max_bytes' => 36000]);
                $storage += ['logo_key' => $icon['storage_key'], 'logo_sha256' => $icon['sha256']];
            }
            DB::transaction(function () use ($campaign, $actor, $input, $format, $previous, $publicId, $storage): void {
                $current = DB::table('ad_campaigns')->where('id', $campaign->id)->lockForUpdate()->firstOrFail();
                abort_if(in_array($current->state, ['ended', 'blocked'], true), 409);
                if (DB::table('ad_campaign_creatives')->where('campaign_id', $campaign->id)->count() >= 36) {
                    Ads::fail('Kampania może zawierać do 36 materiałów i ich wersji.', 'image');
                }
                $id = DB::table('ad_creatives')->insertGetId(['public_id' => $publicId, 'advertiser_id' => $campaign->advertiser_id,
                    'previous_id' => $previous?->id, 'format' => $format->code, 'device' => $input['device'], 'destination' => $input['destination'],
                    'title' => $input['title'], 'description' => $input['description'] ?? null, 'cta' => $input['cta'],
                    'alt' => $input['alt'] ?? $input['title'], 'created_at' => now()] + $storage);
                DB::table('ad_campaign_creatives')->insert(['campaign_id' => $campaign->id, 'creative_id' => $id]);
                Ads::audit('creative.submitted', $campaign->id, $actor->id, ['creative' => $id, 'previous' => $previous?->id]);
            }, 3);
        } catch (Throwable $error) {
            foreach (array_intersect_key($storage, ['storage_key' => true, 'logo_key' => true]) as $key) {
                @unlink(self::path($key));
            }
            throw $error;
        }

        return $publicId;
    }

    /** @return array{storage_key:string,width:int,height:int,bytes:int,sha256:string} */
    private static function render(UploadedFile $upload, stdClass $format): array
    {
        $size = $upload->getSize();
        if (! $upload->isValid() || ! $size || $size > 3 * 1024 * 1024 || ! function_exists('imagewebp')) {
            Ads::fail('Plik przekracza 3 MB lub serwer nie obsługuje przetwarzania obrazów.', 'image');
        }
        $raw = $upload->getContent();
        $info = @getimagesizefromstring($raw);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($raw);
        if (! $info || $mime !== $info['mime'] || ! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)
            || $info[0] < 100 || $info[1] < 50 || $info[0] > 4200 || $info[1] > 4200 || $info[0] * $info[1] > 5_000_000
            || ($mime === 'image/png' && str_contains($raw, 'acTL'))
            || ($mime === 'image/webp' && (str_contains($raw, 'ANIM') || str_contains($raw, 'ANMF')))) {
            Ads::fail('Wymagany jest statyczny obraz JPG, PNG lub WebP do 5 megapikseli.', 'image');
        }
        $memory = ini_parse_quantity((string) ini_get('memory_limit'));
        if ($memory > 0 && memory_get_usage(true) + $info[0] * $info[1] * 16 + 22000000 >= $memory) {
            Ads::fail('Obraz przekracza dostępny budżet pamięci. Zmniejsz jego rozdzielczość.', 'image');
        }
        $ratio = $info[0] / $info[1];
        $width = (int) $format->width;
        $height = (int) $format->height;
        if ($format->code === 'responsive') {
            if ($ratio < 2 || $ratio > 5) {
                Ads::fail('Baner elastyczny powinien mieć proporcje od 2:1 do 5:1.', 'image');
            }
            $width = min($width, $info[0]);
            $height = (int) round($width / $ratio);
        } elseif ($format->code !== 'native' && (abs($ratio / ($width / $height) - 1) > .035 || $info[0] < $width || $info[1] < $height)) {
            Ads::fail('Przygotuj obraz o wymiarach lub proporcjach wybranego formatu, bez powiększania.', 'image');
        }
        $decoded = @imagecreatefromstring($raw);
        if (! $decoded instanceof GdImage) {
            Ads::fail('Dekoder odrzucił zawartość pliku.', 'image');
        }
        $canvas = imagecreatetruecolor($width, $height);
        if (! $canvas instanceof GdImage) {
            Ads::fail('Nie udało się przygotować obrazu.', 'image');
        }
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $cropWidth = min($info[0], (int) round($info[1] * $width / $height));
        $cropHeight = min($info[1], (int) round($info[0] * $height / $width));
        imagecopyresampled($canvas, $decoded, 0, 0, intdiv($info[0] - $cropWidth, 2), intdiv($info[1] - $cropHeight, 2),
            $width, $height, $cropWidth, $cropHeight);
        $directory = storage_path('app/private/ad-creatives');
        if (! is_dir($directory) && ! @mkdir($directory, 0700, true) && ! is_dir($directory)) {
            Ads::fail('Katalog materiałów jest niedostępny.', 'image');
        }
        $key = bin2hex(random_bytes(24)).'.webp';
        $path = self::path($key);
        foreach ([84, 74, 62, 50] as $quality) {
            if (! @imagewebp($canvas, $path, $quality)) {
                break;
            }
            clearstatcache(true, $path);
            $bytes = filesize($path);
            $digest = hash_file('sha256', $path);
            if ($bytes && $bytes <= $format->max_bytes && $digest) {
                chmod($path, 0600);

                return ['storage_key' => $key, 'width' => $width, 'height' => $height, 'bytes' => $bytes, 'sha256' => $digest];
            }
        }
        @unlink($path);
        Ads::fail('Po kompresji obraz nadal przekracza limit formatu.', 'image');
    }

    public static function safeUrl(string $url): bool
    {
        if (strlen($url) > 2048 || preg_match('/[\x00-\x20\x7f\\\\]|%(?:0[0-9a-f]|1[0-9a-f]|7f|5c)/i', $url)
            || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }
        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');

        return ($parts['scheme'] ?? null) === 'https' && ! isset($parts['user']) && ! isset($parts['pass'])
            && ($parts['port'] ?? 443) === 443 && filter_var($host, FILTER_VALIDATE_IP) === false
            && preg_match('/\A(?=.{1,253}\z)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}\z/D', $host) === 1
            && preg_match('/\.(?:localhost|local|internal|onion|lan|home|invalid|test|example)\z/D', $host) !== 1;
    }

    public static function fits(stdClass $creative, string $device): bool
    {
        return ($creative->device === 'all' || $creative->device === $device) && match ($creative->format) {
            'billboard' => $device === 'desktop',
            'leaderboard', 'half-page', 'large-rectangle' => $device !== 'mobile',
            'mobile' => $device === 'mobile',
            default => true,
        };
    }

    public static function owned(User $actor, string $publicId, string $ability = 'ads_read'): stdClass
    {
        $media = DB::table('ad_creatives')->where('public_id', $publicId)->first();
        abort_unless($media !== null, 404);
        Ads::advertiser($actor, $media->advertiser_id, $ability);

        return $media;
    }

    public static function response(stdClass $creative, bool $public, mixed $variant = null): BinaryFileResponse
    {
        $key = match ($variant) {
            null, 'image' => $creative->storage_key,
            'logo' => $creative->logo_key,
            default => null,
        };
        abort_unless(is_string($key) && preg_match('/\A[0-9a-f]{48}\.webp\z/D', $key), 404);
        $path = self::path($key);
        abort_unless(is_file($path), 404);

        return response()->file($path, ['Content-Type' => 'image/webp', 'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer', 'Cache-Control' => $public ? 'private, max-age=30' : 'private, no-store']);
    }

    private static function path(string $key): string
    {
        return storage_path('app/private/ad-creatives/'.$key);
    }
}

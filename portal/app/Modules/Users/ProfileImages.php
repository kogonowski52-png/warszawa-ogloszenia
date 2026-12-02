<?php

namespace App\Modules\Users;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class ProfileImages
{
    private const SIZES = [144, 512];

    public function store(UploadedFile $upload): string
    {
        $path = $upload->getRealPath();
        $info = is_string($path) ? @getimagesize($path) : false;
        $mime = $upload->getMimeType();
        if (! function_exists('imagewebp') || ! $info || $mime !== $info['mime']
            || ! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw $this->invalid();
        }
        [$width, $height] = $info;
        $pixels = $width * $height;
        $memory = ini_parse_quantity((string) ini_get('memory_limit'));
        if (min($width, $height) < 64 || max($width, $height) > 2500 || $pixels > 4000000
            || ($memory > 0 && memory_get_usage(true) + $pixels * 12 + 16000000 >= $memory)) {
            throw $this->invalid();
        }
        $bytes = file_get_contents($upload->getPathname());
        $original = $bytes === false ? false : @imagecreatefromstring($bytes);
        if (! $original) {
            throw $this->invalid();
        }

        $key = bin2hex(random_bytes(16));
        File::ensureDirectoryExists(storage_path('app/private/profile-images'), 0700, true);
        $side = min($width, $height);
        try {
            foreach (self::SIZES as $size) {
                $destination = $this->path($key, $size);
                $output = imagecreatetruecolor($size, $size);
                if (! $output) {
                    throw $this->invalid();
                }
                imagealphablending($output, false);
                imagesavealpha($output, true);
                if (! imagecopyresampled($output, $original, 0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2), $size, $size, $side, $side)
                    || ! imagewebp($output, $destination, 83) || ! is_file($destination) || filesize($destination) === 0) {
                    throw $this->invalid();
                }
            }
        } catch (\Throwable $error) {
            $this->remove($key);
            throw $error;
        }

        return $key;
    }

    public function display(?string $key): BinaryFileResponse
    {
        abort_unless(is_string($key) && preg_match('/\A[0-9a-f]{32}\z/D', $key), 404);
        $path = $this->path($key, 144);
        abort_unless(is_file($path), 404);

        return response()->file($path, ['Content-Type' => 'image/webp', 'Cache-Control' => 'private,no-store']);
    }

    public function remove(?string $key): void
    {
        if (is_string($key) && preg_match('/\A[0-9a-f]{32}\z/D', $key)) {
            foreach (self::SIZES as $size) {
                File::delete($this->path($key, $size));
            }
        }
    }

    private function path(string $key, int $size): string
    {
        return storage_path("app/private/profile-images/$key-$size.webp");
    }

    private function invalid(): ValidationException
    {
        return ValidationException::withMessages(['image' => 'Wybierz prawidłowe zdjęcie JPG, PNG lub WebP o krótszym boku co najmniej 64 px i powierzchni do 4 mln pikseli.']);
    }
}

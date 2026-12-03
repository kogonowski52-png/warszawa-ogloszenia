<?php

namespace App\Modules\Security;

use GdImage;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;

final class SafeImageEncoder
{
    /**
     * @param  list<int>  $sizes
     * @return array{file_key:string,bytes:int,width:int,height:int}
     */
    public function encode(string $path, ?string $mime, string $directory, array $sizes, int $edge, int $pixels, int $quality, bool $rotate = false): array
    {
        $info = is_file($path) ? @getimagesize($path) : false;
        if (! $info || $mime !== $info['mime'] || ! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || ! function_exists('imagewebp')) {
            throw $this->invalid();
        }
        [$w, $h] = $info;
        $memory = ini_parse_quantity((string) ini_get('memory_limit'));
        if (min($w, $h) < 64 || max($w, $h) > $edge || $w * $h > $pixels
            || ($memory > 0 && memory_get_usage(true) + $w * $h * 16 + 22000000 >= $memory)) {
            throw $this->invalid();
        }
        $contents = file_get_contents($path);
        $image = $contents === false ? false : @imagecreatefromstring($contents);
        if (! $image) {
            throw $this->invalid();
        }
        $orientation = $rotate ? 6 : 1;
        if (! $rotate && $mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $exif = @exif_read_data($path, 'IFD0');
            $orientation = (int) ($exif['Orientation'] ?? 1);
        }
        $image = $this->orient($image, $orientation);
        $w = imagesx($image);
        $h = imagesy($image);
        $key = bin2hex(random_bytes(16));
        $directory .= '/'.substr($key, 0, 2);
        File::ensureDirectoryExists($directory, 0700, true);
        $bytes = 0;
        try {
            foreach ($sizes as $size) {
                $ratio = min(1.0, $size / max($w, $h));
                $width = max(1, (int) round($w * $ratio));
                $height = max(1, (int) round($h * $ratio));
                $output = imagecreatetruecolor($width, $height);
                if (! $output) {
                    throw $this->invalid();
                }
                imagealphablending($output, false);
                imagesavealpha($output, true);
                $file = "$directory/$key-$size.webp";
                if (! imagecopyresampled($output, $image, 0, 0, 0, 0, $width, $height, $w, $h)
                    || ! imagewebp($output, $file, $quality) || ! is_file($file) || ! filesize($file)) {
                    throw $this->invalid();
                }
                $bytes += (int) filesize($file);
            }
        } catch (\Throwable $error) {
            foreach ($sizes as $size) {
                File::delete("$directory/$key-$size.webp");
            }
            throw $error;
        }

        return ['file_key' => $key, 'bytes' => $bytes, 'width' => $w, 'height' => $h];
    }

    private function orient(GdImage $image, int $orientation): GdImage
    {
        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, in_array($orientation, [2, 5, 7], true) ? IMG_FLIP_HORIZONTAL : IMG_FLIP_VERTICAL);
        }
        $angle = match ($orientation) {
            3 => 180, 5, 8 => 90, 6, 7 => -90, default => 0,
        };
        if ($angle === 0) {
            return $image;
        }
        $transparent = imagecolorallocatealpha($image, 0, 0, 0, 127);
        $result = imagerotate($image, $angle, $transparent === false ? 0 : $transparent);
        if (! $result) {
            throw $this->invalid();
        }
        imagesavealpha($result, true);

        return $result;
    }

    private function invalid(): ValidationException
    {
        return ValidationException::withMessages(['image' => 'Prześlij czytelne zdjęcie JPG, PNG lub WebP w granicach limitu rozmiaru i rozdzielczości.']);
    }
}

<?php

namespace App\Modules\Core;

use App\Modules\Administration\AppearanceVersions;
use App\Modules\Administration\BrandColors;
use Illuminate\Http\Response;

final class ThemeStyles
{
    public function __invoke(?int $version = null): Response
    {
        $settings = $version === null ? Appearance::get() : AppearanceVersions::decode(AppearanceVersions::find($version));
        $colors = $settings['colors'] ?? [];
        $css = '';
        foreach (array_keys(BrandColors::LABELS) as $key) {
            if (isset($colors[$key]) && preg_match('/\A#[0-9a-f]{6}\z/i', $colors[$key])) {
                $css .= "--{$key}:{$colors[$key]};";
            }
        }

        return response('.portal-premium{'.$css.'}', 200, [
            'Content-Type' => 'text/css; charset=UTF-8',
            'Cache-Control' => $version === null ? 'public, max-age=60' : 'private, no-store',
        ]);
    }
}

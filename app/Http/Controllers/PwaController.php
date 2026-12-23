<?php

namespace App\Http\Controllers;

use App\Services\SiteSettings;
use GdImage;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PwaController extends Controller
{
    public function manifest(SiteSettings $settings): Response
    {
        $file = public_path('build/manifest.webmanifest');
        $manifest = is_file($file) ? json_decode((string) file_get_contents($file), true) : [];
        $manifest = is_array($manifest) ? $manifest : [];

        $name = $settings->pwaName();
        $icon192 = $settings->pwaIconUrl(192);
        $icon512 = $settings->pwaIconUrl(512);

        $manifest = array_merge([
            'id' => '/',
            'start_url' => '/app',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'any',
            'background_color' => '#062816',
            'theme_color' => '#006A4E',
            'lang' => $settings->language(),
        ], $manifest);

        $manifest['name'] = $name;
        $manifest['short_name'] = $name;
        $manifest['description'] = $name;
        $manifest['lang'] = $settings->language();
        $manifest['icons'] = [
            ['src' => $icon192, 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => $icon512, 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => $icon512.'&maskable=1', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
        ];

        if (! empty($manifest['shortcuts']) && is_array($manifest['shortcuts'])) {
            foreach ($manifest['shortcuts'] as &$shortcut) {
                $shortcut['icons'] = [
                    ['src' => $icon192, 'sizes' => '192x192', 'type' => 'image/png'],
                ];
            }
            unset($shortcut);
        }

        return response(json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 200, [
            'Content-Type' => 'application/manifest+json; charset=utf-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    public function icon(Request $request, SiteSettings $settings, int $size): Response
    {
        abort_unless(in_array($size, [180, 192, 512], true), 404);

        $file = $settings->pwaLogoFile();
        $binary = $file ? $settings->disk()->get($file) : null;
        $png = $this->squarePng(is_string($binary) ? $binary : null, $size, $request->boolean('maskable'));
        $etag = '"'.sha1(($file ?: 'default').'|'.$size.'|'.($request->boolean('maskable') ? 'm' : 'a')).'"';

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=86400',
            'ETag' => $etag,
        ]);
    }

    private function squarePng(?string $binary, int $size, bool $maskable): string
    {
        $canvas = imagecreatetruecolor($size, $size);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $clear = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $size, $size, $clear);
        imagealphablending($canvas, true);

        if ($maskable) {
            $green = imagecolorallocate($canvas, 0x00, 0x6A, 0x4E);
            imagefilledrectangle($canvas, 0, 0, $size, $size, $green);
        }

        $source = is_string($binary) && $binary !== '' ? @imagecreatefromstring($binary) : false;

        if ($source instanceof GdImage) {
            imagepalettetotruecolor($source);
            imagealphablending($source, true);
            imagesavealpha($source, true);
            $max = (int) round($size * ($maskable ? 0.72 : 0.92));
            $scale = min($max / max(1, imagesx($source)), $max / max(1, imagesy($source)));
            $width = max(1, (int) round(imagesx($source) * $scale));
            $height = max(1, (int) round(imagesy($source) * $scale));
            imagecopyresampled(
                $canvas,
                $source,
                intdiv($size - $width, 2),
                intdiv($size - $height, 2),
                0,
                0,
                $width,
                $height,
                imagesx($source),
                imagesy($source),
            );
            imagedestroy($source);
        } else {
            $green = imagecolorallocate($canvas, 0x00, 0x6A, 0x4E);
            imagefilledrectangle($canvas, 0, 0, $size, $size, $green);
        }

        ob_start();
        imagepng($canvas);
        imagedestroy($canvas);

        return (string) ob_get_clean();
    }
}

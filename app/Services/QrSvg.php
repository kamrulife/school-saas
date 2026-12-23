<?php

namespace App\Services;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * Professional QR-code SVG for printable cards (admit, ID, certificates).
 */
class QrSvg
{
    public function render(string $payload, int $size = 180): string
    {
        $size = max(96, $size);

        $renderer = new ImageRenderer(
            new RendererStyle($size, 4),
            new SvgImageBackEnd,
        );

        $svg = (new Writer($renderer))->writeString(
            $payload,
            encoding: 'UTF-8',
            ecLevel: ErrorCorrectionLevel::M(),
        );

        // v-html-safe markup that scales cleanly inside the card box.
        $svg = preg_replace('/<\?xml[^?]*\?>\s*/i', '', $svg) ?? $svg;
        $svg = preg_replace('/\sversion="[^"]*"/i', '', $svg) ?? $svg;
        $svg = preg_replace('/\swidth="[^"]*"/i', '', $svg, 1) ?? $svg;
        $svg = preg_replace('/\sheight="[^"]*"/i', '', $svg, 1) ?? $svg;

        return preg_replace(
            '/<svg\b/i',
            '<svg width="100%" height="100%" preserveAspectRatio="xMidYMid meet"',
            $svg,
            1,
        ) ?? $svg;
    }
}

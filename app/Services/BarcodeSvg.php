<?php

namespace App\Services;

use Picqer\Barcode\BarcodeGeneratorSVG;

/**
 * Code128 barcode SVG for printable admit cards.
 */
class BarcodeSvg
{
    public function render(string $payload, int $widthFactor = 2, int $height = 56): string
    {
        $code = trim($payload);

        if ($code === '') {
            return '';
        }

        $generator = new BarcodeGeneratorSVG;

        $svg = $generator->getBarcode(
            $code,
            $generator::TYPE_CODE_128,
            max(1, $widthFactor),
            max(16, $height),
        );

        $svg = preg_replace('/<\?xml[^?]*\?>\s*/i', '', $svg) ?? $svg;
        $svg = preg_replace('/\swidth="[^"]*"/i', '', $svg, 1) ?? $svg;
        $svg = preg_replace('/\sheight="[^"]*"/i', '', $svg, 1) ?? $svg;

        // Stretch to fill the print box (full width, controlled height).
        return preg_replace(
            '/<svg\b/i',
            '<svg width="100%" height="100%" preserveAspectRatio="none"',
            $svg,
            1,
        ) ?? $svg;
    }
}

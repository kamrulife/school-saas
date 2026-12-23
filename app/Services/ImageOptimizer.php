<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Converts an uploaded image to WebP at the best quality that fits a size budget.
 *
 * Strategy: try the highest-quality encodings first (lossless, then 95 -> 75) and keep the first
 * one at or below the budget. Only if even quality 75 is too big is the image scaled down a little
 * and the process repeated. Transparency is preserved.
 */
class ImageOptimizer
{
    /** Encodings tried in order. 101 = lossless WebP. */
    private const QUALITIES = [101, 95, 90, 85, 80, 75];

    /** Lossless is only attempted for small images (it is slow and huge for big photos). */
    private const LOSSLESS_MAX_PIXELS = 600_000;

    /**
     * @param  int  $maxBytes  Size budget for the output file.
     * @param  int  $maxSide  Longest side (px) the image is limited to before encoding.
     */
    public function toWebp(UploadedFile $file, int $maxBytes = 200 * 1024, int $maxSide = 1600, bool $square = false): string
    {
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if (! $source instanceof GdImage) {
            throw new RuntimeException('The image could not be processed.');
        }

        if ($square) {
            // Centre-crop to a square (profile photos).
            $side = min(imagesx($source), imagesy($source));
            $source = imagecrop($source, [
                'x' => intdiv(imagesx($source) - $side, 2),
                'y' => intdiv(imagesy($source) - $side, 2),
                'width' => $side,
                'height' => $side,
            ]) ?: throw new RuntimeException('The image could not be processed.');
        }

        $image = $this->prepare($source, $maxSide);
        $best = null;

        for ($attempt = 0; $attempt < 12; $attempt++) {
            $pixels = imagesx($image) * imagesy($image);

            foreach (self::QUALITIES as $quality) {
                if ($quality > 100 && $pixels > self::LOSSLESS_MAX_PIXELS) {
                    continue;
                }

                $data = $this->encode($image, $quality);
                $best = $data;

                if (strlen($data) <= $maxBytes) {
                    return $data;
                }
            }

            // Still too big at quality 75: shrink by 15% and try again.
            $width = max(16, (int) round(imagesx($image) * 0.85));
            $height = max(16, (int) round(imagesy($image) * 0.85));
            $image = $this->resize($image, $width, $height);
        }

        return $best;
    }

    /** Flatten palette images, keep alpha, and cap the longest side. */
    private function prepare(GdImage $image, int $maxSide): GdImage
    {
        imagepalettetotruecolor($image);

        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $maxSide / max($width, $height));

        if ($scale < 1) {
            return $this->resize($image, max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
        }

        imagealphablending($image, false);
        imagesavealpha($image, true);

        return $image;
    }

    private function resize(GdImage $image, int $width, int $height): GdImage
    {
        $copy = imagecreatetruecolor($width, $height);
        imagealphablending($copy, false);
        imagesavealpha($copy, true);
        imagefill($copy, 0, 0, imagecolorallocatealpha($copy, 0, 0, 0, 127));

        imagecopyresampled($copy, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));

        return $copy;
    }

    private function encode(GdImage $image, int $quality): string
    {
        ob_start();
        imagewebp($image, null, $quality);

        return (string) ob_get_clean();
    }
}

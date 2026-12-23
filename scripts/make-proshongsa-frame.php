<?php

$srcPath = __DIR__.'/../public/images/certificates/proshongsa-source.png';
$dstPath = __DIR__.'/../public/images/certificates/proshongsa-frame.png';

$src = imagecreatefrompng($srcPath);
if (! $src) {
    fwrite(STDERR, "Cannot read source\n");
    exit(1);
}

$w = imagesx($src);
$h = imagesy($src);
echo "size={$w}x{$h}\n";

$dst = imagecreatetruecolor($w, $h);
imagealphablending($dst, false);
imagesavealpha($dst, true);
$transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
imagefilledrectangle($dst, 0, 0, $w, $h, $transparent);

// Keep ornate outer + full star inner border on all four sides.
$innerL = (int) ($w * 0.128);
$innerR = (int) ($w * 0.872);
$innerT = (int) ($h * 0.125);
$innerB = (int) ($h * 0.875);
echo "hole=({$innerL},{$innerT})-({$innerR},{$innerB})\n";

for ($y = 0; $y < $h; $y++) {
    for ($x = 0; $x < $w; $x++) {
        $inside = $x >= $innerL && $x <= $innerR && $y >= $innerT && $y <= $innerB;
        if ($inside) {
            imagesetpixel($dst, $x, $y, $transparent);
            continue;
        }
        $c = imagecolorat($src, $x, $y);
        $cr = ($c >> 16) & 0xFF;
        $cg = ($c >> 8) & 0xFF;
        $cb = $c & 0xFF;
        $col = imagecolorallocatealpha($dst, $cr, $cg, $cb, 0);
        imagesetpixel($dst, $x, $y, $col);
    }
}

imagepng($dst, $dstPath);
imagedestroy($src);
imagedestroy($dst);
echo "Wrote {$dstPath}\n";

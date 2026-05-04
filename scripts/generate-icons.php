<?php
$sizes = [192, 512];
$outDir = __DIR__ . '/../public/icons';
if (!is_dir($outDir)) mkdir($outDir, 0775, true);

function brand_color() { return [0x1a, 0x3f, 0xe6]; }

function make_icon(string $path, int $size, bool $maskable = false): void {
    $img = imagecreatetruecolor($size, $size);
    [$r, $g, $b] = brand_color();
    $bg    = imagecolorallocate($img, $r, $g, $b);
    $white = imagecolorallocate($img, 255, 255, 255);
    imagefill($img, 0, 0, $bg);

    if ($maskable) {
        $padding = (int) round($size * 0.18);
    } else {
        $padding = (int) round($size * 0.12);
    }

    $rect = $size - 2 * $padding;
    $x1 = $padding; $y1 = $padding;
    $x2 = $padding + $rect; $y2 = $padding + $rect;

    // White rounded square block
    imagefilledrectangle($img, $x1, $y1, $x2, $y2, $white);

    // Letter "i" — Inteki initial
    $fontSize = (int) round($size * 0.55);
    $text = 'i';

    if (function_exists('imagettftext')) {
        $font = __DIR__ . '/../vendor/laravel/framework/src/Illuminate/Foundation/resources/exceptions/renderer/fonts/Geist.ttf';
        if (!is_file($font)) $font = null;
    } else {
        $font = null;
    }

    if ($font) {
        $bbox = imagettfbbox($fontSize, 0, $font, $text);
        $tw = abs($bbox[2] - $bbox[0]);
        $th = abs($bbox[7] - $bbox[1]);
        $tx = ($size - $tw) / 2 - $bbox[0];
        $ty = ($size + $th) / 2 - 4;
        imagettftext($img, $fontSize, 0, (int)$tx, (int)$ty, $bg, $font, $text);
    } else {
        $gdFont = 5;
        $cw = imagefontwidth($gdFont);
        $ch = imagefontheight($gdFont);
        imagestring($img, $gdFont, (int)(($size - $cw) / 2), (int)(($size - $ch) / 2), $text, $bg);
    }

    imagepng($img, $path);
    imagedestroy($img);
}

foreach ($sizes as $s) {
    make_icon($outDir . "/icon-$s.png", $s, false);
}
make_icon($outDir . '/icon-maskable-512.png', 512, true);

echo "Icons generated in $outDir\n";
foreach (glob($outDir . '/*.png') as $f) {
    echo "  " . basename($f) . "  (" . filesize($f) . " bytes)\n";
}

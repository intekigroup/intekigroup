<?php

namespace App\Support;

use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;

class Qr
{
    /** Returns a `data:image/png;base64,...` URI suitable for <img src> in HTML/print views. */
    public static function dataUri(string $text, int $size = 180): string
    {
        $renderer = new GDLibRenderer($size, 1);
        $png = (new Writer($renderer))->writeString($text);

        return 'data:image/png;base64,' . base64_encode($png);
    }
}

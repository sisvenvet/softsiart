<?php

namespace App\Services;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class QrCode
{
    private const int SIZE = 192;

    /**
     * A QR code with this text, as an image address.
     */
    public function imageFor(string $text): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle(self::SIZE), new SvgImageBackEnd)))->writeString($text);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}

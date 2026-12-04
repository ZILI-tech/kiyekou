<?php

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class QrCode
{
    /** QR code au format SVG, prêt à être inséré dans une page ou servi comme image. */
    public static function svg(string $contenu, int $taille = 260): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle($taille, 1), new SvgImageBackEnd));
        $svg = $writer->writeString($contenu);

        return preg_replace('/^<\?xml[^>]*\?>\s*/', '', $svg) ?? $svg;
    }
}

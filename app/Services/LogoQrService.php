<?php

namespace App\Services;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Module\RoundnessModule;
use BaconQrCode\Renderer\RendererStyle\EyeFill;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/** QR bersudut membulat dengan bingkai dan logo LP Ma'arif NU di tengah. */
class LogoQrService
{
    private const SIZE = 240;
    private const FRAME_PADDING = 12;

    /** @param int $displaySize ukuran tampil SVG; gambarnya vektor sehingga tetap tajam. */
    public function svg(string $content, int $displaySize = self::SIZE): string
    {
        $size = self::SIZE;
        $black = new Rgb(0, 0, 0);
        $fill = Fill::withForegroundColor(
            new Rgb(255, 255, 255),
            $black,
            new EyeFill($black, $black),
            new EyeFill($black, $black),
            new EyeFill($black, $black)
        );
        $eye = new SoftSquareEye();
        $style = new RendererStyle($size, 2, new RoundnessModule(0.8), $eye, $fill);
        $writer = new Writer(new ImageRenderer($style, new SvgImageBackEnd()));
        // Koreksi galat tinggi agar tetap terbaca walau tengahnya tertutup logo.
        $svg = $writer->writeString($content, 'ISO-8859-1', ErrorCorrectionLevel::H());

        $overlay = '';
        $logoPath = public_path('images/logo-maarif-nu-qr.png');
        if (is_file($logoPath)) {
            $logoSize = (int) round($size * 0.18);
            $boxSize = $logoSize + 10;
            $boxPos = ($size - $boxSize) / 2;
            $logoPos = ($size - $logoSize) / 2;
            $overlay = sprintf(
                '<rect x="%1$s" y="%1$s" width="%2$d" height="%2$d" rx="6" fill="#fff"/><image x="%3$s" y="%3$s" width="%4$d" height="%4$d" preserveAspectRatio="xMidYMid meet" href="data:image/png;base64,%5$s"/>',
                $boxPos, $boxSize, $logoPos, $logoSize, base64_encode(file_get_contents($logoPath))
            );
        }
        // Bingkai diberi jarak dari QR: bingkai yang menempel membuat jsQR gagal membaca.
        $padding = self::FRAME_PADDING;
        $outer = $size + 2 * $padding;
        $overlay .= sprintf('<rect x="%1$d" y="%1$d" width="%2$d" height="%2$d" rx="14" fill="none" stroke="#000" stroke-width="3"/>', 3 - $padding, $outer - 6);
        $background = sprintf('<rect x="%1$d" y="%1$d" width="%2$d" height="%2$d" fill="#fff"/>', -$padding, $outer);
        $svg = str_replace('</svg>', $overlay . '</svg>', $svg);

        return str_replace(
            sprintf('width="%1$d" height="%1$d" viewBox="0 0 %1$d %1$d">', $size),
            sprintf('width="%1$d" height="%1$d" viewBox="%2$d %2$d %3$d %3$d">%4$s', $displaySize, -$padding, $outer, $background),
            $svg
        );
    }
}

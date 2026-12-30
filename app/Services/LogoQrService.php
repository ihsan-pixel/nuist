<?php

namespace App\Services;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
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

    /**
     * Versi PNG (memakai GD) untuk berkas yang tidak bisa memuat SVG, misalnya Excel.
     * Gayanya mengikuti versi SVG: sudut membulat, logo di tengah, bingkai berjarak.
     */
    public function png(string $content): string
    {
        $matrix = Encoder::encode($content, ErrorCorrectionLevel::H(), 'ISO-8859-1')->getMatrix();
        $count = $matrix->getWidth();
        $unit = 16; // digambar 2x lalu diperkecil agar tepinya halus
        $margin = 5;
        $side = ($count + 2 * $margin) * $unit;

        $image = imagecreatetruecolor($side, $side);
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);
        imagefill($image, 0, 0, $white);
        $half = intdiv($unit, 2);
        // Bingkai: kotak hitam lalu dilubangi, digambar sebelum QR.
        $this->roundedSquare($image, $half, $half, $side - $unit, 3 * $unit, $black);
        $this->roundedSquare($image, $unit + $half, $unit + $half, $side - 3 * $unit, 2 * $unit, $white);

        $dark = fn (int $x, int $y) => $x >= 0 && $y >= 0 && $x < $count && $y < $count && $matrix->get($x, $y) === 1;
        $isEye = fn (int $x, int $y) => ($x < 7 && $y < 7) || ($x >= $count - 7 && $y < 7) || ($x < 7 && $y >= $count - 7);

        for ($y = 0; $y < $count; $y++) {
            for ($x = 0; $x < $count; $x++) {
                if (! $dark($x, $y) || $isEye($x, $y)) {
                    continue;
                }
                $left = ($x + $margin) * $unit;
                $top = ($y + $margin) * $unit;
                imagefilledellipse($image, $left + $half, $top + $half, $unit, $unit, $black);
                // Sudut hanya dibulatkan bila tidak ada modul tetangga di kedua sisinya.
                foreach ([[-1, -1], [1, -1], [-1, 1], [1, 1]] as [$dx, $dy]) {
                    if ($dark($x + $dx, $y) || $dark($x, $y + $dy)) {
                        $cornerX = $left + ($dx > 0 ? $half : 0);
                        $cornerY = $top + ($dy > 0 ? $half : 0);
                        imagefilledrectangle($image, $cornerX, $cornerY, $cornerX + $half - 1, $cornerY + $half - 1, $black);
                    }
                }
                // Sambungkan dengan tetangga kanan dan bawah.
                if ($dark($x + 1, $y)) {
                    imagefilledrectangle($image, $left + $half, $top, $left + $unit + $half, $top + $unit - 1, $black);
                }
                if ($dark($x, $y + 1)) {
                    imagefilledrectangle($image, $left, $top + $half, $left + $unit - 1, $top + $unit + $half, $black);
                }
            }
        }

        foreach ([[0, 0], [$count - 7, 0], [0, $count - 7]] as [$x, $y]) {
            $left = ($x + $margin) * $unit;
            $top = ($y + $margin) * $unit;
            $this->roundedSquare($image, $left, $top, 7 * $unit, (int) (1.2 * $unit), $black);
            $this->roundedSquare($image, $left + $unit, $top + $unit, 5 * $unit, (int) (0.7 * $unit), $white);
            $this->roundedSquare($image, $left + 2 * $unit, $top + 2 * $unit, 3 * $unit, (int) (0.6 * $unit), $black);
        }

        $logoPath = public_path('images/logo-maarif-nu-qr.png');
        if (is_file($logoPath)) {
            $logo = imagecreatefrompng($logoPath);
            $width = (int) round($count * $unit * 0.19);
            $height = (int) round($width * imagesy($logo) / imagesx($logo));
            $box = $width + 2 * $half;
            $this->roundedSquare($image, intdiv($side - $box, 2), intdiv($side - $box, 2), $box, $unit, $white);
            imagecopyresampled($image, $logo, intdiv($side - $width, 2), intdiv($side - $height, 2), 0, 0, $width, $height, imagesx($logo), imagesy($logo));
        }

        $half = intdiv($side, 2);
        $small = imagecreatetruecolor($half, $half);
        imagecopyresampled($small, $image, 0, 0, 0, 0, $half, $half, $side, $side);
        ob_start();
        imagepng($small);

        return (string) ob_get_clean();
    }

    private function roundedSquare(\GdImage $image, int $left, int $top, int $size, int $radius, int $color): void
    {
        $right = $left + $size - 1;
        $bottom = $top + $size - 1;
        imagefilledrectangle($image, $left + $radius, $top, $right - $radius, $bottom, $color);
        imagefilledrectangle($image, $left, $top + $radius, $right, $bottom - $radius, $color);
        foreach ([[$left + $radius, $top + $radius], [$right - $radius, $top + $radius], [$left + $radius, $bottom - $radius], [$right - $radius, $bottom - $radius]] as [$cx, $cy]) {
            imagefilledellipse($image, $cx, $cy, 2 * $radius, 2 * $radius, $color);
        }
    }
}

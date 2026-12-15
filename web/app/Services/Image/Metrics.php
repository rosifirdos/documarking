<?php

namespace App\Services\Image;

use GdImage;
use InvalidArgumentException;

/**
 * Metrik evaluasi: PSNR untuk imperceptibility dan BER untuk deteksi.
 */
final class Metrics
{
    private const MAX_PIXEL_VALUE = 255.0;

    /**
     * PSNR = 10 · log10(255² / MSE). Citra identik → INF.
     */
    public static function psnr(GdImage $a, GdImage $b): float
    {
        if (imagesx($a) !== imagesx($b) || imagesy($a) !== imagesy($b)) {
            throw new InvalidArgumentException('PSNR membutuhkan dua citra berukuran sama.');
        }

        $width = imagesx($a);
        $height = imagesy($a);
        $total = $width * $height * 3;

        $squaredError = 0.0;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $pa = imagecolorat($a, $x, $y);
                $pb = imagecolorat($b, $x, $y);

                $dr = (($pa >> 16) & 0xFF) - (($pb >> 16) & 0xFF);
                $dg = (($pa >> 8) & 0xFF) - (($pb >> 8) & 0xFF);
                $db = ($pa & 0xFF) - ($pb & 0xFF);

                $squaredError += $dr * $dr + $dg * $dg + $db * $db;
            }
        }

        $mse = $squaredError / $total;

        if ($mse <= 0.0) {
            return INF;
        }

        return 10.0 * log10((self::MAX_PIXEL_VALUE ** 2) / $mse);
    }

    /**
     * BER dalam persen: bit berbeda / total bit × 100.
     */
    public static function ber(string $extracted, string $reference): float
    {
        $total = strlen($reference);

        if ($total === 0 || strlen($extracted) !== $total) {
            throw new InvalidArgumentException('Pola watermark tidak sebanding.');
        }

        $different = 0;

        for ($i = 0; $i < $total; $i++) {
            if ($extracted[$i] !== $reference[$i]) {
                $different++;
            }
        }

        return $different / $total * 100.0;
    }

    /**
     * Format PSNR untuk ditampilkan ("∞" bila citra identik).
     */
    public static function formatPsnr(float $psnr): string
    {
        return is_infinite($psnr) ? '∞' : number_format($psnr, 2, ',', '.');
    }
}

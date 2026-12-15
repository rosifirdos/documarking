<?php

namespace App\Services\Image;

use GdImage;
use InvalidArgumentException;

/**
 * Verifikasi integritas: ekstraksi LSB, perbandingan dengan pola referensi,
 * dan visualisasi area yang rusak.
 */
final class Verifier
{
    public const STATUS_VERIFIED = 'VERIFIED';

    public const STATUS_TAMPERED = 'TAMPERED';

    /** Intensitas overlay merah bawaan. */
    public const DEFAULT_ALPHA = 0.4;

    /**
     * Bandingkan watermark terekstraksi dengan referensi.
     *
     * @return array{
     *     status: string,
     *     ber: float,
     *     tampered_pixels: int,
     *     extracted: string,
     *     xor: string
     * }
     */
    public static function verify(GdImage $image, string $reference): array
    {
        $width = imagesx($image);
        $height = imagesy($image);

        if (strlen($reference) !== $width * $height) {
            throw new InvalidArgumentException('Pola referensi tidak sama dengan ukuran citra uji.');
        }

        $extracted = Watermark::extract($image);

        // XOR string C-level: byte hasil "\1" menandai piksel yang menyimpang.
        $xor = $extracted ^ $reference;
        $tampered = substr_count($xor, "\1");

        return [
            'status' => $tampered === 0 ? self::STATUS_VERIFIED : self::STATUS_TAMPERED,
            'ber' => $tampered / ($width * $height) * 100.0,
            'tampered_pixels' => $tampered,
            'extracted' => $extracted,
            'xor' => $xor,
        ];
    }

    /**
     * Overlay merah semi-transparan hanya pada piksel yang rusak.
     */
    public static function overlay(GdImage $image, string $xor, float $alpha = self::DEFAULT_ALPHA): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);

        if (strlen($xor) !== $width * $height) {
            throw new InvalidArgumentException('Peta kerusakan tidak sama dengan ukuran citra.');
        }

        if ($alpha < 0.0 || $alpha > 1.0) {
            throw new InvalidArgumentException('Alpha overlay harus di rentang 0–1.');
        }

        $output = imagecreatetruecolor($width, $height);
        $keep = 1.0 - $alpha;
        $index = 0;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($image, $x, $y);

                if ($xor[$index] === "\1") {
                    $red = (int) round((($rgb >> 16) & 0xFF) * $keep + 255 * $alpha);
                    $green = (int) round((($rgb >> 8) & 0xFF) * $keep);
                    $blue = (int) round(($rgb & 0xFF) * $keep);
                } else {
                    $red = ($rgb >> 16) & 0xFF;
                    $green = ($rgb >> 8) & 0xFF;
                    $blue = $rgb & 0xFF;
                }

                imagesetpixel($output, $x, $y, ($red << 16) | ($green << 8) | $blue);
                $index++;
            }
        }

        return $output;
    }

    /**
     * Peta kerusakan biner: piksel rusak putih, sisanya hitam.
     */
    public static function mask(GdImage $reference, string $xor): GdImage
    {
        $width = imagesx($reference);
        $height = imagesy($reference);

        if (strlen($xor) !== $width * $height) {
            throw new InvalidArgumentException('Peta kerusakan tidak sama dengan ukuran citra.');
        }

        $mask = imagecreatetruecolor($width, $height);
        $black = imagecolorallocate($mask, 11, 20, 30);
        $red = imagecolorallocate($mask, 230, 57, 70);
        imagefilledrectangle($mask, 0, 0, $width - 1, $height - 1, $black);

        $index = 0;
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                if ($xor[$index] === "\1") {
                    imagesetpixel($mask, $x, $y, $red);
                }
                $index++;
            }
        }

        return $mask;
    }
}

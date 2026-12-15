<?php

namespace App\Services\Document;

use App\Services\Image\Raster;
use App\Services\Image\Watermark;
use GdImage;
use InvalidArgumentException;
use RuntimeException;

/**
 * Pola logo yang dipakai sebagai watermark dokumen.
 *
 * Pola dibentuk dari logo yang sama dengan fitur citra (Otsu + tiling), lalu
 * dirender menjadi PNG RGBA yang seluruhnya transparan: nilai RGB tetap
 * menyimpan bit (hitam = 0, putih = 1), alpha 0 membuatnya tak terlihat.
 */
final class PatternImage
{
    /**
     * Hitung dimensi pola yang proporsional terhadap ukuran halaman.
     *
     * @return array{0: int, 1: int}
     */
    public static function dimensions(float $pageWidth, float $pageHeight, int $maxEdge): array
    {
        if ($pageWidth <= 0 || $pageHeight <= 0) {
            throw new InvalidArgumentException('Ukuran halaman harus positif.');
        }

        if ($maxEdge < 1) {
            throw new InvalidArgumentException('Batas sisi pola harus positif.');
        }

        $scale = $maxEdge / max($pageWidth, $pageHeight);

        return [
            max(1, (int) round($pageWidth * $scale)),
            max(1, (int) round($pageHeight * $scale)),
        ];
    }

    /**
     * Bentuk pola, render PNG transparan, dan hitung sidik jarinya.
     *
     * @return array{bits: string, png: string, hash: string}
     */
    public static function render(GdImage $logo, int $width, int $height): array
    {
        $bits = Watermark::pattern($logo, $width, $height);

        return [
            'bits' => $bits,
            'png' => self::pngFromBits($bits, $width, $height),
            'hash' => self::bitsHash($bits),
        ];
    }

    public static function bitsHash(string $bits): string
    {
        return hash('sha256', $bits);
    }

    /**
     * Sidik jari logo (8 byte pertama SHA-256) untuk mengikat payload dan
     * penanda teks pada logo yang dipakai.
     */
    public static function logoFingerprint(string $logoBytes): string
    {
        return substr(hash('sha256', $logoBytes), 0, 16);
    }

    /**
     * Ekstrak bit dari PNG pola. Nilai merah > 127 dianggap bit 1.
     *
     * @return array{width: int, height: int, bits: string}
     */
    public static function bitsFromPng(string $png): array
    {
        $image = @imagecreatefromstring($png);

        if ($image === false) {
            throw new InvalidArgumentException('PNG pola tidak dapat dibaca.');
        }

        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $bits = str_repeat("\0", $width * $height);
        $index = 0;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $red = (imagecolorat($image, $x, $y) >> 16) & 0xFF;

                if ($red > 127) {
                    $bits[$index] = "\1";
                }

                $index++;
            }
        }

        imagedestroy($image);

        return ['width' => $width, 'height' => $height, 'bits' => $bits];
    }

    /**
     * Encode bit pola menjadi PNG transparan (RGBA, alpha 127).
     */
    public static function pngFromBits(string $bits, int $width, int $height): string
    {
        if ($width < 1 || $height < 1) {
            throw new InvalidArgumentException('Dimensi pola harus positif.');
        }

        if (strlen($bits) !== $width * $height) {
            throw new InvalidArgumentException('Ukuran bit pola tidak sama dengan dimensi.');
        }

        $image = imagecreatetruecolor($width, $height);

        if ($image === false) {
            throw new RuntimeException('Gagal membuat kanvas pola watermark.');
        }

        imagealphablending($image, false);
        imagesavealpha($image, true);

        $transparent = imagecolorallocatealpha($image, 0, 0, 0, 127);

        if ($transparent === false) {
            imagedestroy($image);

            throw new RuntimeException('Gagal menyiapkan warna transparan.');
        }

        imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, $transparent);

        // RGBA dengan alpha 127: terlihat transparan, tetapi RGB tetap menyimpan bit.
        $white = (255 << 16) | (255 << 8) | 255 | (127 << 24);
        $index = 0;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                if ($bits[$index] === "\1") {
                    imagesetpixel($image, $x, $y, $white);
                }

                $index++;
            }
        }

        $png = Raster::toPng($image, 9);
        imagedestroy($image);

        return $png;
    }
}

<?php

namespace App\Services\Image;

use GdImage;
use InvalidArgumentException;
use RuntimeException;

/**
 * Pembungkus tipis di atas GD: memuat citra menjadi kanvas RGB truecolor,
 * menormalkan transparansi, menyimpan PNG lossless, dan mengubah ukuran.
 *
 * Seluruh pipeline watermarking bekerja pada kanvas RGB opaque agar indeks
 * bit LSB selalu 1:1 dengan piksel (tanpa kanal alpha tambahan).
 */
final class Raster
{
    /** Ekstensi yang diterima sesuai PRD (FR-01.1). */
    public const ALLOWED_EXTENSIONS = ['png', 'jpg', 'jpeg', 'bmp', 'webp'];

    public const MAX_BYTES = 12 * 1024 * 1024;

    /**
     * Muat berkas citra apa pun yang dikenali GD menjadi kanvas RGB opaque.
     */
    public static function load(string $path): GdImage
    {
        if (! is_file($path) || filesize($path) === 0) {
            throw new InvalidArgumentException('Berkas citra tidak ditemukan atau kosong.');
        }

        $bytes = file_get_contents($path);
        $image = @imagecreatefromstring($bytes);

        if ($image === false) {
            throw new InvalidArgumentException('Berkas tidak dapat dibaca sebagai citra. Gunakan PNG, JPG, BMP, atau WebP.');
        }

        return self::normalize($image);
    }

    /**
     * Ratakan citra (termasuk palet & alpha) ke kanvas RGB putih.
     */
    public static function normalize(GdImage $image): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);

        $canvas = imagecreatetruecolor($width, $height);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefilledrectangle($canvas, 0, 0, $width - 1, $height - 1, $white);
        imagealphablending($canvas, true);
        imagecopy($canvas, $image, 0, 0, 0, 0, $width, $height);

        if ($canvas !== $image) {
            imagedestroy($image);
        }

        return $canvas;
    }

    /**
     * Salinan truecolor tanpa merusak citra sumber (penting untuk PNG palet
     * yang `imagecolorat`-nya mengembalikan indeks, bukan RGB).
     */
    public static function truecolorCopy(GdImage $image): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);

        $copy = imagecreatetruecolor($width, $height);
        $white = imagecolorallocate($copy, 255, 255, 255);
        imagefilledrectangle($copy, 0, 0, $width - 1, $height - 1, $white);
        imagecopy($copy, $image, 0, 0, 0, 0, $width, $height);

        return $copy;
    }

    /**
     * Tolak citra yang melampaui anggaran piksel.
     *
     * Citra yang sudah ber-watermark tidak boleh diperkecil karena penskalaan
     * merusak bit LSB, sehingga ukurannya dibatasi sejak awal.
     */
    public static function guardPixelBudget(GdImage $image, int $maxPixels): void
    {
        if ($maxPixels <= 0) {
            return;
        }

        $width = imagesx($image);
        $height = imagesy($image);

        if ($width * $height > $maxPixels) {
            throw new InvalidArgumentException(sprintf(
                'Citra %d × %d piksel terlalu besar. Maksimal %s piksel agar bit watermark tidak berubah karena penskalaan.',
                $width,
                $height,
                number_format($maxPixels, 0, ',', '.'),
            ));
        }
    }

    /**
     * Perkecil citra bila sisi terpanjang melebihi batas pemrosesan.
     */
    public static function scaleToFit(GdImage $image, int $maxEdge): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $longest = max($width, $height);

        if ($maxEdge <= 0 || $longest <= $maxEdge) {
            return $image;
        }

        $ratio = $maxEdge / $longest;
        $targetWidth = max(1, (int) round($width * $ratio));
        $targetHeight = max(1, (int) round($height * $ratio));

        $scaled = imagecreatetruecolor($targetWidth, $targetHeight);
        imagealphablending($scaled, false);
        imagecopyresampled($scaled, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
        imagedestroy($image);

        return $scaled;
    }

    /**
     * Encode kanvas menjadi PNG lossless (PRD NFR-3).
     */
    public static function toPng(GdImage $image, int $compression = 6): string
    {
        ob_start();
        imagepng($image, null, $compression);

        $bytes = ob_get_clean();

        if ($bytes === false || $bytes === '') {
            throw new RuntimeException('Gagal meng-encode citra menjadi PNG.');
        }

        return $bytes;
    }

    /**
     * Muat kanvas dari string PNG di memori.
     */
    public static function fromPng(string $bytes): GdImage
    {
        $image = @imagecreatefromstring($bytes);

        if ($image === false) {
            throw new RuntimeException('Data PNG tidak valid.');
        }

        return self::normalize($image);
    }

    /**
     * Salinan independen supaya operasi serangan tidak memutasi citra asal.
     */
    public static function copy(GdImage $image): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $copy = imagecreatetruecolor($width, $height);
        imagecopy($copy, $image, 0, 0, 0, 0, $width, $height);

        return $copy;
    }

    /**
     * Intensitas grayscale memakai bobot luma yang sama dengan PIL "L".
     */
    public static function luma(int $rgb): int
    {
        $r = ($rgb >> 16) & 0xFF;
        $g = ($rgb >> 8) & 0xFF;
        $b = $rgb & 0xFF;

        return (int) round(($r * 299 + $g * 587 + $b * 114) / 1000);
    }
}

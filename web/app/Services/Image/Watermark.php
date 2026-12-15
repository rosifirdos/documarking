<?php

namespace App\Services\Image;

use GdImage;
use InvalidArgumentException;

/**
 * Watermark biner fragile: pola logo di-tiling lalu disisipkan ke bit LSB
 * kanal merah. Satu piksel menyimpan tepat satu bit sehingga peta kerusakan
 * (tamper map) presisi per piksel.
 *
 * Pola direpresentasikan sebagai string biner (1 byte per piksel, nilai
 * "\0"/"\1") agar hemat memori dibanding array PHP bersarang.
 */
final class Watermark
{
    /** Satu tile = 1/4 sisi terpendek citra target. */
    public const TILE_DIVISOR = 4;

    public const MIN_TILE_SIZE = 8;

    /**
     * Binarisasi logo (Otsu), resize proporsional, lalu tiling hingga (w × h).
     */
    public static function pattern(GdImage $logo, int $width, int $height): string
    {
        if ($width <= 0 || $height <= 0) {
            throw new InvalidArgumentException('Dimensi citra target harus positif.');
        }

        // Pastikan pembacaan warna memakai RGB, bukan indeks palet.
        $logo = Raster::truecolorCopy($logo);

        $logoWidth = imagesx($logo);
        $logoHeight = imagesy($logo);

        if ($logoWidth === 0 || $logoHeight === 0) {
            throw new InvalidArgumentException('Logo watermark kosong.');
        }

        $threshold = Otsu::threshold(self::histogram($logo, $logoWidth, $logoHeight));

        $tileSize = max(self::MIN_TILE_SIZE, intdiv(min($width, $height), self::TILE_DIVISOR));
        $scale = min($tileSize / $logoHeight, $tileSize / $logoWidth);
        $innerHeight = max(1, min($tileSize, (int) round($logoHeight * $scale)));
        $innerWidth = max(1, min($tileSize, (int) round($logoWidth * $scale)));

        // Resize nearest-neighbour: bit logo dipetakan apa adanya tanpa blur.
        $inner = str_repeat("\0", $innerWidth * $innerHeight);
        for ($y = 0; $y < $innerHeight; $y++) {
            $sourceY = intdiv($y * $logoHeight, $innerHeight);
            $rowOffset = $y * $innerWidth;
            for ($x = 0; $x < $innerWidth; $x++) {
                $sourceX = intdiv($x * $logoWidth, $innerWidth);
                $luma = Raster::luma(imagecolorat($logo, $sourceX, $sourceY));
                if ($luma > $threshold) {
                    $inner[$rowOffset + $x] = "\1";
                }
            }
        }

        // Tempel logo ke tengah tile persegi; sisa area = bit 0 (hitam).
        $tile = str_repeat("\0", $tileSize * $tileSize);
        $top = intdiv($tileSize - $innerHeight, 2);
        $left = intdiv($tileSize - $innerWidth, 2);
        for ($y = 0; $y < $innerHeight; $y++) {
            $destination = ($top + $y) * $tileSize + $left;
            $source = $y * $innerWidth;
            for ($x = 0; $x < $innerWidth; $x++) {
                $tile[$destination + $x] = $inner[$source + $x];
            }
        }

        // Tiling horizontal per baris: ulang baris tile lalu potong selebar citra.
        $tileRows = [];
        for ($row = 0; $row < $tileSize; $row++) {
            $tileRows[$row] = substr($tile, $row * $tileSize, $tileSize);
        }

        $repeats = intdiv($width, $tileSize) + 1;
        $pattern = '';
        for ($y = 0; $y < $height; $y++) {
            $tileRow = $tileRows[$y % $tileSize];
            $pattern .= substr(str_repeat($tileRow, $repeats), 0, $width);
        }

        return $pattern;
    }

    /**
     * Sisipkan pola ke LSB kanal R: R' = (R & 0xFE) | bit.
     */
    public static function embed(GdImage $image, string $pattern): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);

        if (strlen($pattern) !== $width * $height) {
            throw new InvalidArgumentException('Ukuran pola watermark tidak sama dengan ukuran citra.');
        }

        $output = imagecreatetruecolor($width, $height);
        $index = 0;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($image, $x, $y);
                $red = (($rgb >> 16) & 0xFF) & 0xFE;
                if ($pattern[$index] === "\1") {
                    $red |= 1;
                }
                $green = ($rgb >> 8) & 0xFF;
                $blue = $rgb & 0xFF;

                imagesetpixel($output, $x, $y, ($red << 16) | ($green << 8) | $blue);
                $index++;
            }
        }

        return $output;
    }

    /**
     * Ekstrak LSB kanal R menjadi string biner seukuran citra.
     */
    public static function extract(GdImage $image): string
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $bits = str_repeat("\0", $width * $height);

        $index = 0;
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                if ((imagecolorat($image, $x, $y) >> 16) & 1) {
                    $bits[$index] = "\1";
                }
                $index++;
            }
        }

        return $bits;
    }

    /**
     * Visualisasikan pola biner sebagai citra hitam-putih (putih = bit 1).
     */
    public static function renderPattern(string $pattern, int $width, int $height): GdImage
    {
        $image = imagecreatetruecolor($width, $height);
        $black = imagecolorallocate($image, 0, 0, 0);
        $white = imagecolorallocate($image, 255, 255, 255);
        imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, $black);

        $index = 0;
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                if ($pattern[$index] === "\1") {
                    imagesetpixel($image, $x, $y, $white);
                }
                $index++;
            }
        }

        return $image;
    }

    /**
     * @return array<int, int>
     */
    private static function histogram(GdImage $image, int $width, int $height): array
    {
        $histogram = array_fill(0, 256, 0);

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $histogram[Raster::luma(imagecolorat($image, $x, $y))]++;
            }
        }

        return $histogram;
    }
}

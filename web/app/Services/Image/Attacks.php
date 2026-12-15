<?php

namespace App\Services\Image;

use GdImage;
use InvalidArgumentException;

/**
 * Simulator manipulasi citra (FR-03.1): deletion, insertion,
 * brightness/contrast, dan noise salt-and-pepper / Gaussian.
 */
final class Attacks
{
    public const KINDS = ['deletion', 'insertion', 'brightness', 'noise'];

    public const BRIGHTNESS_DEFAULT_ALPHA = 1.5;

    public const BRIGHTNESS_DEFAULT_BETA = 25.0;

    /**
     * Dispatcher serangan.
     *
     * @param  array<string, mixed>  $params
     */
    public static function apply(GdImage $image, string $kind, array $params = []): GdImage
    {
        return match ($kind) {
            'deletion' => self::deletion(
                $image,
                $params['box'] ?? null,
                self::color($params['color'] ?? [0, 0, 0]),
            ),
            'insertion' => self::insertion(
                $image,
                $params['box'] ?? null,
                (string) ($params['text'] ?? 'INSERTED'),
                self::color($params['color'] ?? [220, 40, 40]),
                self::color($params['text_color'] ?? [255, 255, 255]),
            ),
            'brightness' => self::brightness(
                $image,
                (float) ($params['alpha'] ?? self::BRIGHTNESS_DEFAULT_ALPHA),
                (float) ($params['beta'] ?? self::BRIGHTNESS_DEFAULT_BETA),
            ),
            'noise' => self::noise(
                $image,
                (string) ($params['mode'] ?? 'salt_pepper'),
                (float) ($params['amount'] ?? 0.05),
                isset($params['sigma']) ? (float) $params['sigma'] : null,
                isset($params['seed']) ? (int) $params['seed'] : null,
            ),
            default => throw new InvalidArgumentException("Jenis serangan tidak dikenal: {$kind}."),
        };
    }

    /**
     * Tutup area persegi dengan warna solid.
     *
     * @param  array{0: int, 1: int, 2: int, 3: int}|null  $box  [x, y, w, h]
     * @param  array{0: int, 1: int, 2: int}  $rgb
     */
    public static function deletion(GdImage $image, ?array $box, array $rgb): GdImage
    {
        $output = Raster::copy($image);
        [$x1, $y1, $x2, $y2] = self::resolveBox(imagesx($output), imagesy($output), $box);

        if ($x2 > $x1 && $y2 > $y1) {
            $color = imagecolorallocate($output, $rgb[0], $rgb[1], $rgb[2]);
            imagefilledrectangle($output, $x1, $y1, $x2 - 1, $y2 - 1, $color);
        }

        return $output;
    }

    /**
     * Tempel kotak berlabel sebagai objek baru.
     *
     * @param  array{0: int, 1: int, 2: int, 3: int}|null  $box
     * @param  array{0: int, 1: int, 2: int}  $rgb
     * @param  array{0: int, 1: int, 2: int}  $textRgb
     */
    public static function insertion(GdImage $image, ?array $box, string $text, array $rgb, array $textRgb): GdImage
    {
        $output = Raster::copy($image);
        [$x1, $y1, $x2, $y2] = self::resolveBox(imagesx($output), imagesy($output), $box);

        $boxWidth = $x2 - $x1;
        $boxHeight = $y2 - $y1;

        if ($boxWidth <= 0 || $boxHeight <= 0) {
            return $output;
        }

        $fill = imagecolorallocate($output, $rgb[0], $rgb[1], $rgb[2]);
        imagefilledrectangle($output, $x1, $y1, $x2 - 1, $y2 - 1, $fill);

        if ($text !== '') {
            $font = 5;
            $textWidth = imagefontwidth($font) * strlen($text);
            $textHeight = imagefontheight($font);
            $textX = max($x1 + 2, $x1 + intdiv($boxWidth - $textWidth, 2));
            $textY = max($y1 + 2, $y1 + intdiv($boxHeight - $textHeight, 2));
            $ink = imagecolorallocate($output, $textRgb[0], $textRgb[1], $textRgb[2]);
            imagestring($output, $font, $textX, $textY, $text, $ink);
        }

        return $output;
    }

    /**
     * Ubah kontras (alpha) dan kecerahan (beta) seluruh piksel.
     */
    public static function brightness(GdImage $image, float $alpha, float $beta): GdImage
    {
        if (! is_finite($alpha) || ! is_finite($beta) || $alpha < 0) {
            throw new InvalidArgumentException('Parameter kecerahan tidak valid.');
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $output = imagecreatetruecolor($width, $height);

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($image, $x, $y);
                $red = self::clamp((int) round($alpha * (($rgb >> 16) & 0xFF) + $beta));
                $green = self::clamp((int) round($alpha * (($rgb >> 8) & 0xFF) + $beta));
                $blue = self::clamp((int) round($alpha * ($rgb & 0xFF) + $beta));

                imagesetpixel($output, $x, $y, ($red << 16) | ($green << 8) | $blue);
            }
        }

        return $output;
    }

    /**
     * Tambahkan noise salt-and-pepper atau Gaussian.
     */
    public static function noise(GdImage $image, string $mode, float $amount, ?float $sigma = null, ?int $seed = null): GdImage
    {
        if ($amount < 0.0 || $amount > 1.0) {
            throw new InvalidArgumentException('Intensitas noise harus di rentang 0–1.');
        }

        $mode = strtolower(trim($mode));

        if (! in_array($mode, ['salt_pepper', 'gaussian'], true)) {
            throw new InvalidArgumentException("Mode noise tidak dikenal: {$mode}.");
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $output = Raster::copy($image);

        if ($seed !== null) {
            mt_srand($seed);
        }

        if ($mode === 'salt_pepper') {
            if ($amount === 0.0) {
                return $output;
            }

            $threshold = (int) round($amount * 10000);
            $white = imagecolorallocate($output, 255, 255, 255);
            $black = imagecolorallocate($output, 0, 0, 0);

            for ($y = 0; $y < $height; $y++) {
                for ($x = 0; $x < $width; $x++) {
                    if (mt_rand(1, 10000) > $threshold) {
                        continue;
                    }
                    imagesetpixel($output, $x, $y, mt_rand(0, 1) === 1 ? $white : $black);
                }
            }

            return $output;
        }

        $stdDev = $sigma ?? ($amount === 0.0 ? 0.0 : max(1.0, $amount * 255.0));

        if ($stdDev <= 0.0) {
            return $output;
        }

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($output, $x, $y);
                $red = self::clamp((int) round((($rgb >> 16) & 0xFF) + self::gaussian($stdDev)));
                $green = self::clamp((int) round((($rgb >> 8) & 0xFF) + self::gaussian($stdDev)));
                $blue = self::clamp((int) round(($rgb & 0xFF) + self::gaussian($stdDev)));

                imagesetpixel($output, $x, $y, ($red << 16) | ($green << 8) | $blue);
            }
        }

        return $output;
    }

    /**
     * Area tengah seperempat citra bila box tidak diberikan.
     *
     * @param  array{0: int, 1: int, 2: int, 3: int}|null  $box
     * @return array{0: int, 1: int, 2: int, 3: int}
     */
    public static function resolveBox(int $width, int $height, ?array $box): array
    {
        if ($box === null) {
            $x = intdiv($width, 4);
            $y = intdiv($height, 4);
            $w = max(1, intdiv($width, 2));
            $h = max(1, intdiv($height, 2));
        } else {
            [$x, $y, $w, $h] = array_map('intval', $box);

            if ($w < 0 || $h < 0) {
                throw new InvalidArgumentException('Lebar dan tinggi area tidak boleh negatif.');
            }
        }

        $x1 = max(0, min($width, $x));
        $y1 = max(0, min($height, $y));
        $x2 = max($x1, min($width, $x + $w));
        $y2 = max($y1, min($height, $y + $h));

        return [$x1, $y1, $x2, $y2];
    }

    /**
     * @param  array{0: int, 1: int, 2: int}  $rgb
     * @return array{0: int, 1: int, 2: int}
     */
    private static function color(array $rgb): array
    {
        $values = array_values(array_map('intval', $rgb));

        if (count($values) !== 3 || min($values) < 0 || max($values) > 255) {
            throw new InvalidArgumentException('Warna harus berupa tiga nilai RGB 0–255.');
        }

        return [$values[0], $values[1], $values[2]];
    }

    private static function clamp(int $value): int
    {
        return max(0, min(255, $value));
    }

    /** Box–Muller untuk noise Gaussian. */
    private static function gaussian(float $stdDev): float
    {
        $u1 = max(1e-9, mt_rand() / mt_getrandmax());
        $u2 = mt_rand() / mt_getrandmax();

        return sqrt(-2.0 * log($u1)) * cos(2.0 * M_PI * $u2) * $stdDev;
    }
}

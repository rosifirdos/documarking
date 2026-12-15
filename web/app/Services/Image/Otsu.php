<?php

namespace App\Services\Image;

/**
 * Ambang Otsu: memilih nilai intensitas yang memaksimalkan varians
 * antar-kelas (foreground vs background) dari histogram grayscale.
 */
final class Otsu
{
    /**
     * @param  array<int, int>  $histogram  256 bin intensitas 0–255
     */
    public static function threshold(array $histogram): int
    {
        $total = array_sum($histogram);

        if ($total === 0) {
            return 127;
        }

        $sumAll = 0;
        for ($i = 0; $i < 256; $i++) {
            $sumAll += $i * $histogram[$i];
        }

        $weightBackground = 0;
        $sumBackground = 0;
        $bestVariance = -1.0;
        $bestThreshold = 127;

        for ($t = 0; $t < 256; $t++) {
            $weightBackground += $histogram[$t];

            if ($weightBackground === 0) {
                continue;
            }

            $weightForeground = $total - $weightBackground;

            if ($weightForeground === 0) {
                break;
            }

            $sumBackground += $t * $histogram[$t];

            $meanBackground = $sumBackground / $weightBackground;
            $meanForeground = ($sumAll - $sumBackground) / $weightForeground;
            $delta = $meanBackground - $meanForeground;
            $variance = $weightBackground * $weightForeground * $delta * $delta;

            if ($variance > $bestVariance) {
                $bestVariance = $variance;
                $bestThreshold = $t;
            }
        }

        return $bestThreshold;
    }
}

<?php

namespace App\Services\Document\ZeroWidth;

use InvalidArgumentException;

/**
 * Codec penanda teks zero-width.
 *
 * Bit dipetakan ke karakter tak terlihat yang tidak dirender sebagai glyph
 * dan tetap terbawa saat disalin dari Microsoft Word: U+2060 (word joiner) = 0,
 * U+034F (combining grapheme joiner) = 1. Word merender U+2063 sebagai glyph
 * kotak dan membuang U+200B/U+200C saat disalin, tetapi ketiganya tetap dibaca
 * untuk kompatibilitas dokumen yang sudah terbit. Payload dibungkus frame
 * dengan penanda sinkronisasi dan CRC16, lalu frame diulang sepanjang teks
 * sehingga potongan teks tetap dapat didekode.
 */
final class ZeroWidthCodec
{
    public const SYNC = 0xD3A5;

    public const VERSION = 1;

    public const FRAME_BITS = 16 + 4 + 8 + (ZeroWidthPayload::BYTES * 8) + 16;

    private const ZERO_CHAR = "\u{2060}";

    private const ONE_CHAR = "\u{034F}";

    /** @var list<string> pembawa bit 1 dari versi lama */
    private const LEGACY_ONE_CHARS = ["\u{2063}", "\u{200C}"];

    private const ZERO_WIDTH_PATTERN = '/[\x{200B}\x{200C}\x{2060}\x{2063}\x{034F}]/u';

    private const STRIP_PATTERN = '/[\x{200B}\x{200C}\x{200D}\x{2060}\x{2063}\x{034F}]/u';

    public static function frame(ZeroWidthPayload $payload): string
    {
        $bytes = $payload->toBytes();

        return self::intBits(self::SYNC, 16)
            .self::intBits(self::VERSION, 4)
            .self::intBits(strlen($bytes), 8)
            .self::bytesToBits($bytes)
            .self::intBits(self::crc16($bytes), 16);
    }

    public static function charFor(string $bit): string
    {
        return $bit === '1' ? self::ONE_CHAR : self::ZERO_CHAR;
    }

    /**
     * Hapus seluruh karakter zero-width dari teks.
     */
    public static function strip(string $text): string
    {
        $stripped = preg_replace(self::STRIP_PATTERN, '', $text);

        return $stripped === null ? $text : $stripped;
    }

    /**
     * Ambil seluruh karakter zero-width dari teks dan susun ulang menjadi bit.
     */
    public static function extractBits(string $text): string
    {
        if (preg_match_all(self::ZERO_WIDTH_PATTERN, $text, $matches) < 1) {
            return '';
        }

        $bits = '';

        foreach ($matches[0] as $character) {
            $bits .= in_array($character, self::LEGACY_ONE_CHARS, true) || $character === self::ONE_CHAR
                ? '1'
                : '0';
        }

        return $bits;
    }

    /**
     * Dekode teks yang membawa penanda. Frame sah divoting per byte untuk
     * meredam kerusakan lokal.
     */
    public static function decode(string $text): ?ZeroWidthPayload
    {
        return self::decodeBits(self::extractBits($text));
    }

    /**
     * Dekode rangkaian bit mentah hasil ekstraksi.
     */
    public static function decodeBits(string $bits): ?ZeroWidthPayload
    {
        $length = strlen($bits);
        $frames = [];

        for ($position = 0; $position + self::FRAME_BITS <= $length; $position++) {
            if (substr($bits, $position, 16) !== self::intBits(self::SYNC, 16)) {
                continue;
            }

            $version = (int) bindec(substr($bits, $position + 16, 4));

            if ($version !== self::VERSION) {
                continue;
            }

            $payloadLength = (int) bindec(substr($bits, $position + 20, 8));

            if ($payloadLength !== ZeroWidthPayload::BYTES) {
                continue;
            }

            $payloadStart = $position + 28;
            $payloadBits = substr($bits, $payloadStart, $payloadLength * 8);
            $crc = (int) bindec(substr($bits, $payloadStart + $payloadLength * 8, 16));

            if (strlen($payloadBits) !== $payloadLength * 8) {
                continue;
            }

            $bytes = self::bitsToBytes($payloadBits);

            if (self::crc16($bytes) !== $crc) {
                continue;
            }

            $frames[] = $bytes;
            $position += self::FRAME_BITS - 1;
        }

        if ($frames === []) {
            return null;
        }

        try {
            return ZeroWidthPayload::fromBytes(self::majority($frames));
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    public static function crc16(string $bytes): int
    {
        $crc = 0xFFFF;

        for ($index = 0; $index < strlen($bytes); $index++) {
            $crc ^= ord($bytes[$index]) << 8;

            for ($bit = 0; $bit < 8; $bit++) {
                $crc = ($crc & 0x8000) !== 0
                    ? (($crc << 1) ^ 0x1021)
                    : ($crc << 1);

                $crc &= 0xFFFF;
            }
        }

        return $crc;
    }

    private static function intBits(int $value, int $length): string
    {
        return str_pad(decbin($value), $length, '0', STR_PAD_LEFT);
    }

    private static function bytesToBits(string $bytes): string
    {
        $bits = '';

        for ($index = 0; $index < strlen($bytes); $index++) {
            $bits .= self::intBits(ord($bytes[$index]), 8);
        }

        return $bits;
    }

    private static function bitsToBytes(string $bits): string
    {
        $bytes = '';

        for ($offset = 0; $offset < strlen($bits); $offset += 8) {
            $bytes .= chr((int) bindec(substr($bits, $offset, 8)));
        }

        return $bytes;
    }

    /**
     * @param  list<string>  $frames
     */
    private static function majority(array $frames): string
    {
        $length = strlen($frames[0]);
        $result = '';

        for ($index = 0; $index < $length; $index++) {
            $counts = [];

            foreach ($frames as $frame) {
                $byte = $frame[$index];
                $counts[$byte] = ($counts[$byte] ?? 0) + 1;
            }

            arsort($counts);
            $result .= (string) array_key_first($counts);
        }

        return $result;
    }
}

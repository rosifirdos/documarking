<?php

namespace App\Services\Document;

use InvalidArgumentException;

/**
 * ID dokumen publik yang dipakai pada payload pola, registry, dan penanda
 * teks. Memakai alfabet Crockford base32 tanpa huruf ambigu (I, L, O, U).
 */
final class DocumentId
{
    public const PREFIX = 'VM-';

    public const BODY_LENGTH = 8;

    private const ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    public static function generate(): string
    {
        $body = '';

        for ($index = 0; $index < self::BODY_LENGTH; $index++) {
            $body .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return self::PREFIX.$body;
    }

    public static function isValid(string $docId): bool
    {
        return preg_match('/^VM-[0-9A-HJKMNP-TV-Z]{8}$/', $docId) === 1;
    }

    public static function assertValid(string $docId): void
    {
        if (! self::isValid($docId)) {
            throw new InvalidArgumentException('ID dokumen tidak valid.');
        }
    }
}

<?php

namespace App\Services\Document\ZeroWidth;

use App\Services\Document\DocumentId;
use App\Services\Document\PatternPayload;
use InvalidArgumentException;

/**
 * Payload ringkas yang dibawa penanda teks zero-width.
 *
 * 22 byte: docId (8), hash penerima (6), waktu terbit dalam menit (4), dan
 * sidik jari logo (4). Nama penerima lengkap tetap berada di registry.
 */
final class ZeroWidthPayload
{
    public const BYTES = 22;

    private const DOC_ID_LENGTH = 8;

    public readonly string $docId;

    public readonly ?string $recipient;

    public readonly string $recipientHash;

    public readonly string $issuedAt;

    public readonly string $logoFingerprint;

    public function __construct(
        string $docId,
        ?string $recipient,
        string $issuedAt,
        string $logoFingerprint,
        ?string $recipientHash = null,
    ) {
        DocumentId::assertValid($docId);

        if (preg_match('/^[a-f0-9]{8}$/', $logoFingerprint) !== 1) {
            throw new InvalidArgumentException('Sidik jari logo untuk penanda teks tidak valid.');
        }

        if ($recipientHash !== null && preg_match('/^[a-f0-9]{12}$/', $recipientHash) !== 1) {
            throw new InvalidArgumentException('Hash penerima untuk penanda teks tidak valid.');
        }

        $timestamp = strtotime($issuedAt);

        if ($timestamp === false) {
            throw new InvalidArgumentException('Waktu terbit penanda teks tidak valid.');
        }

        $this->docId = $docId;
        $this->recipient = $recipient === null || trim($recipient) === '' ? null : trim($recipient);
        $this->recipientHash = $recipientHash ?? self::hashRecipient($this->recipient);
        $this->issuedAt = $issuedAt;
        $this->logoFingerprint = $logoFingerprint;
    }

    public static function fromPatternPayload(PatternPayload $payload): self
    {
        return new self(
            $payload->docId,
            $payload->recipient,
            $payload->issuedAt,
            substr($payload->logoHash, 0, 8),
        );
    }

    public function toBytes(): string
    {
        $body = substr($this->docId, strlen(DocumentId::PREFIX));

        return $body
            .hex2bin($this->recipientHash)
            .pack('N', intdiv((int) strtotime($this->issuedAt), 60))
            .hex2bin($this->logoFingerprint);
    }

    public static function fromBytes(string $bytes): self
    {
        if (strlen($bytes) !== self::BYTES) {
            throw new InvalidArgumentException('Payload penanda teks memiliki ukuran yang salah.');
        }

        $body = substr($bytes, 0, self::DOC_ID_LENGTH);
        $minutes = unpack('N', substr($bytes, 14, 4));

        return new self(
            DocumentId::PREFIX.$body,
            null,
            gmdate('Y-m-d\TH:i:s\Z', (int) $minutes[1] * 60),
            bin2hex(substr($bytes, 18, 4)),
            bin2hex(substr($bytes, 8, 6)),
        );
    }

    public static function hashRecipient(?string $recipient): string
    {
        if ($recipient === null || trim($recipient) === '') {
            return str_repeat('0', 12);
        }

        return substr(hash('sha256', mb_strtolower(trim($recipient))), 0, 12);
    }
}

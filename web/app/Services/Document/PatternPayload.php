<?php

namespace App\Services\Document;

use InvalidArgumentException;
use JsonException;

/**
 * Payload referensi pola watermark yang disisipkan ke dokumen.
 *
 * Berisi identitas dokumen, dimensi pola, sidik jari pola & logo, serta data
 * penerbitan. Payload yang sama dipakai verifikasi untuk membentuk ulang pola
 * dari logo lalu menghitung BER.
 */
final class PatternPayload
{
    public const VERSION = 1;

    private const MAX_TEXT_LENGTH = 200;

    public readonly string $docId;

    public readonly int $width;

    public readonly int $height;

    public readonly string $bitsHash;

    public readonly string $logoHash;

    public readonly string $issuedAt;

    public readonly ?string $owner;

    public readonly ?string $recipient;

    public function __construct(
        string $docId,
        int $width,
        int $height,
        string $bitsHash,
        string $logoHash,
        string $issuedAt,
        ?string $owner = null,
        ?string $recipient = null,
    ) {
        DocumentId::assertValid($docId);

        if ($width < 1 || $height < 1) {
            throw new InvalidArgumentException('Dimensi pola watermark harus positif.');
        }

        if (preg_match('/^[a-f0-9]{64}$/', $bitsHash) !== 1) {
            throw new InvalidArgumentException('Sidik jari pola watermark tidak valid.');
        }

        if (preg_match('/^[a-f0-9]{16}$/', $logoHash) !== 1) {
            throw new InvalidArgumentException('Sidik jari logo tidak valid.');
        }

        $issuedAt = trim($issuedAt);

        if ($issuedAt === '') {
            throw new InvalidArgumentException('Waktu penerbitan wajib diisi.');
        }

        $this->docId = $docId;
        $this->width = $width;
        $this->height = $height;
        $this->bitsHash = $bitsHash;
        $this->logoHash = $logoHash;
        $this->issuedAt = $issuedAt;
        $this->owner = self::normalizeText($owner, 'Nama pemilik');
        $this->recipient = self::normalizeText($recipient, 'Nama penerima');
    }

    /**
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        $data = [
            'v' => self::VERSION,
            'id' => $this->docId,
            'w' => $this->width,
            'h' => $this->height,
            'bits' => $this->bitsHash,
            'logo' => $this->logoHash,
            'iat' => $this->issuedAt,
        ];

        if ($this->owner !== null) {
            $data['own'] = $this->owner;
        }

        if ($this->recipient !== null) {
            $data['rcpt'] = $this->recipient;
        }

        return $data;
    }

    public function toJson(): string
    {
        return json_encode(
            $this->toArray(),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $version = $data['v'] ?? null;

        if (! is_int($version) && ! (is_string($version) && ctype_digit($version))) {
            throw new InvalidArgumentException('Versi payload pola tidak dikenali.');
        }

        if ((int) $version !== self::VERSION) {
            throw new InvalidArgumentException('Versi payload pola tidak didukung.');
        }

        return new self(
            self::stringValue($data, 'id'),
            self::intValue($data, 'w'),
            self::intValue($data, 'h'),
            self::stringValue($data, 'bits'),
            self::stringValue($data, 'logo'),
            self::stringValue($data, 'iat'),
            self::nullableString($data, 'own'),
            self::nullableString($data, 'rcpt'),
        );
    }

    public static function fromJson(string $json): self
    {
        try {
            $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new InvalidArgumentException('Payload pola bukan JSON yang valid.');
        }

        if (! is_array($decoded)) {
            throw new InvalidArgumentException('Payload pola harus berupa objek JSON.');
        }

        return self::fromArray($decoded);
    }

    /**
     * Bentuk ringkas untuk ditanam di dokumen: base64url(deflate(JSON)).
     */
    public function encode(): string
    {
        $compressed = gzdeflate($this->toJson(), 9);

        if ($compressed === false) {
            throw new InvalidArgumentException('Payload pola gagal dikompresi.');
        }

        return self::base64UrlEncode($compressed);
    }

    public static function decode(string $payload): self
    {
        $compressed = self::base64UrlDecode($payload);

        if ($compressed === null) {
            throw new InvalidArgumentException('Payload pola tidak dapat dibaca.');
        }

        $json = @gzinflate($compressed);

        if ($json === false) {
            throw new InvalidArgumentException('Payload pola rusak.');
        }

        return self::fromJson($json);
    }

    private static function normalizeText(?string $value, string $label): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        if ($trimmed === '') {
            return null;
        }

        if (mb_strlen($trimmed) > self::MAX_TEXT_LENGTH) {
            throw new InvalidArgumentException($label.' maksimal '.self::MAX_TEXT_LENGTH.' karakter.');
        }

        return $trimmed;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function stringValue(array $data, string $key): string
    {
        $value = $data[$key] ?? null;

        if (! is_string($value) || trim($value) === '') {
            throw new InvalidArgumentException('Payload pola kehilangan bagian "'.$key.'".');
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function nullableString(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;

        return is_string($value) ? $value : null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function intValue(array $data, string $key): int
    {
        $value = $data[$key] ?? null;

        if (! is_int($value) && ! (is_string($value) && ctype_digit($value))) {
            throw new InvalidArgumentException('Payload pola kehilangan bagian "'.$key.'".');
        }

        return (int) $value;
    }

    private static function base64UrlEncode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        $normalized = strtr($value, '-_', '+/');
        $remainder = strlen($normalized) % 4;

        if ($remainder > 0) {
            $normalized .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode($normalized, true);

        return $decoded === false ? null : $decoded;
    }
}

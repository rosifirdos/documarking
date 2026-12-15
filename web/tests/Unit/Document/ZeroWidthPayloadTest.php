<?php

namespace Tests\Unit\Document;

use App\Services\Document\PatternPayload;
use App\Services\Document\ZeroWidth\ZeroWidthPayload;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class ZeroWidthPayloadTest extends TestCase
{
    public function test_bytes_round_trip_preserves_identity(): void
    {
        $payload = $this->payload();
        $decoded = ZeroWidthPayload::fromBytes($payload->toBytes());

        $this->assertSame($payload->docId, $decoded->docId);
        $this->assertSame($payload->recipientHash, $decoded->recipientHash);
        $this->assertSame($payload->logoFingerprint, $decoded->logoFingerprint);
        $this->assertSame(
            intdiv((int) strtotime($payload->issuedAt), 60),
            intdiv((int) strtotime($decoded->issuedAt), 60),
        );
    }

    public function test_bytes_have_expected_size(): void
    {
        $this->assertSame(ZeroWidthPayload::BYTES, strlen($this->payload()->toBytes()));
    }

    public function test_can_be_built_from_pattern_payload(): void
    {
        $pattern = new PatternPayload(
            'VM-7F3K9Q2M',
            566,
            800,
            hash('sha256', 'pola'),
            substr(hash('sha256', 'logo'), 0, 16),
            '2026-12-15T10:00:00+07:00',
            'PT Contoh Nusantara',
            'Budi Santoso',
        );

        $payload = ZeroWidthPayload::fromPatternPayload($pattern);

        $this->assertSame('Budi Santoso', $payload->recipient);
        $this->assertSame(substr($pattern->logoHash, 0, 8), $payload->logoFingerprint);
        $this->assertSame(ZeroWidthPayload::hashRecipient('Budi Santoso'), $payload->recipientHash);
    }

    public function test_recipient_hash_is_stable_and_lowercase(): void
    {
        $this->assertSame(
            ZeroWidthPayload::hashRecipient('Budi Santoso'),
            ZeroWidthPayload::hashRecipient('  budi santoso '),
        );
    }

    public function test_missing_recipient_uses_zero_hash(): void
    {
        $this->assertSame(str_repeat('0', 12), ZeroWidthPayload::hashRecipient(null));
        $this->assertSame(str_repeat('0', 12), ZeroWidthPayload::hashRecipient('   '));
    }

    public function test_rejects_invalid_logo_fingerprint(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Sidik jari logo untuk penanda teks tidak valid.');

        new ZeroWidthPayload('VM-7F3K9Q2M', 'Budi', '2026-12-15T10:00:00+07:00', 'XYZ');
    }

    public function test_rejects_invalid_issued_at(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Waktu terbit penanda teks tidak valid.');

        new ZeroWidthPayload('VM-7F3K9Q2M', 'Budi', 'bukan-tanggal', 'a1b2c3d4');
    }

    public function test_rejects_bytes_with_wrong_size(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Payload penanda teks memiliki ukuran yang salah.');

        ZeroWidthPayload::fromBytes('pendek');
    }

    private function payload(): ZeroWidthPayload
    {
        return new ZeroWidthPayload(
            'VM-7F3K9Q2M',
            'Budi Santoso',
            '2026-12-15T10:00:00+07:00',
            'a1b2c3d4',
        );
    }
}

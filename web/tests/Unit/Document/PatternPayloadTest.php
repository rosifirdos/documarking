<?php

namespace Tests\Unit\Document;

use App\Services\Document\PatternPayload;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PatternPayloadTest extends TestCase
{
    public function test_round_trips_through_json_and_compact_encoding(): void
    {
        $payload = $this->payload();

        $this->assertSame($payload->docId, PatternPayload::fromJson($payload->toJson())->docId);
        $this->assertSame($payload->toArray(), PatternPayload::fromArray($payload->toArray())->toArray());

        $decoded = PatternPayload::decode($payload->encode());

        $this->assertSame($payload->toArray(), $decoded->toArray());
        $this->assertSame('PT Contoh Nusantara', $decoded->owner);
        $this->assertSame('Budi Santoso', $decoded->recipient);
    }

    public function test_omits_optional_fields_when_empty(): void
    {
        $payload = new PatternPayload(
            'VM-7F3K9Q2M',
            800,
            1131,
            hash('sha256', 'pola'),
            substr(hash('sha256', 'logo'), 0, 16),
            '2026-12-15T10:00:00+07:00',
        );

        $array = $payload->toArray();

        $this->assertArrayNotHasKey('own', $array);
        $this->assertArrayNotHasKey('rcpt', $array);
        $this->assertNull($payload->owner);
        $this->assertNull($payload->recipient);
    }

    public function test_rejects_invalid_doc_id(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('ID dokumen tidak valid.');

        new PatternPayload(
            'dokumen-1',
            800,
            1131,
            hash('sha256', 'pola'),
            substr(hash('sha256', 'logo'), 0, 16),
            '2026-12-15T10:00:00+07:00',
        );
    }

    public function test_rejects_invalid_hashes(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Sidik jari pola watermark tidak valid.');

        new PatternPayload(
            'VM-7F3K9Q2M',
            800,
            1131,
            'pendek',
            substr(hash('sha256', 'logo'), 0, 16),
            '2026-12-15T10:00:00+07:00',
        );
    }

    public function test_rejects_unsupported_version(): void
    {
        $data = $this->payload()->toArray();
        $data['v'] = 2;

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Versi payload pola tidak didukung.');

        PatternPayload::fromArray($data);
    }

    public function test_rejects_payload_without_doc_id(): void
    {
        $data = $this->payload()->toArray();
        unset($data['id']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Payload pola kehilangan bagian "id".');

        PatternPayload::fromArray($data);
    }

    public function test_rejects_corrupted_compact_payload(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PatternPayload::decode('bukan-payload');
    }

    public function test_rejects_owner_longer_than_limit(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Nama pemilik maksimal 200 karakter.');

        new PatternPayload(
            'VM-7F3K9Q2M',
            800,
            1131,
            hash('sha256', 'pola'),
            substr(hash('sha256', 'logo'), 0, 16),
            '2026-12-15T10:00:00+07:00',
            str_repeat('a', 201),
        );
    }

    private function payload(): PatternPayload
    {
        return new PatternPayload(
            'VM-7F3K9Q2M',
            800,
            1131,
            hash('sha256', 'pola-logo'),
            substr(hash('sha256', 'logo-upgris'), 0, 16),
            '2026-12-15T10:00:00+07:00',
            'PT Contoh Nusantara',
            'Budi Santoso',
        );
    }
}

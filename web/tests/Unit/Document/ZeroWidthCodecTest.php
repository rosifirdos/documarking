<?php

namespace Tests\Unit\Document;

use App\Services\Document\ZeroWidth\ZeroWidthCodec;
use App\Services\Document\ZeroWidth\ZeroWidthPayload;
use PHPUnit\Framework\TestCase;

class ZeroWidthCodecTest extends TestCase
{
    public function test_frame_has_expected_length(): void
    {
        $this->assertSame(ZeroWidthCodec::FRAME_BITS, strlen(ZeroWidthCodec::frame($this->payload())));
    }

    public function test_frame_decodes_back_to_payload(): void
    {
        $payload = $this->payload();
        $decoded = ZeroWidthCodec::decodeBits(ZeroWidthCodec::frame($payload));

        $this->assertNotNull($decoded);
        $this->assertSame($payload->docId, $decoded->docId);
        $this->assertSame($payload->recipientHash, $decoded->recipientHash);
        $this->assertSame($payload->logoFingerprint, $decoded->logoFingerprint);
    }

    public function test_strip_removes_invisible_characters(): void
    {
        $text = "Ha\u{200B}lo\u{200C} dunia\u{200D}\u{2060}\u{2063}\u{034F}";

        $this->assertSame('Halo dunia', ZeroWidthCodec::strip($text));
    }

    public function test_extract_bits_ignores_visible_text(): void
    {
        $text = 'a'."\u{2060}".'b'."\u{034F}".'c';

        $this->assertSame('01', ZeroWidthCodec::extractBits($text));
        $this->assertSame('', ZeroWidthCodec::extractBits('tanpa penanda'));
    }

    public function test_decodes_legacy_zero_width_carriers(): void
    {
        $frame = ZeroWidthCodec::frame($this->payload());
        $legacy = strtr($frame, ['0' => "\u{200B}", '1' => "\u{200C}"]);
        $wordJoiner = strtr($frame, ['0' => "\u{2060}", '1' => "\u{2063}"]);

        $this->assertSame($this->payload()->docId, ZeroWidthCodec::decode($legacy)?->docId);
        $this->assertSame($this->payload()->docId, ZeroWidthCodec::decode($wordJoiner)?->docId);
    }

    public function test_new_carriers_are_invisible_and_survive_word_clipboard(): void
    {
        $frame = ZeroWidthCodec::frame($this->payload());
        $encoded = '';

        foreach (str_split($frame) as $bit) {
            $encoded .= ZeroWidthCodec::charFor($bit);
        }

        $this->assertStringContainsString("\u{2060}", $encoded);
        $this->assertStringContainsString("\u{034F}", $encoded);
        $this->assertStringNotContainsString("\u{2063}", $encoded);
        $this->assertStringNotContainsString("\u{200B}", $encoded);
        $this->assertStringNotContainsString("\u{200C}", $encoded);
        $this->assertSame($this->payload()->docId, ZeroWidthCodec::decode($encoded)?->docId);
    }

    public function test_decode_ignores_leading_noise(): void
    {
        $payload = $this->payload();
        $bits = '0101110'.ZeroWidthCodec::frame($payload);

        $this->assertSame($payload->docId, ZeroWidthCodec::decodeBits($bits)?->docId);
    }

    public function test_decode_survives_repeated_frames_with_local_damage(): void
    {
        $payload = $this->payload();
        $frame = ZeroWidthCodec::frame($payload);
        $broken = substr_replace($frame, $frame[40] === '1' ? '0' : '1', 40, 1);

        $this->assertSame($payload->docId, ZeroWidthCodec::decodeBits($broken.$frame)?->docId);
    }

    public function test_decode_rejects_frame_with_broken_payload(): void
    {
        $frame = ZeroWidthCodec::frame($this->payload());
        $position = 28 + 20;
        $frame[$position] = $frame[$position] === '1' ? '0' : '1';

        $this->assertNull(ZeroWidthCodec::decodeBits($frame));
    }

    public function test_decode_returns_null_for_empty_or_foreign_bits(): void
    {
        $this->assertNull(ZeroWidthCodec::decodeBits(''));
        $this->assertNull(ZeroWidthCodec::decodeBits(str_repeat('10', 500)));
    }

    public function test_char_for_maps_bits_to_invisible_characters(): void
    {
        $this->assertSame("\u{2060}", ZeroWidthCodec::charFor('0'));
        $this->assertSame("\u{034F}", ZeroWidthCodec::charFor('1'));
        $this->assertSame("\u{2060}", ZeroWidthCodec::charFor('9'));
    }

    public function test_crc16_matches_crc_ccitt_reference(): void
    {
        $this->assertSame(0x29B1, ZeroWidthCodec::crc16('123456789'));
        $this->assertSame(0xFFFF, ZeroWidthCodec::crc16(''));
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

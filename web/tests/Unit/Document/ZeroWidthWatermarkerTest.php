<?php

namespace Tests\Unit\Document;

use App\Services\Document\ZeroWidth\ZeroWidthCodec;
use App\Services\Document\ZeroWidth\ZeroWidthPayload;
use App\Services\Document\ZeroWidth\ZeroWidthWatermarker;
use DOMDocument;
use DOMXPath;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class ZeroWidthWatermarkerTest extends TestCase
{
    public function test_marks_every_word_and_keeps_visible_text(): void
    {
        $watermarker = new ZeroWidthWatermarker;
        $frame = ZeroWidthCodec::frame($this->payload());

        $result = $watermarker->apply($this->document('Halo dunia', 'Baris kedua dokumen'), $frame);

        $this->assertSame(5, $result['words']);
        $this->assertSame((int) ceil(ZeroWidthCodec::FRAME_BITS / 5), $result['bits_per_word']);
        $this->assertSame($result['words'] * $result['bits_per_word'], $result['inserted']);
        $this->assertSame(
            ['Halo dunia', 'Baris kedua dokumen'],
            $this->visibleParagraphs($result['xml']),
        );
    }

    public function test_document_excerpt_carries_a_complete_frame_at_any_position(): void
    {
        $watermarker = new ZeroWidthWatermarker;
        $frame = ZeroWidthCodec::frame($this->payload());
        $paragraph = trim(str_repeat('kata ', 60));

        $xml = $watermarker->apply(
            $this->document($paragraph, $paragraph, $paragraph, $paragraph),
            $frame,
        )['xml'];

        $dom = new DOMDocument;
        $dom->loadXML($xml);

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $paragraphs = [];

        foreach ($xpath->query('//w:p') ?: [] as $node) {
            $paragraphs[] = $node->textContent;
        }

        $this->assertCount(4, $paragraphs);

        foreach ($paragraphs as $text) {
            $this->assertSame($this->payload()->docId, ZeroWidthCodec::decode($text)?->docId);
        }

        $bits = ZeroWidthCodec::extractBits($paragraphs[0]);
        $this->assertSame(
            $this->payload()->docId,
            ZeroWidthCodec::decodeBits(substr($bits, 37, (ZeroWidthCodec::FRAME_BITS * 2) - 1))?->docId,
        );
    }

    public function test_extract_returns_payload_from_marked_document(): void
    {
        $watermarker = new ZeroWidthWatermarker;
        $xml = $watermarker->apply($this->document('Halo dunia'), ZeroWidthCodec::frame($this->payload()))['xml'];

        $decoded = $watermarker->extract($xml);

        $this->assertNotNull($decoded);
        $this->assertSame('VM-7F3K9Q2M', $decoded->docId);
        $this->assertSame($this->payload()->recipientHash, $decoded->recipientHash);
    }

    public function test_apply_is_idempotent(): void
    {
        $watermarker = new ZeroWidthWatermarker;
        $frame = ZeroWidthCodec::frame($this->payload());

        $first = $watermarker->apply($this->document('Halo dunia'), $frame)['xml'];
        $second = $watermarker->apply($first, $frame)['xml'];

        $this->assertSame($first, $second);
        $this->assertSame(
            strlen(ZeroWidthCodec::extractBits($first)),
            strlen(ZeroWidthCodec::extractBits($second)),
        );
    }

    public function test_short_document_receives_whole_frame_in_one_word(): void
    {
        $watermarker = new ZeroWidthWatermarker;
        $frame = ZeroWidthCodec::frame($this->payload());

        $result = $watermarker->apply($this->document('Kontrak'), $frame);

        $this->assertSame(1, $result['words']);
        $this->assertSame(ZeroWidthCodec::FRAME_BITS, $result['bits_per_word']);
        $this->assertNotNull($watermarker->extract($result['xml']));
    }

    public function test_document_without_text_is_left_untouched(): void
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:body><w:p/></w:body></w:document>';

        $watermarker = new ZeroWidthWatermarker;
        $result = $watermarker->apply($xml, ZeroWidthCodec::frame($this->payload()));

        $this->assertSame(0, $result['words']);
        $this->assertSame(0, $result['inserted']);
        $this->assertNull($watermarker->extract($result['xml']));
    }

    public function test_visible_text_is_identical_after_stripping_markers(): void
    {
        $watermarker = new ZeroWidthWatermarker;
        $xml = $watermarker->apply($this->document('Satu dua tiga'), ZeroWidthCodec::frame($this->payload()))['xml'];

        $text = $this->paragraphText($xml);

        $this->assertNotSame('Satu dua tiga', $text);
        $this->assertSame('Satu dua tiga', ZeroWidthCodec::strip($text));
    }

    public function test_rejects_non_binary_frame(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new ZeroWidthWatermarker)->apply($this->document('Halo'), '02abc');
    }

    public function test_rejects_invalid_document_xml(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new ZeroWidthWatermarker)->apply('bukan xml', '0101');
    }

    private function document(string ...$paragraphs): string
    {
        $body = '';

        foreach ($paragraphs as $paragraph) {
            $body .= '<w:p><w:r><w:t>'.$paragraph.'</w:t></w:r></w:p>';
        }

        return '<?xml version="1.0" encoding="UTF-8"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:body>'.$body.'</w:body></w:document>';
    }

    /**
     * @return list<string>
     */
    private function visibleParagraphs(string $xml): array
    {
        $dom = new DOMDocument;
        $dom->loadXML($xml);

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $paragraphs = [];

        foreach ($xpath->query('//w:p') ?: [] as $paragraph) {
            $paragraphs[] = ZeroWidthCodec::strip($paragraph->textContent);
        }

        return $paragraphs;
    }

    private function paragraphText(string $xml): string
    {
        $dom = new DOMDocument;
        $dom->loadXML($xml);

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        return (string) ($xpath->query('//w:t')?->item(0)?->textContent ?? '');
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

<?php

namespace Tests\Feature;

use App\Services\Document\Docx\DocxWatermarker;
use App\Services\Document\PatternImage;
use App\Services\Document\PatternPayload;
use App\Services\Document\ZeroWidth\ZeroWidthCodec;
use GdImage;
use InvalidArgumentException;
use Tests\Support\DocxFixture;
use Tests\TestCase;

class DocxWatermarkerTest extends TestCase
{
    public function test_apply_adds_pattern_header_and_custom_properties(): void
    {
        $output = (new DocxWatermarker)->apply(
            DocxFixture::bytes(['Kontrak kerja sama', 'Pasal pertama tentang lingkup pekerjaan']),
            $this->patternPng(),
            $this->payload(),
        );

        $entries = DocxFixture::entries($output);

        $this->assertArrayHasKey('word/media/verimark-pattern-VM-7F3K9Q2M.png', $entries);
        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", $entries['word/media/verimark-pattern-VM-7F3K9Q2M.png']);
        $this->assertArrayHasKey('word/header1.xml', $entries);
        $this->assertStringContainsString('alphaModFix amt="0"', $entries['word/header1.xml']);
        $this->assertStringContainsString('VeriMark Pattern', $entries['word/header1.xml']);
        $this->assertStringContainsString('/word/header1.xml', $entries['[Content_Types].xml']);
        $this->assertStringContainsString('custom-properties', $entries['_rels/.rels']);
        $this->assertStringContainsString('verimarkDocId', $entries['docProps/custom.xml']);
        $this->assertStringContainsString('VM-7F3K9Q2M', $entries['docProps/custom.xml']);
    }

    public function test_payload_and_text_marker_can_be_read_back(): void
    {
        $payload = $this->payload();
        $watermarker = new DocxWatermarker;

        $output = $watermarker->apply(DocxFixture::bytes(['Halo dunia']), $this->patternPng(), $payload);

        $stored = $watermarker->readPayload($output);
        $marker = $watermarker->readZeroWidth($output);

        $this->assertNotNull($stored);
        $this->assertSame($payload->docId, $stored->docId);
        $this->assertSame($payload->owner, $stored->owner);
        $this->assertSame($payload->recipient, $stored->recipient);
        $this->assertSame($payload->bitsHash, $stored->bitsHash);
        $this->assertSame($payload->toArray(), $stored->toArray());

        $this->assertNotNull($marker);
        $this->assertSame($payload->docId, $marker->docId);
        $this->assertSame(substr($payload->logoHash, 0, 8), $marker->logoFingerprint);
    }

    public function test_existing_header_is_reused(): void
    {
        $watermarker = new DocxWatermarker;

        $output = $watermarker->apply(
            DocxFixture::bytes(['Isi dokumen'], withHeader: true),
            $this->patternPng(),
            $this->payload(),
        );

        $entries = DocxFixture::entries($output);
        $headers = array_values(array_filter(
            array_keys($entries),
            fn (string $name): bool => (bool) preg_match('#^word/header\d+\.xml$#', $name),
        ));

        $this->assertSame(['word/header1.xml'], $headers);
        $this->assertStringContainsString('Kop dokumen', $entries['word/header1.xml']);
        $this->assertStringContainsString('alphaModFix amt="0"', $entries['word/header1.xml']);
        $this->assertSame(1, substr_count($entries['word/_rels/document.xml.rels'], 'relationships/header'));
        $this->assertSame(1, substr_count($entries['word/document.xml'], '<w:headerReference'));
    }

    public function test_apply_twice_does_not_duplicate_layers(): void
    {
        $watermarker = new DocxWatermarker;
        $payload = $this->payload();

        $first = $watermarker->apply(DocxFixture::bytes(['Halo dunia']), $this->patternPng(), $payload);
        $second = $watermarker->apply($first, $this->patternPng(), $payload);

        $entries = DocxFixture::entries($second);
        $media = array_filter(
            array_keys($entries),
            fn (string $name): bool => str_starts_with($name, 'word/media/verimark-pattern-'),
        );

        $this->assertCount(1, $media);
        $this->assertSame(1, substr_count($entries['word/document.xml'], '<w:headerReference'));
        $this->assertSame(1, substr_count($entries['word/_rels/header1.xml.rels'], 'relationships/image'));
        $this->assertSame(1, substr_count($entries['docProps/custom.xml'], 'name="verimarkDocId"'));
        $this->assertSame($payload->docId, $watermarker->readPayload($second)?->docId);
    }

    public function test_zero_width_marker_can_be_disabled(): void
    {
        $watermarker = new DocxWatermarker;

        $output = $watermarker->apply(
            DocxFixture::bytes(['Halo dunia']),
            $this->patternPng(),
            $this->payload(),
            zeroWidth: false,
        );

        $entries = DocxFixture::entries($output);

        $this->assertStringNotContainsString("\u{200B}", $entries['word/document.xml']);
        $this->assertStringNotContainsString("\u{200C}", $entries['word/document.xml']);
        $this->assertStringNotContainsString("\u{2060}", $entries['word/document.xml']);
        $this->assertStringNotContainsString("\u{2063}", $entries['word/document.xml']);
        $this->assertStringNotContainsString("\u{034F}", $entries['word/document.xml']);
        $this->assertNull($watermarker->readZeroWidth($output));
        $this->assertStringContainsString('verimarkZeroWidth', $entries['docProps/custom.xml']);
        $this->assertMatchesRegularExpression(
            '/name="verimarkZeroWidth"><vt:lpwstr[^>]*>0</',
            $entries['docProps/custom.xml'],
        );
    }

    public function test_zero_width_markers_use_carriers_preserved_by_word_clipboard(): void
    {
        $output = (new DocxWatermarker)->apply(
            DocxFixture::bytes(['Kontrak kerja sama']),
            $this->patternPng(),
            $this->payload(),
        );

        $xml = DocxFixture::entries($output)['word/document.xml'];

        $this->assertStringContainsString("\u{2060}", $xml);
        $this->assertStringContainsString("\u{034F}", $xml);
        $this->assertStringNotContainsString("\u{2063}", $xml);
        $this->assertStringNotContainsString("\u{200B}", $xml);
        $this->assertStringNotContainsString("\u{200C}", $xml);
    }

    public function test_visible_text_survives_watermarking(): void
    {
        $watermarker = new DocxWatermarker;
        $paragraphs = ['Kontrak kerja sama', 'Pasal pertama tentang lingkup pekerjaan'];

        $output = $watermarker->apply(DocxFixture::bytes($paragraphs), $this->patternPng(), $this->payload());
        $entries = DocxFixture::entries($output);

        $this->assertSame(
            $paragraphs,
            $this->visibleParagraphs($entries['word/document.xml']),
        );
    }

    public function test_read_payload_returns_null_for_unmarked_document(): void
    {
        $this->assertNull((new DocxWatermarker)->readPayload(DocxFixture::bytes()));
    }

    public function test_page_size_uses_section_dimensions(): void
    {
        $watermarker = new DocxWatermarker;

        $this->assertSame(
            ['width' => 11906, 'height' => 16838],
            $watermarker->pageSize(DocxFixture::bytes()),
        );

        $this->assertSame(
            ['width' => 16838, 'height' => 11906],
            $watermarker->pageSize(DocxFixture::bytes(pageWidth: 16838, pageHeight: 11906)),
        );
    }

    public function test_rejects_invalid_package(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new DocxWatermarker)->apply('bukan docx', $this->patternPng(), $this->payload());
    }

    public function test_output_is_a_well_formed_ooxml_package(): void
    {
        $output = (new DocxWatermarker)->apply(
            DocxFixture::bytes(['Kontrak kerja sama', 'Pasal pertama tentang lingkup pekerjaan']),
            $this->patternPng(),
            $this->payload(),
        );

        $entries = DocxFixture::entries($output);

        $this->assertArrayHasKey('[Content_Types].xml', $entries);
        $this->assertArrayHasKey('_rels/.rels', $entries);
        $this->assertArrayHasKey('word/document.xml', $entries);
        $this->assertArrayHasKey('word/_rels/document.xml.rels', $entries);
        $this->assertArrayHasKey('word/_rels/header1.xml.rels', $entries);
        $this->assertArrayHasKey('docProps/custom.xml', $entries);

        $previous = libxml_use_internal_errors(true);

        try {
            foreach ($entries as $name => $content) {
                if (! str_ends_with($name, '.xml') && ! str_ends_with($name, '.rels')) {
                    continue;
                }

                $dom = new \DOMDocument;
                $loaded = $dom->loadXML($content, LIBXML_NONET);

                $this->assertTrue($loaded, 'Bagian XML tidak valid: '.$name);
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private function patternPng(): string
    {
        $logo = imagecreatetruecolor(30, 30);
        imagefilledrectangle($logo, 0, 0, 29, 29, imagecolorallocate($logo, 255, 255, 255));
        imagefilledrectangle($logo, 8, 8, 21, 21, imagecolorallocate($logo, 0, 0, 0));

        $this->assertInstanceOf(GdImage::class, $logo);

        return PatternImage::render($logo, 30, 30)['png'];
    }

    private function payload(): PatternPayload
    {
        return new PatternPayload(
            'VM-7F3K9Q2M',
            566,
            800,
            hash('sha256', 'pola-logo'),
            substr(hash('sha256', 'logo-upgris'), 0, 16),
            '2026-12-15T10:00:00+07:00',
            'PT Contoh Nusantara',
            'Budi Santoso',
        );
    }

    /**
     * @return list<string>
     */
    private function visibleParagraphs(string $xml): array
    {
        $dom = new \DOMDocument;
        $dom->loadXML($xml);

        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('w', DocxFixture::W_NS);

        $paragraphs = [];

        foreach ($xpath->query('//w:p') ?: [] as $paragraph) {
            $paragraphs[] = ZeroWidthCodec::strip($paragraph->textContent);
        }

        return $paragraphs;
    }
}

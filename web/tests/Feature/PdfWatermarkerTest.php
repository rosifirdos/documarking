<?php

namespace Tests\Feature;

use App\Services\Document\PatternImage;
use App\Services\Document\PatternPayload;
use App\Services\Document\Pdf\PdfWatermarker;
use GdImage;
use InvalidArgumentException;
use Tests\Support\PdfFixture;
use Tests\TestCase;

class PdfWatermarkerTest extends TestCase
{
    public function test_page_count_reads_source_document(): void
    {
        $this->assertSame(3, (new PdfWatermarker)->pageCount(PdfFixture::bytes(3)));
    }

    public function test_apply_preserves_pages_and_embeds_payload(): void
    {
        $payload = $this->payload();
        $pattern = $this->patternPng();
        $watermarker = new PdfWatermarker;

        $output = $watermarker->apply(PdfFixture::bytes(2), $pattern, $payload);

        $this->assertStringStartsWith('%PDF-', $output);
        $this->assertSame(2, $watermarker->pageCount($output));
        $this->assertStringContainsString('/Type /Metadata', $output);
        $this->assertStringContainsString('/Subtype /Image', $output);
        $this->assertStringContainsString('/SMask', $output);

        $stored = $watermarker->readPayload($output);

        $this->assertNotNull($stored);
        $this->assertSame($payload->docId, $stored->docId);
        $this->assertSame($payload->toArray(), $stored->toArray());

        $this->assertSame($pattern, $watermarker->readPatternPng($output));
    }

    public function test_plain_pdf_has_no_payload_or_pattern_attachment(): void
    {
        $watermarker = new PdfWatermarker;
        $fixture = PdfFixture::bytes(1);

        $this->assertNull($watermarker->readPayload($fixture));
        $this->assertNull($watermarker->readPatternPng($fixture));
    }

    public function test_apply_rejects_page_count_above_limit(): void
    {
        config()->set('document.max_pages', 1);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('melebihi batas 1 halaman');

        (new PdfWatermarker)->apply(PdfFixture::bytes(2), $this->patternPng(), $this->payload());
    }

    public function test_apply_rejects_invalid_pdf(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new PdfWatermarker)->apply('bukan pdf', $this->patternPng(), $this->payload());
    }

    public function test_read_payload_ignores_corrupted_xmp_value(): void
    {
        $bytes = '<verimark:payload>bukan-payload</verimark:payload>';

        $this->assertNull((new PdfWatermarker)->readPayload($bytes));
    }

    public function test_apply_rejects_encrypted_pdf_with_clear_message(): void
    {
        $pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetPrintHeader(false);
        $pdf->SetPrintFooter(false);
        $pdf->AddPage();
        $pdf->SetFont('helvetica', '', 12);
        $pdf->Write(6, 'Dokumen terenkripsi.');
        $pdf->SetProtection(['print'], '', 'pemilik-rahasia');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('PDF tidak dapat diproses. Pastikan berkas tidak terenkripsi dan tidak rusak.');

        (new PdfWatermarker)->apply($pdf->getPDFData(), $this->patternPng(), $this->payload());
    }

    private function patternPng(): string
    {
        $logo = imagecreatetruecolor(40, 40);
        imagefilledrectangle($logo, 0, 0, 39, 39, imagecolorallocate($logo, 255, 255, 255));
        imagefilledrectangle($logo, 10, 10, 29, 29, imagecolorallocate($logo, 0, 0, 0));

        $this->assertInstanceOf(GdImage::class, $logo);

        return PatternImage::render($logo, 60, 40)['png'];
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
}

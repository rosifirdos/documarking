<?php

namespace Tests\Feature;

use App\Services\Document\DocumentProtector;
use App\Services\Document\DocumentType;
use App\Services\Document\DocumentVerifier;
use App\Services\Document\PatternImage;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use Tests\Support\DocxFixture;
use Tests\Support\PdfFixture;
use Tests\TestCase;

class DocumentVerifierTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = storage_path('app/testing-document-verifier');
        File::deleteDirectory($this->directory);
        File::ensureDirectoryExists($this->directory);

        config()->set('document.registry_path', $this->directory.DIRECTORY_SEPARATOR.'registry');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_verified_docx_reports_intact_watermark_and_matching_hash(): void
    {
        $result = $this->protectDocx();
        $path = $this->writeBytes('salinan.docx', $result['bytes']);

        $verification = (new DocumentVerifier)->verify($path, $this->writeLogo());

        $this->assertSame(DocumentVerifier::STATUS_VERIFIED, $verification['status']);
        $this->assertSame(DocumentType::Docx->value, $verification['type']);
        $this->assertSame($result['payload']->docId, $verification['doc_id']);
        $this->assertSame(DocumentVerifier::WATERMARK_INTACT, $verification['watermark']['status']);
        $this->assertSame(0.0, $verification['watermark']['ber']);
        $this->assertSame(DocumentVerifier::FILE_MATCH, $verification['file']['status']);
        $this->assertSame($result['record']['protected']['sha256'], $verification['file']['registry_sha256']);
        $this->assertTrue($verification['zero_width']['present']);
        $this->assertSame($result['payload']->docId, $verification['zero_width']['doc_id']);
    }

    public function test_verified_pdf_reports_intact_watermark(): void
    {
        $result = $this->protectPdf();
        $path = $this->writeBytes('salinan.pdf', $result['bytes']);

        $verification = (new DocumentVerifier)->verify($path, $this->writeLogo());

        $this->assertSame(DocumentVerifier::STATUS_VERIFIED, $verification['status']);
        $this->assertSame(DocumentType::Pdf->value, $verification['type']);
        $this->assertSame(DocumentVerifier::WATERMARK_INTACT, $verification['watermark']['status']);
        $this->assertSame(DocumentVerifier::FILE_MATCH, $verification['file']['status']);
        $this->assertNull($verification['zero_width']);
    }

    public function test_appended_bytes_mark_document_tampered_but_pattern_survives(): void
    {
        $result = $this->protectDocx();

        $this->writeBytes('asli.docx', $result['bytes']);
        $path = $this->writeBytes('diubah.docx', $result['bytes'].'tambahan');

        $verification = (new DocumentVerifier)->verify($path, $this->writeLogo());

        $this->assertSame(DocumentVerifier::STATUS_TAMPERED, $verification['status']);
        $this->assertSame(DocumentVerifier::WATERMARK_INTACT, $verification['watermark']['status']);
        $this->assertSame(DocumentVerifier::FILE_MISMATCH, $verification['file']['status']);
        $this->assertNotSame(
            $verification['file']['registry_sha256'],
            $verification['file']['sha256'],
        );
        $this->assertContains('Isi berkas berbeda dari arsip registry (hash tidak cocok).', $verification['notes']);
    }

    public function test_tampered_pdf_hash_is_detected(): void
    {
        $result = $this->protectPdf();
        $path = $this->writeBytes('diubah.pdf', $result['bytes']."\n% tambahan");

        $verification = (new DocumentVerifier)->verify($path, $this->writeLogo());

        $this->assertSame(DocumentVerifier::STATUS_TAMPERED, $verification['status']);
        $this->assertSame(DocumentVerifier::FILE_MISMATCH, $verification['file']['status']);
    }

    public function test_missing_payload_is_unregistered(): void
    {
        $path = $this->writeBytes('polos.docx', DocxFixture::bytes([
            'Dokumen biasa tanpa watermark sama sekali.',
        ]));

        $verification = (new DocumentVerifier)->verify($path, $this->writeLogo());

        $this->assertSame(DocumentVerifier::STATUS_UNREGISTERED, $verification['status']);
        $this->assertNull($verification['doc_id']);
        $this->assertSame(DocumentVerifier::WATERMARK_MISSING, $verification['watermark']['status']);
        $this->assertSame(DocumentVerifier::FILE_UNKNOWN, $verification['file']['status']);
        $this->assertNull($verification['registry']);
    }

    public function test_payload_without_registry_record_is_unregistered(): void
    {
        $result = $this->protectDocx();
        $path = $this->writeBytes('tanpa-registry.docx', $result['bytes']);

        config()->set('document.registry_path', $this->directory.DIRECTORY_SEPARATOR.'registry-kosong');

        $verification = (new DocumentVerifier)->verify($path, $this->writeLogo());

        $this->assertSame(DocumentVerifier::STATUS_UNREGISTERED, $verification['status']);
        $this->assertSame($result['payload']->docId, $verification['doc_id']);
        $this->assertNull($verification['registry']);
        $this->assertContains('Payload ditemukan, tetapi ID dokumen tidak ada di registry.', $verification['notes']);
    }

    public function test_different_logo_marks_watermark_damaged(): void
    {
        $result = $this->protectDocx();
        $path = $this->writeBytes('salinan.docx', $result['bytes']);

        $verification = (new DocumentVerifier)->verify($path, $this->writeAlternateLogo());

        $this->assertSame(DocumentVerifier::STATUS_TAMPERED, $verification['status']);
        $this->assertSame(DocumentVerifier::WATERMARK_DAMAGED, $verification['watermark']['status']);
        $this->assertTrue($verification['watermark']['logo_mismatch']);
        $this->assertSame(DocumentVerifier::FILE_MATCH, $verification['file']['status']);
        $this->assertContains('Logo yang diunggah berbeda dari logo saat penerbitan.', $verification['notes']);
    }

    public function test_verify_rejects_unknown_file_type(): void
    {
        $path = $this->writeBytes('catatan.txt', 'sekadar catatan biasa');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Berkas bukan PDF atau DOCX yang dikenali.');

        (new DocumentVerifier)->verify($path, $this->writeLogo());
    }

    public function test_single_character_edit_marks_document_tampered_while_pattern_survives(): void
    {
        $result = $this->protectDocx();
        $entries = DocxFixture::entries($result['bytes']);
        $entries['word/document.xml'] = str_replace('Senin', 'Senjn', $entries['word/document.xml']);

        $path = $this->writeBytes('diedit.docx', DocxFixture::zip($entries));
        $verification = (new DocumentVerifier)->verify($path, $this->writeLogo());

        $this->assertSame(DocumentVerifier::STATUS_TAMPERED, $verification['status']);
        $this->assertSame(DocumentVerifier::WATERMARK_INTACT, $verification['watermark']['status']);
        $this->assertSame(DocumentVerifier::FILE_MISMATCH, $verification['file']['status']);
        $this->assertTrue($verification['zero_width']['present']);
    }

    public function test_modified_pattern_reports_damaged_watermark_with_tamper_map(): void
    {
        $result = $this->protectDocx();
        $entries = DocxFixture::entries($result['bytes']);
        $mediaName = 'word/media/verimark-pattern-'.$result['payload']->docId.'.png';

        $extracted = PatternImage::bitsFromPng($entries[$mediaName]);
        $bits = $extracted['bits'];
        $bits[0] = $bits[0] === "\0" ? "\1" : "\0";
        $entries[$mediaName] = PatternImage::pngFromBits($bits, $extracted['width'], $extracted['height']);

        $path = $this->writeBytes('pola-rusak.docx', DocxFixture::zip($entries));
        $verification = (new DocumentVerifier)->verify($path, $this->writeLogo());

        $total = $extracted['width'] * $extracted['height'];

        $this->assertSame(DocumentVerifier::STATUS_TAMPERED, $verification['status']);
        $this->assertSame(DocumentVerifier::WATERMARK_DAMAGED, $verification['watermark']['status']);
        $this->assertSame(DocumentVerifier::FILE_MISMATCH, $verification['file']['status']);
        $this->assertSame(1, $verification['watermark']['tampered_bits']);
        $this->assertSame($total, $verification['watermark']['total_bits']);
        $this->assertEqualsWithDelta(1 / $total * 100.0, $verification['watermark']['ber'], 0.0001);
        $this->assertSame(1, substr_count($verification['watermark']['xor'], "\1"));
    }

    public function test_removed_payload_is_unregistered(): void
    {
        $result = $this->protectDocx();
        $entries = DocxFixture::entries($result['bytes']);
        unset($entries['docProps/custom.xml']);

        $path = $this->writeBytes('tanpa-payload.docx', DocxFixture::zip($entries));
        $verification = (new DocumentVerifier)->verify($path, $this->writeLogo());

        $this->assertSame(DocumentVerifier::STATUS_UNREGISTERED, $verification['status']);
        $this->assertNull($verification['doc_id']);
        $this->assertNull($verification['payload']);
        $this->assertSame(DocumentVerifier::WATERMARK_MISSING, $verification['watermark']['status']);
        $this->assertSame(DocumentVerifier::FILE_UNKNOWN, $verification['file']['status']);
    }

    public function test_removed_pattern_with_registered_payload_is_tampered(): void
    {
        $result = $this->protectDocx();
        $entries = DocxFixture::entries($result['bytes']);
        unset($entries['word/media/verimark-pattern-'.$result['payload']->docId.'.png']);

        $path = $this->writeBytes('tanpa-pola.docx', DocxFixture::zip($entries));
        $verification = (new DocumentVerifier)->verify($path, $this->writeLogo());

        $this->assertSame(DocumentVerifier::STATUS_TAMPERED, $verification['status']);
        $this->assertSame($result['payload']->docId, $verification['doc_id']);
        $this->assertSame(DocumentVerifier::WATERMARK_MISSING, $verification['watermark']['status']);
        $this->assertContains('Pola watermark tidak ditemukan di dalam dokumen.', $verification['notes']);
    }

    /**
     * @return array<string, mixed>
     */
    private function protectDocx(): array
    {
        $source = $this->writeBytes('kontrak.docx', DocxFixture::bytes([
            'Perjanjian kerja sama ini dibuat pada hari Senin.',
            'Pasal pertama tentang lingkup pekerjaan.',
        ]));

        return (new DocumentProtector)->protect($source, $this->writeLogo(), [
            'owner' => 'PT Contoh Nusantara',
            'recipient' => 'Budi Santoso',
            'name' => 'kontrak.docx',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function protectPdf(): array
    {
        config()->set('document.pattern_edge', 160);

        $source = $this->writeBytes('kontrak.pdf', PdfFixture::bytes(2));

        return (new DocumentProtector)->protect($source, $this->writeLogo(), [
            'recipient' => 'Budi Santoso',
            'name' => 'kontrak.pdf',
        ]);
    }

    private function writeBytes(string $name, string $bytes): string
    {
        $path = $this->directory.DIRECTORY_SEPARATOR.$name;

        file_put_contents($path, $bytes);

        return $path;
    }

    private function writeLogo(): string
    {
        $path = $this->directory.DIRECTORY_SEPARATOR.'logo.png';

        if (! is_file($path)) {
            $logo = imagecreatetruecolor(40, 40);
            imagefilledrectangle($logo, 0, 0, 39, 39, imagecolorallocate($logo, 255, 255, 255));
            imagefilledrectangle($logo, 10, 10, 29, 29, imagecolorallocate($logo, 0, 0, 0));
            imagepng($logo, $path);
            imagedestroy($logo);
        }

        return $path;
    }

    private function writeAlternateLogo(): string
    {
        $path = $this->directory.DIRECTORY_SEPARATOR.'logo-lain.png';

        $logo = imagecreatetruecolor(40, 40);
        imagefilledrectangle($logo, 0, 0, 39, 39, imagecolorallocate($logo, 255, 255, 255));
        imagefilledellipse($logo, 20, 20, 30, 30, imagecolorallocate($logo, 0, 0, 0));
        imagepng($logo, $path);
        imagedestroy($logo);

        return $path;
    }
}

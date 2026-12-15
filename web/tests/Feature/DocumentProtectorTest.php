<?php

namespace Tests\Feature;

use App\Services\Document\DocumentProtector;
use App\Services\Document\DocumentRegistry;
use App\Services\Document\DocumentType;
use App\Services\Document\Docx\DocxWatermarker;
use App\Services\Document\Pdf\PdfWatermarker;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use Tests\Support\DocxFixture;
use Tests\Support\PdfFixture;
use Tests\TestCase;

class DocumentProtectorTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = storage_path('app/testing-document-protector');
        File::deleteDirectory($this->directory);
        File::ensureDirectoryExists($this->directory);

        config()->set('document.registry_path', $this->directory.DIRECTORY_SEPARATOR.'registry');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_protect_issues_registry_record_and_embeds_watermark(): void
    {
        $source = $this->writeDocument();
        $logo = $this->writeLogo();

        $result = (new DocumentProtector)->protect($source, $logo, [
            'owner' => 'PT Contoh Nusantara',
            'recipient' => 'Budi Santoso',
            'name' => 'kontrak.docx',
        ]);

        $this->assertSame(DocumentType::Docx, $result['type']);
        $this->assertSame('Budi Santoso', $result['payload']->recipient);
        $this->assertMatchesRegularExpression('/^VM-[0-9A-HJKMNP-TV-Z]{8}$/', $result['payload']->docId);

        $registry = new DocumentRegistry;
        $docId = $result['payload']->docId;
        $record = $registry->find($docId);

        $this->assertIsArray($record);
        $this->assertSame('PT Contoh Nusantara', $record['owner']);
        $this->assertSame('docx', $record['type']);
        $this->assertSame('kontrak.docx', $record['original']['name']);
        $this->assertSame(hash('sha256', (string) file_get_contents($source)), $record['original']['sha256']);
        $this->assertSame(hash('sha256', $result['bytes']), $record['protected']['sha256']);
        $this->assertSame(strlen($result['bytes']), $record['protected']['bytes']);
        $this->assertTrue($record['zeroWidth']['requested']);
        $this->assertTrue($record['zeroWidth']['embedded']);
        $this->assertTrue($registry->exists($docId));

        $watermarker = new DocxWatermarker;
        $this->assertSame($docId, $watermarker->readPayload($result['bytes'])?->docId);
        $this->assertSame($docId, $watermarker->readZeroWidth($result['bytes'])?->docId);
        $this->assertSame($record['pattern']['sha256'], $result['payload']->bitsHash);
    }

    public function test_protect_can_disable_text_marker(): void
    {
        $result = (new DocumentProtector)->protect($this->writeDocument(), $this->writeLogo(), [], false);

        $watermarker = new DocxWatermarker;

        $this->assertNull($watermarker->readZeroWidth($result['bytes']));
        $this->assertFalse($result['record']['zeroWidth']['embedded']);
        $this->assertSame($result['payload']->docId, $watermarker->readPayload($result['bytes'])?->docId);
    }

    public function test_protect_generates_unique_ids_per_document(): void
    {
        $protector = new DocumentProtector;
        $source = $this->writeDocument();

        $first = $protector->protect($source, $this->writeLogo());
        $second = $protector->protect($source, $this->writeLogo());

        $this->assertNotSame($first['payload']->docId, $second['payload']->docId);
        $this->assertNotSame($first['record']['protected']['sha256'], $second['record']['protected']['sha256']);
    }

    public function test_protect_watermarks_pdf_and_records_hash(): void
    {
        config()->set('document.pattern_edge', 160);

        $path = $this->directory.DIRECTORY_SEPARATOR.'kontrak.pdf';
        file_put_contents($path, PdfFixture::bytes(2));

        $result = (new DocumentProtector)->protect($path, $this->writeLogo(), [
            'recipient' => 'Budi Santoso',
            'name' => 'kontrak.pdf',
        ]);

        $watermarker = new PdfWatermarker;

        $this->assertSame(DocumentType::Pdf, $result['type']);
        $this->assertSame('kontrak.pdf', $result['record']['original']['name']);
        $this->assertSame($result['payload']->docId, $watermarker->readPayload($result['bytes'])?->docId);
        $this->assertSame(2, $watermarker->pageCount($result['bytes']));
        $this->assertSame(hash('sha256', $result['bytes']), $result['record']['protected']['sha256']);
        $this->assertNotNull($watermarker->readPatternPng($result['bytes']));
        $this->assertFalse($result['record']['zeroWidth']['requested']);
        $this->assertFalse($result['record']['zeroWidth']['embedded']);
        $this->assertNull($result['zero_width']);
        $this->assertNotNull((new DocumentRegistry)->find($result['payload']->docId));
    }

    public function test_protect_rejects_unknown_file(): void
    {
        $path = $this->directory.DIRECTORY_SEPARATOR.'catatan.txt';
        file_put_contents($path, 'sekadar catatan biasa');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Berkas bukan PDF atau DOCX yang dikenali.');

        (new DocumentProtector)->protect($path, $this->writeLogo());
    }

    public function test_protect_rejects_missing_file_or_logo(): void
    {
        $source = $this->writeDocument();

        $this->expectException(InvalidArgumentException::class);

        (new DocumentProtector)->protect($source, $this->directory.DIRECTORY_SEPARATOR.'tidak-ada.png');
    }

    private function writeDocument(): string
    {
        $path = $this->directory.DIRECTORY_SEPARATOR.'kontrak.docx';

        file_put_contents($path, DocxFixture::bytes([
            'Perjanjian kerja sama ini dibuat pada hari Senin.',
            'Pasal pertama tentang lingkup pekerjaan.',
        ]));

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
}

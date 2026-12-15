<?php

namespace Tests\Feature;

use App\Services\Document\DocumentType;
use App\Services\Document\DocumentValidator;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Tests\TestCase;
use ZipArchive;

class DocumentValidatorTest extends TestCase
{
    public function test_accepts_pdf_upload(): void
    {
        $type = (new DocumentValidator)->validate($this->pdf());

        $this->assertSame(DocumentType::Pdf, $type);
    }

    public function test_accepts_docx_upload(): void
    {
        $type = (new DocumentValidator)->validate($this->docx());

        $this->assertSame(DocumentType::Docx, $type);
    }

    public function test_rejects_zip_without_word_document_part(): void
    {
        $bytes = $this->zip([
            '[Content_Types].xml' => '<?xml version="1.0"?><Types/>',
            'xl/workbook.xml' => '<?xml version="1.0"?><workbook/>',
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Format dokumen harus PDF atau DOCX.');

        (new DocumentValidator)->validate(UploadedFile::fake()->createWithContent('arsip.docx', $bytes));
    }

    public function test_rejects_plain_text_upload(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Format dokumen harus PDF atau DOCX.');

        (new DocumentValidator)->validate(UploadedFile::fake()->createWithContent('catatan.pdf', 'bukan pdf'));
    }

    public function test_rejects_file_over_configured_limit(): void
    {
        config()->set('document.max_bytes', 8);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Ukuran dokumen maksimal');

        (new DocumentValidator)->validate($this->pdf());
    }

    public function test_rejects_empty_upload(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Berkas dokumen kosong.');

        (new DocumentValidator)->validate(UploadedFile::fake()->createWithContent('kosong.pdf', ''));
    }

    public function test_rejects_docx_with_too_many_zip_entries(): void
    {
        config()->set('document.max_zip_entries', 1);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Struktur DOCX terlalu kompleks untuk diproses.');

        (new DocumentValidator)->validate($this->docx());
    }

    public function test_rejects_docx_with_oversized_zip_entry(): void
    {
        config()->set('document.max_zip_entry_bytes', 10);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Salah satu bagian DOCX terlalu besar untuk diproses.');

        (new DocumentValidator)->validate($this->docx());
    }

    public function test_rejects_docx_exceeding_total_uncompressed_size(): void
    {
        config()->set('document.max_zip_uncompressed_bytes', 50);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Isi DOCX melebihi batas pemrosesan.');

        (new DocumentValidator)->validate($this->docx());
    }

    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            'kontrak.pdf',
            "%PDF-1.7\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n",
        );
    }

    private function docx(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('kontrak.docx', $this->zip([
            '[Content_Types].xml' => '<?xml version="1.0"?><Types/>',
            'word/document.xml' => '<?xml version="1.0"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"/>',
        ]));
    }

    /**
     * @param  array<string, string>  $entries
     */
    private function zip(array $entries): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'verimark');

        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);

        foreach ($entries as $name => $content) {
            $zip->addFromString($name, $content);
        }

        $zip->close();

        $bytes = (string) file_get_contents($path);
        @unlink($path);

        return $bytes;
    }
}

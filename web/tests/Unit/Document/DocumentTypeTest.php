<?php

namespace Tests\Unit\Document;

use App\Services\Document\DocumentType;
use PHPUnit\Framework\TestCase;
use ZipArchive;

class DocumentTypeTest extends TestCase
{
    /** @var list<string> */
    private array $paths = [];

    protected function tearDown(): void
    {
        foreach ($this->paths as $path) {
            @unlink($path);
        }

        $this->paths = [];

        parent::tearDown();
    }

    public function test_detects_pdf_from_file_header(): void
    {
        $path = $this->tempFile("%PDF-1.7\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n");

        $this->assertSame(DocumentType::Pdf, DocumentType::detect($path));
    }

    public function test_detects_docx_from_package_parts(): void
    {
        $this->assertSame(DocumentType::Docx, DocumentType::detect($this->docx()));
    }

    public function test_rejects_zip_without_word_document_part(): void
    {
        $path = $this->zip([
            '[Content_Types].xml' => '<?xml version="1.0"?><Types/>',
            'xl/workbook.xml' => '<?xml version="1.0"?><workbook/>',
        ]);

        $this->assertNull(DocumentType::detect($path));
    }

    public function test_rejects_plain_text_file(): void
    {
        $this->assertNull(DocumentType::detect($this->tempFile('ini bukan dokumen')));
    }

    public function test_rejects_missing_file(): void
    {
        $missing = sys_get_temp_dir().DIRECTORY_SEPARATOR.'verimark-missing-'.uniqid().'.pdf';

        $this->assertNull(DocumentType::detect($missing));
    }

    private function tempFile(string $bytes): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'verimark');

        file_put_contents($path, $bytes);
        $this->paths[] = $path;

        return $path;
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
        $this->paths[] = $path;

        return $path;
    }

    private function docx(): string
    {
        return $this->zip([
            '[Content_Types].xml' => '<?xml version="1.0"?><Types/>',
            'word/document.xml' => '<?xml version="1.0"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"/>',
        ]);
    }
}

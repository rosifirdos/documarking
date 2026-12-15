<?php

namespace App\Services\Document;

use ZipArchive;

/**
 * Jenis dokumen yang didukung, dideteksi dari isi berkas (magic bytes),
 * bukan dari ekstensi atau MIME kiriman klien.
 */
enum DocumentType: string
{
    case Pdf = 'pdf';

    case Docx = 'docx';

    private const PDF_MAGIC = '%PDF-';

    private const ZIP_MAGIC = "PK\x03\x04";

    private const CONTENT_TYPES = '[Content_Types].xml';

    private const DOCUMENT_PART = 'word/document.xml';

    public function mimeType(): string
    {
        return match ($this) {
            self::Pdf => 'application/pdf',
            self::Docx => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Pdf => 'PDF',
            self::Docx => 'DOCX',
        };
    }

    /**
     * Deteksi jenis dari header berkas. PDF dikenali dari penanda "%PDF-"
     * pada 1 KB pertama; DOCX harus berupa ZIP yang memuat bagian inti OOXML.
     */
    public static function detect(string $path): ?self
    {
        if (! is_file($path) || ! is_readable($path)) {
            return null;
        }

        $head = (string) file_get_contents($path, false, null, 0, 1024);

        if ($head === '') {
            return null;
        }

        if (str_contains($head, self::PDF_MAGIC)) {
            return self::Pdf;
        }

        if (! str_starts_with($head, self::ZIP_MAGIC)) {
            return null;
        }

        return self::isWordPackage($path) ? self::Docx : null;
    }

    private static function isWordPackage(string $path): bool
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            return false;
        }

        try {
            return $zip->locateName(self::CONTENT_TYPES) !== false
                && $zip->locateName(self::DOCUMENT_PART) !== false;
        } finally {
            $zip->close();
        }
    }
}

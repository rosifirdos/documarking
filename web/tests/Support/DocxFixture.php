<?php

namespace Tests\Support;

use RuntimeException;
use ZipArchive;

/**
 * Pembuat berkas DOCX minimal untuk pengujian: cukup lengkap agar ZipArchive
 * dan pembaca OOXML dapat memprosesnya.
 */
final class DocxFixture
{
    public const W_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    public const R_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    /**
     * @param  list<string>  $paragraphs
     */
    public static function bytes(
        array $paragraphs = [],
        bool $withHeader = false,
        int $pageWidth = 11906,
        int $pageHeight = 16838,
    ): string {
        $paragraphs = $paragraphs === [] ? ['Perjanjian kerja sama ini dibuat pada hari Senin.'] : $paragraphs;

        $body = '';

        foreach ($paragraphs as $paragraph) {
            $body .= '<w:p><w:r><w:t xml:space="preserve">'.self::escape($paragraph).'</w:t></w:r></w:p>';
        }

        $headerReference = $withHeader ? '<w:headerReference w:type="default" r:id="rIdHeader"/>' : '';

        $document = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="'.self::W_NS.'" xmlns:r="'.self::R_NS.'">'
            .'<w:body>'.$body
            .'<w:sectPr>'.$headerReference
            .'<w:pgSz w:w="'.$pageWidth.'" w:h="'.$pageHeight.'"/>'
            .'</w:sectPr></w:body></w:document>';

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Default Extension="png" ContentType="image/png"/>'
            .'<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            .($withHeader
                ? '<Override PartName="/word/header1.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.header+xml"/>'
                : '')
            .'</Types>';

        $rootRelationships = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            .'</Relationships>';

        $documentRelationships = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .($withHeader
                ? '<Relationship Id="rIdHeader" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/header" Target="header1.xml"/>'
                : '')
            .'</Relationships>';

        $files = [
            '[Content_Types].xml' => $contentTypes,
            '_rels/.rels' => $rootRelationships,
            'word/document.xml' => $document,
            'word/_rels/document.xml.rels' => $documentRelationships,
        ];

        if ($withHeader) {
            $files['word/header1.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<w:hdr xmlns:w="'.self::W_NS.'"><w:p><w:r><w:t>Kop dokumen</w:t></w:r></w:p></w:hdr>';
        }

        return self::zip($files);
    }

    /**
     * @param  array<string, string>  $entries
     */
    public static function zip(array $entries): string
    {
        $path = tempnam(sys_get_temp_dir(), 'verimark-fixture');

        if ($path === false) {
            throw new RuntimeException('Gagal menyiapkan berkas fixture DOCX.');
        }

        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($path);

            throw new RuntimeException('Gagal menyusun fixture DOCX.');
        }

        foreach ($entries as $name => $content) {
            $zip->addFromString($name, $content);
        }

        $zip->close();

        $bytes = file_get_contents($path);
        @unlink($path);

        if ($bytes === false) {
            throw new RuntimeException('Gagal membaca fixture DOCX.');
        }

        return $bytes;
    }

    /**
     * @return array<string, string>
     */
    public static function entries(string $bytes): array
    {
        $path = tempnam(sys_get_temp_dir(), 'verimark-fixture');

        if ($path === false) {
            throw new RuntimeException('Gagal menyiapkan berkas fixture DOCX.');
        }

        file_put_contents($path, $bytes);

        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            @unlink($path);

            throw new RuntimeException('Fixture DOCX tidak dapat dibaca.');
        }

        $entries = [];

        try {
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $name = $zip->getNameIndex($index);

                if ($name === false || str_ends_with($name, '/')) {
                    continue;
                }

                $entries[$name] = (string) $zip->getFromIndex($index);
            }
        } finally {
            $zip->close();
            @unlink($path);
        }

        return $entries;
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}

<?php

namespace App\Services\Document\Docx;

use App\Services\Document\PatternPayload;
use App\Services\Document\ZeroWidth\ZeroWidthCodec;
use App\Services\Document\ZeroWidth\ZeroWidthPayload;
use App\Services\Document\ZeroWidth\ZeroWidthWatermarker;
use DOMDocument;
use DOMElement;
use DOMXPath;
use InvalidArgumentException;
use RuntimeException;
use ZipArchive;

/**
 * Menyisipkan watermark logo tak terlihat ke DOCX.
 *
 * Pola logo masuk sebagai gambar transparan di header (DrawingML dengan
 * alphaModFix 0), identitas dokumen disimpan di custom properties, dan teks
 * membawa penanda zero-width untuk pelacakan salin-tempel.
 */
final class DocxWatermarker
{
    private const W_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    private const R_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    private const REL_NS = 'http://schemas.openxmlformats.org/package/2006/relationships';

    private const CT_NS = 'http://schemas.openxmlformats.org/package/2006/content-types';

    private const CP_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/custom-properties';

    private const VT_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes';

    private const WP_NS = 'http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing';

    private const A_NS = 'http://schemas.openxmlformats.org/drawingml/2006/main';

    private const PIC_NS = 'http://schemas.openxmlformats.org/drawingml/2006/picture';

    private const HEADER_REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/header';

    private const IMAGE_REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/image';

    private const CUSTOM_PROPS_REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/custom-properties';

    private const HEADER_CONTENT_TYPE = 'application/vnd.openxmlformats-officedocument.wordprocessingml.header+xml';

    private const CUSTOM_PROPS_CONTENT_TYPE = 'application/vnd.openxmlformats-officedocument.custom-properties+xml';

    private const CUSTOM_FMTID = '{D5CDD505-2E9C-101B-9397-08002B2CF9AE}';

    private const TWIP_TO_EMU = 635;

    private const DEFAULT_PAGE_WIDTH_TWIPS = 11906;

    private const DEFAULT_PAGE_HEIGHT_TWIPS = 16838;

    /**
     * @return array{width: int, height: int} ukuran halaman dalam twip
     */
    public function pageSize(string $bytes): array
    {
        $files = $this->readPackage($bytes);

        return $this->pageSizeFromDocument($this->requirePart($files, 'word/document.xml'));
    }

    /**
     * Baca payload referensi pola dari custom properties dokumen.
     */
    public function readPayload(string $bytes): ?PatternPayload
    {
        $files = $this->readPackage($bytes);
        $xml = $files['docProps/custom.xml'] ?? null;

        if ($xml === null) {
            return null;
        }

        $xpath = new DOMXPath($this->dom($xml));

        foreach ($xpath->query('//*[local-name()="property"]') ?: [] as $property) {
            if ($property->getAttribute('name') !== 'verimarkPattern') {
                continue;
            }

            try {
                return PatternPayload::decode(trim($property->textContent));
            } catch (InvalidArgumentException) {
                return null;
            }
        }

        return null;
    }

    /**
     * Ambil kembali PNG pola watermark dari media paket DOCX.
     */
    public function readPatternPng(string $bytes, string $docId): ?string
    {
        $files = $this->readPackage($bytes);
        $name = 'word/media/verimark-pattern-'.$docId.'.png';

        return $files[$name] ?? null;
    }

    /**
     * Baca penanda teks zero-width dari bagian document.xml.
     */
    public function readZeroWidth(string $bytes): ?ZeroWidthPayload
    {
        $files = $this->readPackage($bytes);

        return (new ZeroWidthWatermarker)->extract(
            $this->requirePart($files, 'word/document.xml'),
        );
    }

    /**
     * Terapkan seluruh lapisan watermark ke paket DOCX.
     */
    public function apply(
        string $bytes,
        string $patternPng,
        PatternPayload $payload,
        bool $zeroWidth = true,
    ): string {
        $files = $this->readPackage($bytes);
        $documentXml = $this->requirePart($files, 'word/document.xml');
        $page = $this->pageSizeFromDocument($documentXml);
        $emuWidth = $page['width'] * self::TWIP_TO_EMU;
        $emuHeight = $page['height'] * self::TWIP_TO_EMU;

        $mediaName = 'word/media/verimark-pattern-'.$payload->docId.'.png';

        foreach (array_keys($files) as $name) {
            if (preg_match('#^word/media/verimark-pattern-[A-Za-z0-9-]+\.png$#', $name) === 1) {
                unset($files[$name]);
            }
        }

        $files[$mediaName] = $patternPng;

        $document = $this->dom($documentXml);
        $documentRels = $this->relationships($files['word/_rels/document.xml.rels'] ?? null);

        $references = $this->defaultHeaderReferences($document, $documentRels);

        if ($references === []) {
            $headerPart = $this->nextPartName($files, 'word/header', '.xml');
            $relationshipId = $this->nextRelationshipId($documentRels);
            $this->addRelationship($documentRels, $relationshipId, self::HEADER_REL, basename($headerPart));
            $files[$headerPart] = $this->blankHeader();
            $references = [$relationshipId => $headerPart];
        }

        foreach ($references as $relationshipId => $headerPart) {
            $files[$headerPart] ??= $this->blankHeader();

            $headerRelsPart = $this->relationshipsPartFor($headerPart);
            $headerRels = $this->relationships($files[$headerRelsPart] ?? null);
            $this->removeVerimarkImageRelationships($headerRels);

            $imageId = $this->nextRelationshipId($headerRels);
            $this->addRelationship($headerRels, $imageId, self::IMAGE_REL, 'media/'.basename($mediaName));

            $docPrId = 1000 + (abs((int) crc32($payload->docId.$headerPart)) % 90000);
            $files[$headerPart] = $this->injectDrawing(
                $files[$headerPart],
                $emuWidth,
                $emuHeight,
                $imageId,
                $docPrId,
            );
            $files[$headerRelsPart] = $this->xml($headerRels);
        }

        $this->ensureHeaderReferenceOnSections($document, (string) array_key_first($references));

        $files['word/_rels/document.xml.rels'] = $this->xml($documentRels);
        $files['word/document.xml'] = $this->xml($document);

        if ($zeroWidth) {
            $textPayload = ZeroWidthPayload::fromPatternPayload($payload);
            $result = (new ZeroWidthWatermarker)->apply(
                $files['word/document.xml'],
                ZeroWidthCodec::frame($textPayload),
            );
            $files['word/document.xml'] = $result['xml'];
        }

        $files['docProps/custom.xml'] = $this->customProperties(
            $files['docProps/custom.xml'] ?? null,
            $payload,
            $zeroWidth,
        );

        $overrides = ['docProps/custom.xml' => self::CUSTOM_PROPS_CONTENT_TYPE];

        foreach (array_values($references) as $headerPart) {
            $overrides[$headerPart] = self::HEADER_CONTENT_TYPE;
        }

        $files['[Content_Types].xml'] = $this->ensureContentTypes(
            $this->requirePart($files, '[Content_Types].xml'),
            $overrides,
        );

        $files['_rels/.rels'] = $this->ensureCustomPropertiesRelationship(
            $this->requirePart($files, '_rels/.rels'),
        );

        return $this->writePackage($files);
    }

    /**
     * @param  array<string, string>  $files
     * @return array{width: int, height: int}
     */
    private function pageSizeFromDocument(string $xml): array
    {
        $dom = $this->dom($xml);
        $node = $this->xpath($dom, ['w' => self::W_NS])->query('//w:pgSz')->item(0);

        if ($node instanceof DOMElement) {
            $width = (int) $node->getAttributeNS(self::W_NS, 'w');
            $height = (int) $node->getAttributeNS(self::W_NS, 'h');

            if ($width > 0 && $height > 0) {
                return ['width' => $width, 'height' => $height];
            }
        }

        return ['width' => self::DEFAULT_PAGE_WIDTH_TWIPS, 'height' => self::DEFAULT_PAGE_HEIGHT_TWIPS];
    }

    /**
     * @return array<string, string> rId => nama bagian header
     */
    private function defaultHeaderReferences(DOMDocument $document, DOMDocument $documentRels): array
    {
        $xpath = $this->xpath($document, ['w' => self::W_NS, 'r' => self::R_NS]);
        $references = [];

        foreach ($xpath->query('//w:sectPr/w:headerReference[@w:type="default"]') ?: [] as $reference) {
            $relationshipId = $reference->getAttributeNS(self::R_NS, 'id');

            if ($relationshipId === '') {
                continue;
            }

            $target = $this->relationshipTarget($documentRels, $relationshipId);

            if ($target === null) {
                continue;
            }

            $target = ltrim($target, '/');
            $references[$relationshipId] = str_starts_with($target, 'word/') ? $target : 'word/'.$target;
        }

        return $references;
    }

    private function ensureHeaderReferenceOnSections(DOMDocument $document, string $relationshipId): void
    {
        $xpath = $this->xpath($document, ['w' => self::W_NS, 'r' => self::R_NS]);
        $sections = $xpath->query('//w:sectPr');

        if ($sections === false || $sections->length === 0) {
            throw new InvalidArgumentException('Dokumen tidak memiliki bagian halaman.');
        }

        foreach ($sections as $section) {
            $existing = $xpath->query('w:headerReference[@w:type="default"]', $section);

            if ($existing !== false && $existing->length > 0) {
                continue;
            }

            $reference = $document->createElementNS(self::W_NS, 'w:headerReference');
            $reference->setAttributeNS(self::W_NS, 'w:type', 'default');
            $reference->setAttributeNS(self::R_NS, 'r:id', $relationshipId);
            $section->insertBefore($reference, $section->firstChild);
        }
    }

    private function blankHeader(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\r\n"
            .'<w:hdr xmlns:w="'.self::W_NS.'" xmlns:r="'.self::R_NS.'" xmlns:wp="'.self::WP_NS.'" xmlns:a="'.self::A_NS.'" xmlns:pic="'.self::PIC_NS.'"/>';
    }

    private function injectDrawing(
        string $headerXml,
        int $emuWidth,
        int $emuHeight,
        string $imageId,
        int $docPrId,
    ): string {
        $dom = $this->dom($headerXml);
        $xpath = $this->xpath($dom, ['w' => self::W_NS, 'wp' => self::WP_NS]);
        $paragraphs = [];

        foreach ($xpath->query('//wp:docPr[@name="VeriMark Pattern"]') ?: [] as $marker) {
            $paragraph = $marker->parentNode;

            while ($paragraph !== null) {
                if ($paragraph instanceof DOMElement
                    && $paragraph->localName === 'p'
                    && $paragraph->namespaceURI === self::W_NS) {
                    break;
                }

                $paragraph = $paragraph->parentNode;
            }

            if ($paragraph instanceof DOMElement) {
                $paragraphs[] = $paragraph;
            }
        }

        foreach ($paragraphs as $paragraph) {
            $paragraph->parentNode?->removeChild($paragraph);
        }

        $fragment = $dom->createDocumentFragment();

        if (! $fragment->appendXML($this->drawingXml($emuWidth, $emuHeight, $imageId, $docPrId))) {
            throw new InvalidArgumentException('Gagal menyusun lapisan watermark pada header.');
        }

        $dom->documentElement->appendChild($fragment);

        return $this->xml($dom);
    }

    private function drawingXml(int $emuWidth, int $emuHeight, string $imageId, int $docPrId): string
    {
        return '<w:p xmlns:w="'.self::W_NS.'" xmlns:r="'.self::R_NS.'" xmlns:wp="'.self::WP_NS.'" xmlns:a="'.self::A_NS.'" xmlns:pic="'.self::PIC_NS.'">'
            .'<w:r><w:drawing>'
            .'<wp:anchor behindDoc="1" distT="0" distB="0" distL="0" distR="0" simplePos="0" locked="0" layoutInCell="1" allowOverlap="1" relativeHeight="0">'
            .'<wp:simplePos x="0" y="0"/>'
            .'<wp:positionH relativeFrom="page"><wp:posOffset>0</wp:posOffset></wp:positionH>'
            .'<wp:positionV relativeFrom="page"><wp:posOffset>0</wp:posOffset></wp:positionV>'
            .'<wp:extent cx="'.$emuWidth.'" cy="'.$emuHeight.'"/>'
            .'<wp:effectExtent l="0" t="0" r="0" b="0"/>'
            .'<wp:wrapNone/>'
            .'<wp:docPr id="'.$docPrId.'" name="VeriMark Pattern"/>'
            .'<wp:cNvGraphicFramePr/>'
            .'<a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            .'<pic:pic><pic:nvPicPr><pic:cNvPr id="0" name="verimark-pattern.png"/><pic:cNvPicPr/></pic:nvPicPr>'
            .'<pic:blipFill><a:blip r:embed="'.$imageId.'"><a:alphaModFix amt="0"/></a:blip><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
            .'<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="'.$emuWidth.'" cy="'.$emuHeight.'"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr>'
            .'</pic:pic></a:graphicData></a:graphic></wp:anchor></w:drawing></w:r></w:p>';
    }

    private function customProperties(?string $xml, PatternPayload $payload, bool $zeroWidth): string
    {
        if ($xml === null || trim($xml) === '') {
            $dom = new DOMDocument('1.0', 'UTF-8');
            $dom->appendChild($dom->createElementNS(self::CP_NS, 'Properties'));
        } else {
            $dom = $this->dom($xml);
        }

        $root = $dom->documentElement;
        $xpath = new DOMXPath($dom);
        $nextPid = 2;

        if (! $root->hasAttribute('xmlns:vt')) {
            $root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:vt', self::VT_NS);
        }

        $existing = [];

        foreach ($xpath->query('//*[local-name()="property"]') ?: [] as $property) {
            $name = strtolower($property->getAttribute('name'));

            if (str_starts_with($name, 'verimark')) {
                $existing[] = $property;

                continue;
            }

            $nextPid = max($nextPid, ((int) $property->getAttribute('pid')) + 1);
        }

        foreach ($existing as $property) {
            $root->removeChild($property);
        }

        $values = [
            'verimarkDocId' => $payload->docId,
            'verimarkOwner' => $payload->owner,
            'verimarkRecipient' => $payload->recipient,
            'verimarkIssuedAt' => $payload->issuedAt,
            'verimarkPattern' => $payload->encode(),
            'verimarkPatternWidth' => (string) $payload->width,
            'verimarkPatternHeight' => (string) $payload->height,
            'verimarkZeroWidth' => $zeroWidth ? '1' : '0',
        ];

        foreach ($values as $name => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $property = $dom->createElementNS(self::CP_NS, 'property');
            $property->setAttribute('fmtid', self::CUSTOM_FMTID);
            $property->setAttribute('pid', (string) $nextPid++);
            $property->setAttribute('name', $name);

            $valueNode = $dom->createElementNS(self::VT_NS, 'vt:lpwstr');
            $valueNode->appendChild($dom->createTextNode($value));
            $property->appendChild($valueNode);
            $root->appendChild($property);
        }

        return $this->xml($dom);
    }

    /**
     * @param  array<string, string>  $overrides  nama bagian => content type
     */
    private function ensureContentTypes(string $xml, array $overrides): string
    {
        $dom = $this->dom($xml);
        $root = $dom->documentElement;
        $xpath = new DOMXPath($dom);

        $hasPng = false;

        foreach ($xpath->query('//*[local-name()="Default"]') ?: [] as $default) {
            if (strtolower($default->getAttribute('Extension')) === 'png') {
                $hasPng = true;

                break;
            }
        }

        if (! $hasPng) {
            $default = $dom->createElementNS(self::CT_NS, 'Default');
            $default->setAttribute('Extension', 'png');
            $default->setAttribute('ContentType', 'image/png');
            $root->insertBefore($default, $root->firstChild);
        }

        foreach ($overrides as $partName => $contentType) {
            $partName = '/'.ltrim($partName, '/');
            $existing = null;

            foreach ($xpath->query('//*[local-name()="Override"]') ?: [] as $override) {
                if ($override->getAttribute('PartName') === $partName) {
                    $existing = $override;

                    break;
                }
            }

            if ($existing instanceof DOMElement) {
                $existing->setAttribute('ContentType', $contentType);

                continue;
            }

            $override = $dom->createElementNS(self::CT_NS, 'Override');
            $override->setAttribute('PartName', $partName);
            $override->setAttribute('ContentType', $contentType);
            $root->appendChild($override);
        }

        return $this->xml($dom);
    }

    private function ensureCustomPropertiesRelationship(string $xml): string
    {
        $dom = $this->relationships($xml);
        $xpath = $this->xpath($dom, ['rel' => self::REL_NS]);

        foreach ($xpath->query('//rel:Relationship') ?: [] as $relationship) {
            if ($relationship->getAttribute('Type') === self::CUSTOM_PROPS_REL) {
                return $this->xml($dom);
            }
        }

        $this->addRelationship($dom, $this->nextRelationshipId($dom), self::CUSTOM_PROPS_REL, 'docProps/custom.xml');

        return $this->xml($dom);
    }

    private function removeVerimarkImageRelationships(DOMDocument $relationships): void
    {
        $xpath = $this->xpath($relationships, ['rel' => self::REL_NS]);

        foreach ($xpath->query('//rel:Relationship') ?: [] as $relationship) {
            if (str_contains($relationship->getAttribute('Target'), 'verimark-pattern-')) {
                $relationship->parentNode?->removeChild($relationship);
            }
        }
    }

    private function relationships(?string $xml): DOMDocument
    {
        if ($xml === null || trim($xml) === '') {
            $dom = new DOMDocument('1.0', 'UTF-8');
            $dom->appendChild($dom->createElementNS(self::REL_NS, 'Relationships'));

            return $dom;
        }

        return $this->dom($xml);
    }

    private function addRelationship(DOMDocument $relationships, string $id, string $type, string $target): void
    {
        $element = $relationships->createElementNS(self::REL_NS, 'Relationship');
        $element->setAttribute('Id', $id);
        $element->setAttribute('Type', $type);
        $element->setAttribute('Target', $target);
        $relationships->documentElement->appendChild($element);
    }

    private function relationshipTarget(DOMDocument $relationships, string $relationshipId): ?string
    {
        $xpath = $this->xpath($relationships, ['rel' => self::REL_NS]);
        $node = $xpath->query('//rel:Relationship[@Id="'.$relationshipId.'"]')->item(0);

        return $node instanceof DOMElement ? $node->getAttribute('Target') : null;
    }

    private function nextRelationshipId(DOMDocument $relationships): string
    {
        $xpath = $this->xpath($relationships, ['rel' => self::REL_NS]);
        $max = 0;

        foreach ($xpath->query('//rel:Relationship') ?: [] as $relationship) {
            if (preg_match('/^rId(\d+)$/', $relationship->getAttribute('Id'), $matches) === 1) {
                $max = max($max, (int) $matches[1]);
            }
        }

        return 'rId'.($max + 1);
    }

    /**
     * @param  array<string, string>  $files
     */
    private function nextPartName(array $files, string $prefix, string $extension): string
    {
        for ($index = 1; $index <= 500; $index++) {
            $name = $prefix.$index.$extension;

            if (! isset($files[$name])) {
                return $name;
            }
        }

        throw new RuntimeException('Tidak ada nama bagian header yang tersedia.');
    }

    private function relationshipsPartFor(string $part): string
    {
        $segments = explode('/', $part);
        $file = array_pop($segments);

        return implode('/', $segments).'/_rels/'.$file.'.rels';
    }

    /**
     * @param  array<string, string>  $files
     */
    private function requirePart(array $files, string $name): string
    {
        if (! isset($files[$name])) {
            throw new InvalidArgumentException('Paket DOCX tidak lengkap: bagian '.$name.' tidak ditemukan.');
        }

        return $files[$name];
    }

    private function dom(string $xml): DOMDocument
    {
        $dom = new DOMDocument;
        $dom->preserveWhiteSpace = true;
        $dom->formatOutput = false;

        if (! @$dom->loadXML($xml, LIBXML_NONET)) {
            throw new InvalidArgumentException('Bagian XML dokumen tidak valid.');
        }

        return $dom;
    }

    private function xml(DOMDocument $dom): string
    {
        $xml = $dom->saveXML();

        if ($xml === false) {
            throw new RuntimeException('Gagal menyusun ulang bagian XML DOCX.');
        }

        return $xml;
    }

    /**
     * @param  array<string, string>  $namespaces
     */
    private function xpath(DOMDocument $dom, array $namespaces): DOMXPath
    {
        $xpath = new DOMXPath($dom);

        foreach ($namespaces as $prefix => $uri) {
            $xpath->registerNamespace($prefix, $uri);
        }

        return $xpath;
    }

    /**
     * @return array<string, string>
     */
    private function readPackage(string $bytes): array
    {
        if ($bytes === '') {
            throw new InvalidArgumentException('Berkas DOCX kosong.');
        }

        $path = tempnam(sys_get_temp_dir(), 'verimark-docx-in');

        if ($path === false) {
            throw new RuntimeException('Gagal menyiapkan berkas sementara.');
        }

        file_put_contents($path, $bytes);

        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            @unlink($path);

            throw new InvalidArgumentException('Berkas DOCX tidak dapat dibaca.');
        }

        $files = [];

        try {
            $maxEntries = (int) config('document.max_zip_entries');
            $maxEntry = (int) config('document.max_zip_entry_bytes');
            $maxTotal = (int) config('document.max_zip_uncompressed_bytes');
            $total = 0;

            if ($zip->numFiles > $maxEntries) {
                throw new InvalidArgumentException('Struktur DOCX terlalu kompleks untuk diproses.');
            }

            for ($index = 0; $index < $zip->numFiles; $index++) {
                $name = $zip->getNameIndex($index);

                if ($name === false || str_ends_with($name, '/')) {
                    continue;
                }

                $content = $zip->getFromIndex($index);

                if ($content === false) {
                    throw new InvalidArgumentException('Salah satu bagian DOCX tidak dapat dibaca.');
                }

                $bytesInEntry = strlen($content);

                if ($bytesInEntry > $maxEntry) {
                    throw new InvalidArgumentException('Salah satu bagian DOCX terlalu besar untuk diproses.');
                }

                $total += $bytesInEntry;

                if ($total > $maxTotal) {
                    throw new InvalidArgumentException('Isi DOCX melebihi batas pemrosesan.');
                }

                $files[$name] = $content;
            }
        } finally {
            $zip->close();
            @unlink($path);
        }

        return $files;
    }

    /**
     * @param  array<string, string>  $files
     */
    private function writePackage(array $files): string
    {
        $ordered = [];

        foreach (['[Content_Types].xml', '_rels/.rels'] as $first) {
            if (isset($files[$first])) {
                $ordered[$first] = $files[$first];
                unset($files[$first]);
            }
        }

        $ordered += $files;

        $path = tempnam(sys_get_temp_dir(), 'verimark-docx-out');

        if ($path === false) {
            throw new RuntimeException('Gagal menyiapkan berkas sementara.');
        }

        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($path);

            throw new RuntimeException('Gagal menyusun paket DOCX.');
        }

        try {
            foreach ($ordered as $name => $content) {
                if ($zip->addFromString($name, $content) === false) {
                    throw new RuntimeException('Gagal menulis bagian '.$name.' pada paket DOCX.');
                }
            }
        } finally {
            $zip->close();
        }

        $bytes = file_get_contents($path);
        @unlink($path);

        if ($bytes === false) {
            throw new RuntimeException('Gagal membaca hasil paket DOCX.');
        }

        return $bytes;
    }
}

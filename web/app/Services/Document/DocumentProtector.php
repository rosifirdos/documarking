<?php

namespace App\Services\Document;

use App\Services\Document\Docx\DocxWatermarker;
use App\Services\Document\Pdf\PdfWatermarker;
use App\Services\Document\ZeroWidth\ZeroWidthPayload;
use App\Services\Image\Raster;
use InvalidArgumentException;
use RuntimeException;

/**
 * Orkestrator watermark dokumen: menyiapkan pola logo transparan, menyisipkan
 * lapisan watermark, dan menerbitkan record registry.
 *
 * Registry menyimpan hash berkas asli dan hasil, sehingga verifikasi tidak
 * bergantung pada dokumen itu sendiri.
 */
final class DocumentProtector
{
    private const PDF_PAGE_WIDTH = 210.0;

    private const PDF_PAGE_HEIGHT = 297.0;

    public function __construct(
        private readonly DocumentRegistry $registry = new DocumentRegistry,
        private readonly DocxWatermarker $docx = new DocxWatermarker,
        private readonly PdfWatermarker $pdf = new PdfWatermarker,
    ) {}

    /**
     * @param  array{owner?: ?string, recipient?: ?string, name?: ?string}  $meta
     * @return array{
     *     type: DocumentType,
     *     bytes: string,
     *     payload: PatternPayload,
     *     zero_width: ?ZeroWidthPayload,
     *     record: array<string, mixed>
     * }
     */
    public function protect(string $path, string $logoPath, array $meta = [], bool $zeroWidth = true): array
    {
        $type = DocumentType::detect($path);

        if ($type === null) {
            throw new InvalidArgumentException('Berkas bukan PDF atau DOCX yang dikenali.');
        }

        $bytes = $this->readFile($path, 'Dokumen');
        $logo = Raster::load($logoPath);
        Raster::guardPixelBudget($logo, (int) config('watermark.max_pixels'));

        $logoBytes = $this->readFile($logoPath, 'Logo');
        $page = match ($type) {
            DocumentType::Docx => $this->docx->pageSize($bytes),
            DocumentType::Pdf => ['width' => self::PDF_PAGE_WIDTH, 'height' => self::PDF_PAGE_HEIGHT],
        };

        [$width, $height] = PatternImage::dimensions(
            (float) $page['width'],
            (float) $page['height'],
            (int) config('document.pattern_edge'),
        );

        $pattern = PatternImage::render($logo, $width, $height);
        imagedestroy($logo);

        $docId = $this->registry->newId();
        $issuedAt = now()->toIso8601String();

        $payload = new PatternPayload(
            $docId,
            $width,
            $height,
            $pattern['hash'],
            PatternImage::logoFingerprint($logoBytes),
            $issuedAt,
            $meta['owner'] ?? null,
            $meta['recipient'] ?? null,
        );

        $textMarker = null;

        $output = match ($type) {
            DocumentType::Docx => $this->docx->apply($bytes, $pattern['png'], $payload, $zeroWidth),
            DocumentType::Pdf => $this->pdf->apply($bytes, $pattern['png'], $payload),
        };

        $stored = match ($type) {
            DocumentType::Docx => $this->docx->readPayload($output),
            DocumentType::Pdf => $this->pdf->readPayload($output),
        };

        if ($stored?->docId !== $docId) {
            throw new RuntimeException('Payload watermark gagal ditanam pada dokumen.');
        }

        if ($type === DocumentType::Docx) {
            $textMarker = $this->docx->readZeroWidth($output);
        }

        $record = $this->registry->issue([
            'docId' => $docId,
            'issuedAt' => $issuedAt,
            'type' => $type->value,
            'owner' => $payload->owner,
            'recipient' => $payload->recipient,
            'original' => [
                'name' => $meta['name'] ?? basename($path),
                'bytes' => strlen($bytes),
                'sha256' => hash('sha256', $bytes),
            ],
            'protected' => [
                'bytes' => strlen($output),
                'sha256' => hash('sha256', $output),
            ],
            'pattern' => [
                'width' => $width,
                'height' => $height,
                'sha256' => $pattern['hash'],
                'logo' => $payload->logoHash,
            ],
            'zeroWidth' => [
                'requested' => $type === DocumentType::Docx && $zeroWidth,
                'embedded' => $textMarker !== null,
            ],
        ]);

        return [
            'type' => $type,
            'bytes' => $output,
            'payload' => $payload,
            'zero_width' => $textMarker,
            'record' => $record,
        ];
    }

    private function readFile(string $path, string $label): string
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new InvalidArgumentException($label.' tidak ditemukan.');
        }

        $bytes = file_get_contents($path);

        if ($bytes === false || $bytes === '') {
            throw new InvalidArgumentException($label.' tidak dapat dibaca.');
        }

        return $bytes;
    }
}

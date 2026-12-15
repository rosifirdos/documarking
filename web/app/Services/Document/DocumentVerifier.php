<?php

namespace App\Services\Document;

use App\Services\Document\Docx\DocxWatermarker;
use App\Services\Document\Pdf\PdfWatermarker;
use App\Services\Document\ZeroWidth\ZeroWidthPayload;
use App\Services\Image\Raster;
use App\Services\Image\Watermark;
use InvalidArgumentException;

/**
 * Verifikasi keaslian dokumen.
 *
 * Dua indikator dihitung terpisah: kondisi pola watermark (BER) dan integritas
 * berkas (SHA-256 terhadap registry). Status akhir hanya VERIFIED bila
 * keduanya utuh; payload yang tidak terdaftar selalu UNREGISTERED.
 */
final class DocumentVerifier
{
    public const STATUS_VERIFIED = 'VERIFIED';

    public const STATUS_TAMPERED = 'TAMPERED';

    public const STATUS_UNREGISTERED = 'UNREGISTERED';

    public const WATERMARK_INTACT = 'INTACT';

    public const WATERMARK_DAMAGED = 'DAMAGED';

    public const WATERMARK_MISSING = 'MISSING';

    public const FILE_MATCH = 'MATCH';

    public const FILE_MISMATCH = 'MISMATCH';

    public const FILE_UNKNOWN = 'UNKNOWN';

    public function __construct(
        private readonly DocumentRegistry $registry = new DocumentRegistry,
        private readonly DocxWatermarker $docx = new DocxWatermarker,
        private readonly PdfWatermarker $pdf = new PdfWatermarker,
    ) {}

    /**
     * @return array{
     *     status: string,
     *     type: string,
     *     doc_id: ?string,
     *     payload: ?array<string, int|string>,
     *     registry: ?array<string, mixed>,
     *     watermark: array<string, mixed>,
     *     file: array<string, mixed>,
     *     zero_width: ?array<string, mixed>,
     *     notes: list<string>
     * }
     */
    public function verify(string $path, string $logoPath): array
    {
        $type = DocumentType::detect($path);

        if ($type === null) {
            throw new InvalidArgumentException('Berkas bukan PDF atau DOCX yang dikenali.');
        }

        $bytes = $this->readFile($path, 'Dokumen');
        $payload = $this->payloadOf($type, $bytes);
        $textMarker = $type === DocumentType::Docx ? $this->docx->readZeroWidth($bytes) : null;

        if ($payload === null) {
            return $this->result(
                status: self::STATUS_UNREGISTERED,
                type: $type,
                payload: null,
                registry: null,
                watermark: $this->missingWatermark(),
                file: $this->fileStatus($bytes, null),
                zeroWidth: $this->zeroWidthReport($textMarker, null),
                notes: ['Dokumen tidak membawa payload watermark VeriMark.'],
            );
        }

        $record = $this->registry->find($payload->docId);

        if ($record === null) {
            return $this->result(
                status: self::STATUS_UNREGISTERED,
                type: $type,
                payload: $payload,
                registry: null,
                watermark: $this->inspectWatermark($type, $bytes, $payload, $logoPath),
                file: $this->fileStatus($bytes, null),
                zeroWidth: $this->zeroWidthReport($textMarker, null),
                notes: ['Payload ditemukan, tetapi ID dokumen tidak ada di registry.'],
            );
        }

        $watermark = $this->inspectWatermark($type, $bytes, $payload, $logoPath);
        $file = $this->fileStatus($bytes, $record);
        $notes = [];

        if ($watermark['status'] === self::WATERMARK_MISSING) {
            $notes[] = 'Pola watermark tidak ditemukan di dalam dokumen.';
        } elseif ($watermark['status'] === self::WATERMARK_DAMAGED) {
            $notes[] = $watermark['logo_mismatch']
                ? 'Logo yang diunggah berbeda dari logo saat penerbitan.'
                : 'Pola watermark berubah (BER '.number_format((float) $watermark['ber'], 2, ',', '.').'%).';
        }

        if ($file['status'] === self::FILE_MISMATCH) {
            $notes[] = 'Isi berkas berbeda dari arsip registry (hash tidak cocok).';
        }

        $verified = $watermark['status'] === self::WATERMARK_INTACT
            && $file['status'] === self::FILE_MATCH;

        if ($verified) {
            $notes[] = 'Pola watermark utuh dan hash berkas cocok dengan registry.';
        }

        return $this->result(
            status: $verified ? self::STATUS_VERIFIED : self::STATUS_TAMPERED,
            type: $type,
            payload: $payload,
            registry: $record,
            watermark: $watermark,
            file: $file,
            zeroWidth: $this->zeroWidthReport($textMarker, $record),
            notes: $notes,
        );
    }

    private function payloadOf(DocumentType $type, string $bytes): ?PatternPayload
    {
        return match ($type) {
            DocumentType::Docx => $this->docx->readPayload($bytes),
            DocumentType::Pdf => $this->pdf->readPayload($bytes),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function inspectWatermark(
        DocumentType $type,
        string $bytes,
        PatternPayload $payload,
        string $logoPath,
    ): array {
        $patternPng = match ($type) {
            DocumentType::Docx => $this->docx->readPatternPng($bytes, $payload->docId),
            DocumentType::Pdf => $this->pdf->readPatternPng($bytes),
        };

        if ($patternPng === null) {
            return $this->missingWatermark();
        }

        $extracted = PatternImage::bitsFromPng($patternPng);

        if ($extracted['width'] !== $payload->width || $extracted['height'] !== $payload->height) {
            return $this->damagedWatermark(
                $extracted['width'],
                $extracted['height'],
                null,
                null,
                null,
                false,
            );
        }

        $logoBytes = $this->readFile($logoPath, 'Logo');

        if (PatternImage::logoFingerprint($logoBytes) !== $payload->logoHash) {
            return $this->damagedWatermark(
                $payload->width,
                $payload->height,
                null,
                null,
                null,
                true,
            );
        }

        $logo = Raster::load($logoPath);
        $reference = Watermark::pattern($logo, $payload->width, $payload->height);
        imagedestroy($logo);

        if (strlen($reference) !== strlen($extracted['bits'])) {
            return $this->damagedWatermark(
                $payload->width,
                $payload->height,
                null,
                null,
                null,
                false,
            );
        }

        $xor = $extracted['bits'] ^ $reference;
        $tampered = substr_count($xor, "\1");
        $total = strlen($reference);

        return [
            'status' => $tampered === 0 ? self::WATERMARK_INTACT : self::WATERMARK_DAMAGED,
            'ber' => $tampered / $total * 100.0,
            'tampered_bits' => $tampered,
            'total_bits' => $total,
            'width' => $payload->width,
            'height' => $payload->height,
            'xor' => $xor,
            'logo_mismatch' => false,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $record
     * @return array<string, mixed>
     */
    private function fileStatus(string $bytes, ?array $record): array
    {
        $hash = hash('sha256', $bytes);
        $expected = $record['protected']['sha256'] ?? null;

        if (! is_string($expected)) {
            return [
                'status' => self::FILE_UNKNOWN,
                'sha256' => $hash,
                'registry_sha256' => null,
                'bytes' => strlen($bytes),
            ];
        }

        return [
            'status' => hash_equals($expected, $hash) ? self::FILE_MATCH : self::FILE_MISMATCH,
            'sha256' => $hash,
            'registry_sha256' => $expected,
            'bytes' => strlen($bytes),
        ];
    }

    /**
     * @param  array<string, mixed>|null  $record
     * @return array<string, mixed>|null
     */
    private function zeroWidthReport(?ZeroWidthPayload $payload, ?array $record): ?array
    {
        $requested = (bool) ($record['zeroWidth']['requested'] ?? false);

        if ($payload === null && ! $requested) {
            return null;
        }

        return [
            'present' => $payload !== null,
            'requested' => $requested,
            'doc_id' => $payload?->docId,
            'recipient_hash' => $payload?->recipientHash,
            'issued_at' => $payload?->issuedAt,
            'logo_fingerprint' => $payload?->logoFingerprint,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function missingWatermark(): array
    {
        return [
            'status' => self::WATERMARK_MISSING,
            'ber' => null,
            'tampered_bits' => null,
            'total_bits' => null,
            'width' => null,
            'height' => null,
            'xor' => null,
            'logo_mismatch' => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function damagedWatermark(
        int $width,
        int $height,
        ?float $ber,
        ?int $tampered,
        ?int $total,
        bool $logoMismatch,
    ): array {
        return [
            'status' => self::WATERMARK_DAMAGED,
            'ber' => $ber,
            'tampered_bits' => $tampered,
            'total_bits' => $total,
            'width' => $width,
            'height' => $height,
            'xor' => null,
            'logo_mismatch' => $logoMismatch,
        ];
    }

    /**
     * @param  array<string, mixed>  $watermark
     * @param  array<string, mixed>  $file
     * @param  array<string, mixed>|null  $zeroWidth
     * @param  list<string>  $notes
     * @return array<string, mixed>
     */
    private function result(
        string $status,
        DocumentType $type,
        ?PatternPayload $payload,
        ?array $registry,
        array $watermark,
        array $file,
        ?array $zeroWidth,
        array $notes,
    ): array {
        return [
            'status' => $status,
            'type' => $type->value,
            'doc_id' => $payload?->docId,
            'payload' => $payload?->toArray(),
            'registry' => $registry,
            'watermark' => $watermark,
            'file' => $file,
            'zero_width' => $zeroWidth,
            'notes' => $notes,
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

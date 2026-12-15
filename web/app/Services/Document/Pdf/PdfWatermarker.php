<?php

namespace App\Services\Document\Pdf;

use App\Services\Document\PatternPayload;
use InvalidArgumentException;
use RuntimeException;
use setasign\Fpdi\Tcpdf\Fpdi;
use Throwable;

/**
 * Menyisipkan watermark logo tak terlihat ke PDF.
 *
 * Setiap halaman diimpor ulang dengan FPDI, lalu ditimpa gambar pola logo yang
 * seluruhnya transparan (PNG alpha 0). Payload referensi disimpan pada XMP
 * metadata dan pola asli dilampirkan sebagai embedded file agar dapat diuji
 * ulang saat verifikasi.
 */
final class PdfWatermarker
{
    private const XMP_NAMESPACE = 'https://verimark.app/ns/1.0/';

    public function pageCount(string $bytes): int
    {
        $path = $this->temporaryPath($bytes);

        try {
            return (new Fpdi)->setSourceFile($path);
        } catch (Throwable $exception) {
            throw new InvalidArgumentException('Berkas PDF tidak dapat dibaca.', 0, $exception);
        } finally {
            @unlink($path);
        }
    }

    public function apply(string $bytes, string $patternPng, PatternPayload $payload): string
    {
        $path = $this->temporaryPath($bytes);

        try {
            $pdf = $this->document();
            $pageCount = $pdf->setSourceFile($path);

            $maxPages = (int) config('document.max_pages');

            if ($maxPages > 0 && $pageCount > $maxPages) {
                throw new InvalidArgumentException(sprintf(
                    'PDF memiliki %d halaman, melebihi batas %d halaman.',
                    $pageCount,
                    $maxPages,
                ));
            }

            for ($page = 1; $page <= $pageCount; $page++) {
                $template = $pdf->importPage($page);
                $size = $pdf->getTemplateSize($template);

                $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                $pdf->useTemplate($template, 0, 0);

                $pdf->Image(
                    '@'.$patternPng,
                    0,
                    0,
                    $size['width'],
                    $size['height'],
                    'PNG',
                    '',
                    '',
                    true,
                    300,
                    '',
                    false,
                    false,
                    0,
                    false,
                    false,
                    false,
                );
            }

            $this->applyMetadata($pdf, $payload, $patternPng);

            return $pdf->getPDFData();
        } catch (InvalidArgumentException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new InvalidArgumentException(
                'PDF tidak dapat diproses. Pastikan berkas tidak terenkripsi dan tidak rusak.',
                0,
                $exception,
            );
        } finally {
            @unlink($path);
        }
    }

    /**
     * Baca payload referensi dari XMP metadata.
     */
    public function readPayload(string $bytes): ?PatternPayload
    {
        if (preg_match('#<verimark:payload>([A-Za-z0-9_-]+)</verimark:payload>#', $bytes, $matches) !== 1) {
            return null;
        }

        try {
            return PatternPayload::decode($matches[1]);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    /**
     * Ambil kembali PNG pola yang dilampirkan sebagai embedded file.
     */
    public function readPatternPng(string $bytes): ?string
    {
        if (preg_match(
            '#<<\s*/Type\s*/EmbeddedFile\b(?<dict>.*?)>>\s*stream\r?\n#s',
            $bytes,
            $matches,
            PREG_OFFSET_CAPTURE,
        ) !== 1) {
            return null;
        }

        $dictionary = $matches['dict'][0];

        if (preg_match('#/Length\s+(\d+)#', $dictionary, $length) !== 1) {
            return null;
        }

        $start = $matches[0][1] + strlen($matches[0][0]);
        $data = substr($bytes, $start, (int) $length[1]);

        if (strlen($data) !== (int) $length[1]) {
            return null;
        }

        if (str_contains($dictionary, '/FlateDecode')) {
            $inflated = @gzuncompress($data);

            return $inflated === false ? null : $inflated;
        }

        return $data;
    }

    private function document(): Fpdi
    {
        $pdf = new Fpdi('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('VeriMark');
        $pdf->SetPrintHeader(false);
        $pdf->SetPrintFooter(false);
        $pdf->SetAutoPageBreak(false);
        $pdf->SetMargins(0, 0, 0);
        $pdf->SetCellPadding(0);
        $pdf->setCompression(true);

        return $pdf;
    }

    private function applyMetadata(Fpdi $pdf, PatternPayload $payload, string $patternPng): void
    {
        $pdf->SetAuthor($payload->owner ?? 'VeriMark');
        $pdf->SetTitle('Dokumen terlindungi VeriMark');

        $pdf->setExtraXMP(
            '<rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#">'
            .'<rdf:Description rdf:about="" xmlns:verimark="'.self::XMP_NAMESPACE.'">'
            .'<verimark:docId>'.$this->escapeXml($payload->docId).'</verimark:docId>'
            .'<verimark:payload>'.$payload->encode().'</verimark:payload>'
            .'<verimark:patternWidth>'.$payload->width.'</verimark:patternWidth>'
            .'<verimark:patternHeight>'.$payload->height.'</verimark:patternHeight>'
            .'</rdf:Description></rdf:RDF>',
        );

        $pdf->EmbedFileFromString('verimark-pattern.png', $patternPng);
    }

    private function escapeXml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function temporaryPath(string $bytes): string
    {
        if ($bytes === '') {
            throw new InvalidArgumentException('Berkas PDF kosong.');
        }

        $path = tempnam(sys_get_temp_dir(), 'verimark-pdf');

        if ($path === false || file_put_contents($path, $bytes) === false) {
            throw new RuntimeException('Gagal menyiapkan berkas PDF sementara.');
        }

        return $path;
    }
}

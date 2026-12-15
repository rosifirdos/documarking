<?php

namespace Tests\Support;

use TCPDF;

/**
 * Pembuat berkas PDF minimal untuk pengujian watermark dokumen.
 */
final class PdfFixture
{
    public static function bytes(int $pages = 2, string $heading = 'Kontrak kerja sama ini dibuat pada hari Senin.'): string
    {
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('VeriMark Fixture');
        $pdf->SetPrintHeader(false);
        $pdf->SetPrintFooter(false);
        $pdf->SetMargins(10, 10, 10);
        $pdf->SetAutoPageBreak(true, 10);

        for ($page = 1; $page <= $pages; $page++) {
            $pdf->AddPage();
            $pdf->SetFont('helvetica', '', 12);
            $pdf->Write(6, $heading.' Halaman '.$page.'.');
        }

        return $pdf->getPDFData();
    }
}

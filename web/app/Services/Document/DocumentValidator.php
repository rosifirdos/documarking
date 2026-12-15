<?php

namespace App\Services\Document;

use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use ZipArchive;

/**
 * Validasi unggahan dokumen: ukuran, jenis berkas yang sebenarnya, dan
 * batas paket OOXML untuk mencegah zip-bomb.
 */
final class DocumentValidator
{
    public function validate(UploadedFile $file): DocumentType
    {
        if (! $file->isValid()) {
            throw new InvalidArgumentException('Berkas gagal diunggah. Silakan coba lagi.');
        }

        $size = (int) $file->getSize();
        $max = (int) config('document.max_bytes');

        if ($size <= 0) {
            throw new InvalidArgumentException('Berkas dokumen kosong.');
        }

        if ($size > $max) {
            throw new InvalidArgumentException(
                'Ukuran dokumen maksimal '.$this->megabytes($max).' MB.'
            );
        }

        $path = (string) $file->getRealPath();
        $type = DocumentType::detect($path);

        if ($type === null) {
            throw new InvalidArgumentException('Format dokumen harus PDF atau DOCX.');
        }

        if ($type === DocumentType::Docx) {
            $this->assertSafePackage($path);
        }

        return $type;
    }

    /**
     * DOCX adalah arsip ZIP: batasi jumlah entry dan ukuran hasil dekompresi.
     */
    private function assertSafePackage(string $path): void
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw new InvalidArgumentException('Berkas DOCX tidak dapat dibaca.');
        }

        try {
            $maxEntries = (int) config('document.max_zip_entries');
            $maxEntry = (int) config('document.max_zip_entry_bytes');
            $maxTotal = (int) config('document.max_zip_uncompressed_bytes');

            if ($zip->numFiles > $maxEntries) {
                throw new InvalidArgumentException('Struktur DOCX terlalu kompleks untuk diproses.');
            }

            $total = 0;

            for ($index = 0; $index < $zip->numFiles; $index++) {
                $stat = $zip->statIndex($index);

                if ($stat === false) {
                    continue;
                }

                $bytes = (int) $stat['size'];

                if ($bytes > $maxEntry) {
                    throw new InvalidArgumentException('Salah satu bagian DOCX terlalu besar untuk diproses.');
                }

                $total += $bytes;

                if ($total > $maxTotal) {
                    throw new InvalidArgumentException('Isi DOCX melebihi batas pemrosesan.');
                }
            }
        } finally {
            $zip->close();
        }
    }

    private function megabytes(int $bytes): string
    {
        $value = $bytes / (1024 * 1024);

        return rtrim(rtrim(number_format($value, 1, ',', '.'), '0'), ',');
    }
}

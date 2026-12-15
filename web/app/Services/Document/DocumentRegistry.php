<?php

namespace App\Services\Document;

use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use RuntimeException;

/**
 * Registry dokumen berbasis berkas JSON, satu record per docId.
 *
 * Registry bersifat permanen dan menjadi acuan verifikasi keaslian: menyimpan
 * hash berkas asli & terlindungi, pemilik, penerima, dan waktu penerbitan.
 */
final class DocumentRegistry
{
    /**
     * Terbitkan record baru. Bila docId tidak diberikan, ID unik dibuat dan
     * dijamin belum dipakai.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function issue(array $attributes = []): array
    {
        $docId = isset($attributes['docId'])
            ? (string) $attributes['docId']
            : $this->newId();

        DocumentId::assertValid($docId);

        $record = array_merge([
            'docId' => $docId,
            'issuedAt' => now()->toIso8601String(),
        ], $attributes);

        $record['docId'] = $docId;

        $this->save($docId, $record);

        return $record;
    }

    /**
     * @param  array<string, mixed>  $record
     */
    public function save(string $docId, array $record): void
    {
        DocumentId::assertValid($docId);

        $record['docId'] = $docId;

        $json = json_encode(
            $record,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );

        $path = $this->path($docId);
        File::ensureDirectoryExists(dirname($path));

        $temporary = $path.'.tmp.'.bin2hex(random_bytes(4));

        if (file_put_contents($temporary, $json, LOCK_EX) === false) {
            throw new RuntimeException('Gagal menulis record dokumen.');
        }

        if (! @rename($temporary, $path)) {
            @unlink($temporary);

            throw new RuntimeException('Gagal menyimpan record dokumen.');
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(string $docId): ?array
    {
        if (! DocumentId::isValid($docId)) {
            return null;
        }

        $path = $this->path($docId);

        if (! is_file($path)) {
            return null;
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : null;
    }

    public function exists(string $docId): bool
    {
        return DocumentId::isValid($docId) && is_file($this->path($docId));
    }

    public function path(string $docId): string
    {
        DocumentId::assertValid($docId);

        return rtrim((string) config('document.registry_path'), '/\\')
            .DIRECTORY_SEPARATOR.$docId.'.json';
    }

    /**
     * Buat ID dokumen yang belum terdaftar.
     */
    public function newId(): string
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $docId = DocumentId::generate();

            if (! $this->exists($docId)) {
                return $docId;
            }
        }

        throw new InvalidArgumentException('Gagal membuat ID dokumen yang unik.');
    }
}

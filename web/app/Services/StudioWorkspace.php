<?php

namespace App\Services;

use Illuminate\Support\Facades\File;

/**
 * Ruang kerja per sesi: menyimpan artefak PNG dan metadata alur
 * sisipkan → serangan → verifikasi tanpa database.
 */
final class StudioWorkspace
{
    /** Kunci artefak yang boleh diakses lewat route berkas. */
    public const ARTIFACTS = [
        'original',
        'reference',
        'embedded',
        'attacked',
        'overlay',
        'mask',
        'extracted',
        'test-reference',
    ];

    private const STATE_FILE = 'state.json';

    public function __construct(private readonly string $sessionId) {}

    public static function forSession(string $sessionId): self
    {
        return new self($sessionId);
    }

    public function directory(): string
    {
        return storage_path('app/workspace/'.$this->sessionKey());
    }

    public function path(string $artifact): string
    {
        $this->assertArtifact($artifact);

        return $this->directory().DIRECTORY_SEPARATOR.$artifact.'.png';
    }

    public function has(string $artifact): bool
    {
        return is_file($this->path($artifact));
    }

    public function put(string $artifact, string $pngBytes): void
    {
        File::ensureDirectoryExists($this->directory());
        file_put_contents($this->path($artifact), $pngBytes);
    }

    public function get(string $artifact): ?string
    {
        $path = $this->path($artifact);

        return is_file($path) ? (string) file_get_contents($path) : null;
    }

    public function url(string $artifact): string
    {
        return route('studio.file', ['artifact' => $artifact]);
    }

    public function downloadUrl(string $artifact): string
    {
        return route('studio.file.download', ['artifact' => $artifact]);
    }

    /**
     * Simpan data mentah non-citra (mis. pola bit referensi).
     */
    public function putRaw(string $name, string $bytes): void
    {
        $this->assertRawName($name);
        File::ensureDirectoryExists($this->directory());
        file_put_contents($this->directory().DIRECTORY_SEPARATOR.$name, $bytes);
    }

    public function getRaw(string $name): ?string
    {
        $this->assertRawName($name);
        $path = $this->directory().DIRECTORY_SEPARATOR.$name;

        return is_file($path) ? (string) file_get_contents($path) : null;
    }

    public function exists(string $artifact): bool
    {
        return in_array($artifact, self::ARTIFACTS, true) && $this->has($artifact);
    }

    /**
     * @return array<string, mixed>
     */
    public function state(): array
    {
        $path = $this->directory().DIRECTORY_SEPARATOR.self::STATE_FILE;

        if (! is_file($path)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param  array<string, mixed>  $state
     */
    public function saveState(array $state): void
    {
        File::ensureDirectoryExists($this->directory());
        file_put_contents(
            $this->directory().DIRECTORY_SEPARATOR.self::STATE_FILE,
            json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        );
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public function mergeState(array $values): array
    {
        $state = array_replace_recursive($this->state(), $values);
        $this->saveState($state);

        return $state;
    }

    /**
     * Hapus artefak turunan saat alur diulang dari awal.
     *
     * @param  list<string>  $artifacts
     */
    public function forget(array $artifacts): void
    {
        foreach ($artifacts as $artifact) {
            $path = $this->path($artifact);

            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    public function flush(): void
    {
        if (is_dir($this->directory())) {
            File::deleteDirectory($this->directory());
        }
    }

    /**
     * Bersihkan ruang kerja sesi lain yang lebih tua dari TTL.
     */
    public static function prune(int $ttlHours): void
    {
        $root = storage_path('app/workspace');

        if (! is_dir($root)) {
            return;
        }

        $limit = now()->subHours($ttlHours)->getTimestamp();

        foreach (File::directories($root) as $directory) {
            if (filemtime($directory) < $limit) {
                File::deleteDirectory($directory);
            }
        }
    }

    private function sessionKey(): string
    {
        return preg_replace('/[^A-Za-z0-9]/', '', $this->sessionId) ?: 'anonymous';
    }

    private function assertArtifact(string $artifact): void
    {
        abort_unless(in_array($artifact, self::ARTIFACTS, true), 404);
    }

    private function assertRawName(string $name): void
    {
        abort_unless(preg_match('/^[A-Za-z0-9._-]+$/', $name) === 1, 404);
    }
}

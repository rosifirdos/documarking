<?php

namespace App\Services\Document;

use Illuminate\Support\Facades\File;

/**
 * Ruang kerja dokumen per sesi: menyimpan berkas asli, hasil terlindungi,
 * pola watermark, dan metadata tanpa database.
 *
 * Berbeda dari StudioWorkspace (citra) yang selalu PNG, artefak dokumen
 * membawa ekstensi aslinya. Pemetaan artefak → berkas disimpan di state.json.
 */
final class DocumentWorkspace
{
    /** Kunci artefak yang boleh disimpan dan diakses. */
    public const ARTIFACTS = [
        'source',
        'protected',
        'pattern',
        'extracted',
        'tamper',
        'logo',
    ];

    private const EXTENSIONS = ['pdf', 'docx', 'png', 'json', 'jpg', 'jpeg', 'webp', 'bmp'];

    private const STATE_FILE = 'state.json';

    public function __construct(private readonly string $sessionId) {}

    public static function forSession(string $sessionId): self
    {
        return new self($sessionId);
    }

    public function directory(): string
    {
        return rtrim((string) config('document.workspace_path'), '/\\')
            .DIRECTORY_SEPARATOR.$this->sessionKey();
    }

    /**
     * Simpan artefak dan catat namanya pada state.
     */
    public function put(string $artifact, string $bytes, string $extension): string
    {
        $this->assertArtifact($artifact);
        $this->assertExtension($extension);

        File::ensureDirectoryExists($this->directory());

        $filename = $artifact.'.'.$extension;
        file_put_contents($this->directory().DIRECTORY_SEPARATOR.$filename, $bytes);

        $this->remember($artifact, $filename);

        return $filename;
    }

    /**
     * Salin berkas yang sudah ada di disk (mis. unggahan) ke ruang kerja.
     */
    public function putFile(string $artifact, string $sourcePath, string $extension): string
    {
        $this->assertArtifact($artifact);
        $this->assertExtension($extension);

        File::ensureDirectoryExists($this->directory());

        $filename = $artifact.'.'.$extension;
        File::copy($sourcePath, $this->directory().DIRECTORY_SEPARATOR.$filename);

        $this->remember($artifact, $filename);

        return $filename;
    }

    public function get(string $artifact): ?string
    {
        $path = $this->path($artifact);

        return $path !== null && is_file($path) ? (string) file_get_contents($path) : null;
    }

    public function path(string $artifact): ?string
    {
        $this->assertArtifact($artifact);

        $filename = $this->filename($artifact);

        return $filename === null ? null : $this->directory().DIRECTORY_SEPARATOR.$filename;
    }

    public function filename(string $artifact): ?string
    {
        $this->assertArtifact($artifact);

        $filename = $this->state()['files'][$artifact] ?? null;

        if (! is_string($filename) || preg_match('/^[A-Za-z0-9._-]+$/', $filename) !== 1) {
            return null;
        }

        $extension = strtolower((string) pathinfo($filename, PATHINFO_EXTENSION));

        return in_array($extension, self::EXTENSIONS, true) ? $filename : null;
    }

    public function has(string $artifact): bool
    {
        $path = $this->path($artifact);

        return $path !== null && is_file($path);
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
     * @param  list<string>  $artifacts
     */
    public function forget(array $artifacts): void
    {
        $state = $this->state();

        foreach ($artifacts as $artifact) {
            $this->assertArtifact($artifact);

            $path = $this->path($artifact);

            if ($path !== null && is_file($path)) {
                @unlink($path);
            }

            unset($state['files'][$artifact]);
        }

        $this->saveState($state);
    }

    public function flush(): void
    {
        if (is_dir($this->directory())) {
            File::deleteDirectory($this->directory());
        }
    }

    /**
     * Bersihkan ruang kerja yang lebih tua dari TTL.
     */
    public static function prune(int $ttlHours): void
    {
        $root = (string) config('document.workspace_path');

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

    private function remember(string $artifact, string $filename): void
    {
        $state = $this->state();
        $state['files'][$artifact] = $filename;
        $this->saveState($state);
    }

    private function sessionKey(): string
    {
        return preg_replace('/[^A-Za-z0-9]/', '', $this->sessionId) ?: 'anonymous';
    }

    private function assertArtifact(string $artifact): void
    {
        abort_unless(in_array($artifact, self::ARTIFACTS, true), 404);
    }

    private function assertExtension(string $extension): void
    {
        abort_unless(in_array(strtolower($extension), self::EXTENSIONS, true), 404);
    }
}

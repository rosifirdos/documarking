<?php

namespace App\Http\Controllers;

use App\Services\Document\DocumentWorkspace;
use Illuminate\Http\Response;

class DocumentFileController extends Controller
{
    /**
     * Tampilkan artefak dokumen secara inline (pratinjau pola / tamper map).
     */
    public function show(string $artifact): Response
    {
        $workspace = $this->documentWorkspace();
        $filename = $workspace->filename($artifact);
        $bytes = $workspace->get($artifact);

        abort_if($filename === null || $bytes === null, 404);

        return response($bytes, 200, [
            'Content-Type' => $this->mimeType($filename),
            'Cache-Control' => 'no-store, max-age=0',
        ]);
    }

    /**
     * Unduh artefak dokumen dengan nama berkas yang ramah pengguna.
     */
    public function download(string $artifact): Response
    {
        $workspace = $this->documentWorkspace();
        $filename = $workspace->filename($artifact);
        $bytes = $workspace->get($artifact);

        abort_if($filename === null || $bytes === null, 404);

        $extension = pathinfo($filename, PATHINFO_EXTENSION);
        $name = $this->downloadName($workspace, $artifact, $extension);

        return response($bytes, 200, [
            'Content-Type' => $this->mimeType($filename),
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
        ]);
    }

    private function downloadName(DocumentWorkspace $workspace, string $artifact, string $extension): string
    {
        if ($artifact === 'protected') {
            $state = $workspace->state();
            $original = (string) ($state['document']['name'] ?? '');
            $base = pathinfo($original, PATHINFO_FILENAME);
            $base = preg_replace('/[^A-Za-z0-9._-]+/', '-', $base) ?: 'dokumen';

            return 'terlindungi-'.$base.'.'.$extension;
        }

        return 'verimark-'.$artifact.'.'.$extension;
    }

    private function mimeType(string $filename): string
    {
        return match (strtolower((string) pathinfo($filename, PATHINFO_EXTENSION))) {
            'png' => 'image/png',
            'pdf' => 'application/pdf',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'json' => 'application/json',
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'bmp' => 'image/bmp',
            default => 'application/octet-stream',
        };
    }
}

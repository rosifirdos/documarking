<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class FileController extends Controller
{
    /**
     * Tampilkan artefak PNG secara inline.
     */
    public function show(string $artifact): Response
    {
        $workspace = $this->workspace();
        abort_unless($workspace->exists($artifact), 404);

        return response((string) $workspace->get($artifact), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store, max-age=0',
        ]);
    }

    /**
     * Unduh artefak PNG dengan nama berkas yang ramah pengguna.
     */
    public function download(string $artifact): Response
    {
        $workspace = $this->workspace();
        abort_unless($workspace->exists($artifact), 404);

        return response((string) $workspace->get($artifact), 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'attachment; filename="verimark-'.$artifact.'.png"',
        ]);
    }
}

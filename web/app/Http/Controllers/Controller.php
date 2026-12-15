<?php

namespace App\Http\Controllers;

use App\Services\Document\DocumentWorkspace;
use App\Services\StudioWorkspace;

abstract class Controller
{
    /**
     * Ruang kerja artefak milik sesi pengunjung saat ini.
     */
    protected function workspace(): StudioWorkspace
    {
        return StudioWorkspace::forSession(session()->getId());
    }

    /**
     * Ruang kerja watermark dokumen milik sesi pengunjung saat ini.
     */
    protected function documentWorkspace(): DocumentWorkspace
    {
        return DocumentWorkspace::forSession(session()->getId());
    }
}

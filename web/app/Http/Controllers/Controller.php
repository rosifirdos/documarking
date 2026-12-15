<?php

namespace App\Http\Controllers;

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
}

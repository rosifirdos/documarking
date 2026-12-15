<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

class StudioController extends Controller
{
    /**
     * Kosongkan sesi: seluruh artefak dan metadata dihapus.
     */
    public function reset(): RedirectResponse
    {
        $this->workspace()->flush();

        return redirect()
            ->route('studio.embed')
            ->with('status', 'Sesi dibersihkan. Anda dapat memulai citra baru.');
    }
}

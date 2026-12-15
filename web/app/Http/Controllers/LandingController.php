<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class LandingController extends Controller
{
    /**
     * Kampanye edukasi HAKI sekaligus pintu masuk ke studio.
     */
    public function index(): View
    {
        return view('landing');
    }
}

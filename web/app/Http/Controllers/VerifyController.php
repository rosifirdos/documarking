<?php

namespace App\Http\Controllers;

use App\Services\Image\Raster;
use App\Services\Image\Verifier;
use App\Services\Image\Watermark;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class VerifyController extends Controller
{
    public function index(): View|RedirectResponse
    {
        $workspace = $this->workspace();

        if ($workspace->getRaw('reference.bits') === null) {
            return redirect()
                ->route('studio.embed')
                ->with('warning', 'Belum ada pola referensi. Mulai dari langkah 1.');
        }

        $state = $workspace->state();

        return view('studio.verify', [
            'workspace' => $workspace,
            'state' => $state,
            'image' => $state['image'] ?? [],
            'hasEmbedded' => $workspace->exists('embedded'),
            'hasAttacked' => $workspace->exists('attacked'),
        ]);
    }

    /**
     * Ekstrak LSB citra uji, bandingkan dengan referensi, tandai piksel rusak.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'source' => ['required', 'in:session,upload'],
            'from' => ['nullable', 'required_if:source,session', 'in:embedded,attacked'],
            'image' => ['nullable', 'required_if:source,upload', 'file', 'mimes:png,jpg,jpeg,bmp,webp', 'max:12288'],
        ], [
            'source.required' => 'Pilih sumber citra uji.',
            'from.required_if' => 'Pilih citra dari sesi yang akan diperiksa.',
            'image.required_if' => 'Unggah citra uji terlebih dahulu.',
            'image.mimes' => 'Format citra uji harus PNG, JPG, BMP, atau WebP.',
        ]);

        $workspace = $this->workspace();
        $reference = $workspace->getRaw('reference.bits');
        $state = $workspace->state();

        if ($reference === null) {
            return redirect()
                ->route('studio.embed')
                ->with('warning', 'Pola referensi tidak ditemukan. Sisipkan ulang watermark.');
        }

        $expectedWidth = (int) ($state['image']['width'] ?? 0);
        $expectedHeight = (int) ($state['image']['height'] ?? 0);

        try {
            if ($validated['source'] === 'upload') {
                // Sengaja tanpa penskalaan: bit LSB hanya valid pada dimensi asli.
                $testImage = Raster::load($request->file('image')->getRealPath());
                $label = 'Unggahan';
            } else {
                $artifact = $validated['from'];
                $bytes = $workspace->get($artifact);

                if ($bytes === null) {
                    return back()->with('warning', 'Citra yang dipilih tidak tersedia pada sesi ini.');
                }

                $testImage = Raster::fromPng($bytes);
                $label = $artifact === 'attacked'
                    ? 'Citra hasil simulasi serangan'
                    : 'Citra ber-watermark dari langkah 1';
            }

            $width = imagesx($testImage);
            $height = imagesy($testImage);

            if ($width * $height !== strlen($reference)) {
                $expected = $expectedWidth > 0 && $expectedHeight > 0
                    ? "{$expectedWidth} × {$expectedHeight} piksel"
                    : 'dimensi citra ber-watermark';

                return back()->withInput()->withErrors([
                    'image' => "Ukuran citra uji {$width} × {$height} piksel tidak cocok. Gunakan citra berukuran {$expected}.",
                ]);
            }

            $result = Verifier::verify($testImage, $reference);
            $alpha = (float) config('watermark.overlay_alpha');

            $workspace->put('extracted', Raster::toPng(Watermark::renderPattern($result['extracted'], $width, $height)));
            $workspace->put('overlay', Raster::toPng(Verifier::overlay($testImage, $result['xor'], $alpha)));
            $workspace->put('mask', Raster::toPng(Verifier::mask($testImage, $result['xor'])));

            $workspace->mergeState([
                'verification' => [
                    'status' => $result['status'],
                    'ber' => $result['ber'],
                    'tampered_pixels' => $result['tampered_pixels'],
                    'total_pixels' => $width * $height,
                    'source' => $label,
                    'at' => now()->toIso8601String(),
                ],
            ]);
        } catch (InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['image' => $exception->getMessage()]);
        }

        return redirect()
            ->route('studio.verify')
            ->with('status', 'Verifikasi selesai.');
    }
}

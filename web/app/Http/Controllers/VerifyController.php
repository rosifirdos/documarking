<?php

namespace App\Http\Controllers;

use App\Services\Image\Raster;
use App\Services\Image\Verifier;
use App\Services\Image\Watermark;
use App\Services\StudioWorkspace;
use GdImage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class VerifyController extends Controller
{
    /**
     * Formulir langkah 3. Dapat dibuka tanpa artefak langkah 1 maupun 2:
     * pengguna boleh mengunggah citra uji dan logo referensi sendiri.
     */
    public function index(): View
    {
        $workspace = $this->workspace();
        $state = $workspace->state();

        return view('studio.verify', [
            'workspace' => $workspace,
            'state' => $state,
            'image' => $state['image'] ?? [],
            'hasEmbedded' => $workspace->exists('embedded'),
            'hasAttacked' => $workspace->exists('attacked'),
            'hasReference' => $workspace->getRaw('reference.bits') !== null,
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
            'reference_source' => ['nullable', 'in:session,logo'],
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,bmp,webp', 'max:4096'],
        ], [
            'source.required' => 'Pilih sumber citra uji.',
            'from.required_if' => 'Pilih citra dari sesi yang akan diperiksa.',
            'image.required_if' => 'Unggah citra uji terlebih dahulu.',
            'image.mimes' => 'Format citra uji harus PNG, JPG, BMP, atau WebP.',
            'image.max' => 'Ukuran citra uji maksimal 12 MB.',
            'logo.mimes' => 'Format logo harus PNG, JPG, BMP, atau WebP.',
            'logo.max' => 'Ukuran logo maksimal 4 MB.',
        ]);

        $workspace = $this->workspace();

        try {
            [$testImage, $label] = $this->resolveTestImage($request, $workspace);
            Raster::guardPixelBudget($testImage, (int) config('watermark.max_pixels'));

            $width = imagesx($testImage);
            $height = imagesy($testImage);
            [$reference, $referenceLabel] = $this->resolveReference($request, $workspace, $width, $height);

            $result = Verifier::verify($testImage, $reference);
            $alpha = (float) config('watermark.overlay_alpha');

            $workspace->put('extracted', Raster::toPng(Watermark::renderPattern($result['extracted'], $width, $height)));
            $workspace->put('test-reference', Raster::toPng(Watermark::renderPattern($reference, $width, $height)));
            $workspace->put('overlay', Raster::toPng(Verifier::overlay($testImage, $result['xor'], $alpha)));
            $workspace->put('mask', Raster::toPng(Verifier::mask($testImage, $result['xor'])));

            $workspace->mergeState([
                'verification' => [
                    'status' => $result['status'],
                    'ber' => $result['ber'],
                    'tampered_pixels' => $result['tampered_pixels'],
                    'total_pixels' => $width * $height,
                    'source' => $label,
                    'reference' => $referenceLabel,
                    'at' => now()->toIso8601String(),
                ],
            ]);
        } catch (InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['image' => $exception->getMessage()]);
        }

        StudioWorkspace::prune((int) config('watermark.workspace_ttl_hours'));

        return redirect()
            ->route('studio.verify')
            ->with('status', 'Verifikasi selesai.');
    }

    /**
     * @return array{0: GdImage, 1: string}
     */
    private function resolveTestImage(Request $request, StudioWorkspace $workspace): array
    {
        if ($request->input('source') === 'upload') {
            return [Raster::load((string) $request->file('image')?->getRealPath()), 'Unggahan'];
        }

        $artifact = (string) $request->input('from');
        $bytes = $workspace->get($artifact);

        if ($bytes === null) {
            throw new InvalidArgumentException('Citra yang dipilih tidak tersedia pada sesi ini. Unggah berkasnya di sini.');
        }

        return [
            Raster::fromPng($bytes),
            $artifact === 'attacked'
                ? 'Citra hasil simulasi serangan'
                : 'Citra ber-watermark dari langkah 1',
        ];
    }

    /**
     * Referensi dari sesi, atau dibentuk ulang dari logo sesuai dimensi citra uji.
     *
     * @return array{0: string, 1: string}
     */
    private function resolveReference(Request $request, StudioWorkspace $workspace, int $width, int $height): array
    {
        $source = $request->input('reference_source')
            ?: ($workspace->getRaw('reference.bits') !== null ? 'session' : 'logo');

        if ($source === 'session') {
            $reference = $workspace->getRaw('reference.bits');

            if ($reference === null) {
                throw new InvalidArgumentException('Pola referensi sesi tidak ditemukan. Unggah logo watermark.');
            }

            if (strlen($reference) !== $width * $height) {
                $state = $workspace->state();
                $expectedWidth = (int) ($state['image']['width'] ?? 0);
                $expectedHeight = (int) ($state['image']['height'] ?? 0);
                $expected = $expectedWidth > 0 && $expectedHeight > 0
                    ? "{$expectedWidth} × {$expectedHeight} piksel"
                    : 'dimensi citra ber-watermark';

                throw new InvalidArgumentException("Ukuran citra uji {$width} × {$height} piksel tidak cocok. Gunakan citra berukuran {$expected}, atau unggah logo referensi.");
            }

            return [$reference, 'Pola dari sesi'];
        }

        $uploaded = $request->file('logo');

        if ($uploaded === null) {
            throw new InvalidArgumentException('Unggah logo watermark yang dipakai saat penyisipan.');
        }

        $pattern = Watermark::pattern(Raster::load($uploaded->getRealPath()), $width, $height);

        return [$pattern, 'Pola dari logo unggahan'];
    }
}

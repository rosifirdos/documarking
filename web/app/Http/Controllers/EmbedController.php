<?php

namespace App\Http\Controllers;

use App\Services\Image\Metrics;
use App\Services\Image\Raster;
use App\Services\Image\Watermark;
use App\Services\StudioWorkspace;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class EmbedController extends Controller
{
    /**
     * Formulir langkah 1 beserta hasil terakhir pada sesi ini.
     */
    public function index(): View
    {
        $workspace = $this->workspace();

        return view('studio.embed', [
            'workspace' => $workspace,
            'state' => $workspace->state(),
        ]);
    }

    /**
     * Binarkan logo, tiling pola, sisipkan ke LSB kanal R, hitung PSNR.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'image' => ['required', 'file', 'mimes:png,jpg,jpeg,bmp,webp', 'max:12288'],
            'logo_source' => ['required', 'in:sample,upload'],
            'logo' => ['exclude_unless:logo_source,upload', 'required', 'file', 'mimes:png,jpg,jpeg,bmp,webp', 'max:4096'],
        ], [
            'image.required' => 'Pilih citra yang akan dilindungi terlebih dahulu.',
            'image.mimes' => 'Format citra harus PNG, JPG, BMP, atau WebP.',
            'image.max' => 'Ukuran citra maksimal 12 MB.',
            'logo.required' => 'Unggah logo watermark atau pilih logo sampel.',
            'logo.max' => 'Ukuran logo maksimal 4 MB.',
        ]);

        $workspace = $this->workspace();
        $started = microtime(true);

        try {
            $uploaded = $request->file('image');
            $source = Raster::load($uploaded->getRealPath());
            $sourceWidth = imagesx($source);
            $sourceHeight = imagesy($source);

            $image = Raster::scaleToFit($source, (int) config('watermark.max_edge'));
            $width = imagesx($image);
            $height = imagesy($image);

            $logoPath = $validated['logo_source'] === 'sample'
                ? (string) config('watermark.sample_logo')
                : $request->file('logo')->getRealPath();

            $logo = Raster::load($logoPath);
            $pattern = Watermark::pattern($logo, $width, $height);
            $embedded = Watermark::embed($image, $pattern);
            $psnr = Metrics::psnr($image, $embedded);
        } catch (InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['image' => $exception->getMessage()]);
        }

        $workspace->flush();
        $workspace->put('original', Raster::toPng($image));
        $workspace->put('embedded', Raster::toPng($embedded));
        $workspace->put('reference', Raster::toPng(Watermark::renderPattern($pattern, $width, $height)));
        $workspace->putRaw('reference.bits', $pattern);

        $workspace->saveState([
            'image' => [
                'name' => $uploaded->getClientOriginalName(),
                'width' => $width,
                'height' => $height,
                'source_width' => $sourceWidth,
                'source_height' => $sourceHeight,
                'psnr' => is_finite($psnr) ? $psnr : null,
                'logo' => $validated['logo_source'],
                'duration_ms' => (int) round((microtime(true) - $started) * 1000),
                'at' => now()->toIso8601String(),
            ],
        ]);

        StudioWorkspace::prune((int) config('watermark.workspace_ttl_hours'));

        return redirect()
            ->route('studio.embed')
            ->with('status', 'Watermark berhasil disisipkan ke bit LSB kanal merah.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\Image\Attacks;
use App\Services\Image\Raster;
use App\Services\Image\Verifier;
use App\Services\Image\Watermark;
use App\Services\StudioWorkspace;
use GdImage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class AttackController extends Controller
{
    /** Parameter default tiap jenis serangan untuk ditampilkan di form. */
    private const DEFAULTS = [
        'deletion' => ['box' => null, 'color' => [0, 0, 0]],
        'insertion' => ['box' => null, 'text' => 'INSERTED', 'color' => [220, 40, 40], 'text_color' => [255, 255, 255]],
        'brightness' => ['alpha' => 1.5, 'beta' => 25.0],
        'noise' => ['mode' => 'salt_pepper', 'amount' => 0.05, 'seed' => 2024],
    ];

    /**
     * Formulir langkah 2. Dapat dibuka tanpa artefak langkah 1: pengguna boleh
     * mengunggah citra ber-watermark dan logo sendiri.
     */
    public function index(): View
    {
        $workspace = $this->workspace();
        $state = $workspace->state();

        return view('studio.attack', [
            'workspace' => $workspace,
            'state' => $state,
            'defaults' => self::DEFAULTS,
            'image' => $state['image'] ?? [],
            'hasEmbedded' => $workspace->exists('embedded'),
            'hasReference' => $workspace->getRaw('reference.bits') !== null,
        ]);
    }

    /**
     * Terapkan manipulasi pada citra ber-watermark lalu peta kerusakannya.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kind' => ['required', 'in:'.implode(',', Attacks::KINDS)],
            'image_source' => ['nullable', 'in:session,upload'],
            'image' => ['nullable', 'file', 'mimes:png,jpg,jpeg,bmp,webp', 'max:12288'],
            'reference_source' => ['nullable', 'in:session,logo'],
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,bmp,webp', 'max:4096'],
            'box_x' => ['nullable', 'integer', 'min:0'],
            'box_y' => ['nullable', 'integer', 'min:0'],
            'box_w' => ['nullable', 'integer', 'min:0'],
            'box_h' => ['nullable', 'integer', 'min:0'],
            'text' => ['nullable', 'string', 'max:24'],
            'alpha' => ['nullable', 'numeric', 'min:0.1', 'max:3'],
            'beta' => ['nullable', 'numeric', 'min:-255', 'max:255'],
            'mode' => ['nullable', 'in:salt_pepper,gaussian'],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'sigma' => ['nullable', 'numeric', 'min:0', 'max:255'],
            'seed' => ['nullable', 'integer', 'min:0', 'max:999999'],
        ], [
            'kind.required' => 'Pilih salah satu jenis manipulasi.',
            'kind.in' => 'Jenis manipulasi tidak dikenal.',
            'image.mimes' => 'Format citra harus PNG, JPG, BMP, atau WebP.',
            'image.max' => 'Ukuran citra maksimal 12 MB.',
            'logo.mimes' => 'Format logo harus PNG, JPG, BMP, atau WebP.',
            'logo.max' => 'Ukuran logo maksimal 4 MB.',
            'amount.max' => 'Intensitas noise maksimal 1,0.',
            'alpha.min' => 'Kontras minimal 0,1.',
        ]);

        $workspace = $this->workspace();
        $kind = $validated['kind'];
        $params = $this->params($kind, $validated);

        try {
            $source = $this->resolveSource($request, $workspace);
            $reference = $this->resolveReference($request, $workspace, imagesx($source), imagesy($source));

            $attacked = Attacks::apply($source, $kind, $params);
            $result = Verifier::verify($attacked, $reference);
            $alpha = (float) config('watermark.overlay_alpha');

            $workspace->put('attacked', Raster::toPng($attacked));
            $workspace->put('overlay', Raster::toPng(Verifier::overlay($attacked, $result['xor'], $alpha)));
            $workspace->put('mask', Raster::toPng(Verifier::mask($attacked, $result['xor'])));

            $workspace->mergeState([
                'attack' => [
                    'kind' => $kind,
                    'label' => self::label($kind),
                    'params' => $params,
                    'ber' => $result['ber'],
                    'tampered_pixels' => $result['tampered_pixels'],
                    'at' => now()->toIso8601String(),
                ],
            ]);
        } catch (InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['image' => $exception->getMessage()]);
        }

        StudioWorkspace::prune((int) config('watermark.workspace_ttl_hours'));

        return redirect()
            ->route('studio.attack')
            ->with('status', 'Simulasi '.self::label($kind).' diterapkan pada citra uji.');
    }

    /**
     * Ambil citra ber-watermark dari sesi, atau jadikan unggahan sebagai citra
     * kerja sesi sehingga langkah 3 dapat memakainya lagi.
     */
    private function resolveSource(Request $request, StudioWorkspace $workspace): GdImage
    {
        $source = $request->input('image_source')
            ?: ($workspace->exists('embedded') ? 'session' : 'upload');

        if ($source === 'session') {
            $bytes = $workspace->get('embedded');

            if ($bytes === null) {
                throw new InvalidArgumentException('Belum ada citra ber-watermark di sesi ini. Unggah berkas citranya.');
            }

            return Raster::fromPng($bytes);
        }

        $uploaded = $request->file('image');

        if ($uploaded === null) {
            throw new InvalidArgumentException('Unggah citra ber-watermark yang akan diuji.');
        }

        $image = Raster::load($uploaded->getRealPath());
        Raster::guardPixelBudget($image, (int) config('watermark.max_pixels'));

        $workspace->flush();
        $workspace->put('embedded', Raster::toPng($image));
        $workspace->saveState([
            'image' => [
                'name' => $uploaded->getClientOriginalName(),
                'width' => imagesx($image),
                'height' => imagesy($image),
                'source_width' => imagesx($image),
                'source_height' => imagesy($image),
                'psnr' => null,
                'logo' => 'import',
                'duration_ms' => null,
                'imported' => true,
                'at' => now()->toIso8601String(),
            ],
        ]);

        return $image;
    }

    /**
     * Pola referensi dari sesi, atau dibentuk ulang dari logo unggahan.
     */
    private function resolveReference(Request $request, StudioWorkspace $workspace, int $width, int $height): string
    {
        $source = $request->input('reference_source')
            ?: ($workspace->getRaw('reference.bits') !== null ? 'session' : 'logo');

        if ($source === 'session') {
            $reference = $workspace->getRaw('reference.bits');

            if ($reference === null) {
                throw new InvalidArgumentException('Pola referensi sesi tidak ditemukan. Unggah logo watermark.');
            }

            if (strlen($reference) !== $width * $height) {
                throw new InvalidArgumentException('Dimensi citra tidak cocok dengan pola referensi sesi. Unggah logo watermark atau gunakan citra dari sesi.');
            }

            return $reference;
        }

        $uploaded = $request->file('logo');

        if ($uploaded === null) {
            throw new InvalidArgumentException('Unggah logo watermark yang dipakai saat penyisipan.');
        }

        $pattern = Watermark::pattern(Raster::load($uploaded->getRealPath()), $width, $height);

        $workspace->put('reference', Raster::toPng(Watermark::renderPattern($pattern, $width, $height)));
        $workspace->putRaw('reference.bits', $pattern);

        return $pattern;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function params(string $kind, array $validated): array
    {
        $box = $this->box($validated);

        return match ($kind) {
            'deletion' => ['box' => $box, 'color' => [0, 0, 0]],
            'insertion' => [
                'box' => $box,
                'text' => $validated['text'] ?: 'INSERTED',
                'color' => [220, 40, 40],
                'text_color' => [255, 255, 255],
            ],
            'brightness' => [
                'alpha' => (float) ($validated['alpha'] ?? 1.5),
                'beta' => (float) ($validated['beta'] ?? 25.0),
            ],
            'noise' => [
                'mode' => $validated['mode'] ?? 'salt_pepper',
                'amount' => (float) ($validated['amount'] ?? 0.05),
                'sigma' => isset($validated['sigma']) ? (float) $validated['sigma'] : null,
                'seed' => isset($validated['seed']) ? (int) $validated['seed'] : null,
            ],
        };
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{0: int, 1: int, 2: int, 3: int}|null
     */
    private function box(array $validated): ?array
    {
        $values = [
            $validated['box_x'] ?? null,
            $validated['box_y'] ?? null,
            $validated['box_w'] ?? null,
            $validated['box_h'] ?? null,
        ];

        if (in_array(null, $values, true)) {
            return null;
        }

        return [(int) $values[0], (int) $values[1], (int) $values[2], (int) $values[3]];
    }

    public static function label(string $kind): string
    {
        return match ($kind) {
            'deletion' => 'Deletion',
            'insertion' => 'Insertion',
            'brightness' => 'Brightness / Contrast',
            'noise' => 'Noise',
            default => ucfirst($kind),
        };
    }
}

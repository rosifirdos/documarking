<?php

namespace App\Http\Controllers;

use App\Services\Image\Attacks;
use App\Services\Image\Raster;
use App\Services\Image\Verifier;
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

    public function index(): View|RedirectResponse
    {
        $workspace = $this->workspace();

        if (! $workspace->exists('embedded')) {
            return redirect()
                ->route('studio.embed')
                ->with('warning', 'Sisipkan watermark terlebih dahulu sebelum menguji serangan.');
        }

        $state = $workspace->state();

        return view('studio.attack', [
            'workspace' => $workspace,
            'state' => $state,
            'defaults' => self::DEFAULTS,
            'image' => $state['image'] ?? [],
        ]);
    }

    /**
     * Terapkan manipulasi pada citra ber-watermark lalu peta kerusakannya.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kind' => ['required', 'in:'.implode(',', Attacks::KINDS)],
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
            'amount.max' => 'Intensitas noise maksimal 1,0.',
            'alpha.min' => 'Kontras minimal 0,1.',
        ]);

        $workspace = $this->workspace();

        if (! $workspace->exists('embedded')) {
            return redirect()
                ->route('studio.embed')
                ->with('warning', 'Citra ber-watermark tidak ditemukan. Ulangi langkah 1.');
        }

        $reference = $workspace->getRaw('reference.bits');

        if ($reference === null) {
            return redirect()
                ->route('studio.embed')
                ->with('warning', 'Pola referensi hilang. Sisipkan ulang watermark.');
        }

        $kind = $validated['kind'];
        $params = $this->params($kind, $validated);

        try {
            $embedded = Raster::fromPng((string) $workspace->get('embedded'));
            $attacked = Attacks::apply($embedded, $kind, $params);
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
            return back()->withInput()->withErrors(['kind' => $exception->getMessage()]);
        }

        return redirect()
            ->route('studio.attack')
            ->with('status', 'Simulasi '.self::label($kind).' diterapkan pada citra uji.');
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

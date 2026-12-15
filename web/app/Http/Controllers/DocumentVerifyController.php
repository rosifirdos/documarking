<?php

namespace App\Http\Controllers;

use App\Services\Document\DocumentValidator;
use App\Services\Document\DocumentVerifier;
use App\Services\Document\DocumentWorkspace;
use App\Services\Image\Raster;
use App\Services\Image\Verifier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class DocumentVerifyController extends Controller
{
    /**
     * Formulir verifikasi dokumen; dapat dipakai mandiri tanpa melewati
     * langkah lindungi.
     */
    public function index(): View
    {
        $workspace = $this->documentWorkspace();
        $state = $workspace->state();

        return view('dokumen.verifikasi', [
            'workspace' => $workspace,
            'state' => $state,
            'hasProtected' => $workspace->has('protected'),
            'hasLogo' => $workspace->has('logo'),
            'document' => $state['document'] ?? [],
        ]);
    }

    /**
     * Ekstrak payload + pola dari dokumen uji, hitung BER dan cocokkan hash
     * berkas dengan registry.
     */
    public function store(Request $request): RedirectResponse
    {
        $maxKilobytes = (int) ceil(((int) config('document.max_bytes')) / 1024);

        $validated = $request->validate([
            'source' => ['required', 'in:session,upload'],
            'from' => ['nullable', 'required_if:source,session', 'in:protected'],
            'document' => ['nullable', 'required_if:source,upload', 'file', 'max:'.$maxKilobytes],
            'logo_source' => ['nullable', 'in:session,sample,upload'],
            'logo' => ['nullable', 'required_if:logo_source,upload', 'file', 'mimes:png,jpg,jpeg,bmp,webp', 'max:4096'],
        ], [
            'source.required' => 'Pilih sumber dokumen uji.',
            'from.required_if' => 'Pilih dokumen dari sesi yang akan diperiksa.',
            'document.required_if' => 'Unggah dokumen uji terlebih dahulu.',
            'document.max' => 'Ukuran dokumen maksimal '.$this->megabytes((int) config('document.max_bytes')).' MB.',
            'logo.required_if' => 'Unggah logo watermark yang dipakai saat penerbitan.',
            'logo.mimes' => 'Format logo harus PNG, JPG, BMP, atau WebP.',
            'logo.max' => 'Ukuran logo maksimal 4 MB.',
        ]);

        $workspace = $this->documentWorkspace();

        try {
            [$documentPath, $documentLabel] = $this->resolveDocument($request, $workspace);
            [$logoPath, $logoLabel] = $this->resolveLogo($request, $workspace);

            $result = (new DocumentVerifier)->verify($documentPath, $logoPath);
        } catch (InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['document' => $exception->getMessage()]);
        }

        $watermark = $result['watermark'];
        $xor = $watermark['xor'] ?? null;
        $width = (int) ($watermark['width'] ?? 0);
        $height = (int) ($watermark['height'] ?? 0);

        if (is_string($xor) && $xor !== '' && $width > 0 && $height > 0) {
            $blank = imagecreatetruecolor($width, $height);
            $mask = $blank === false ? false : Verifier::mask($blank, $xor);

            if ($mask !== false) {
                $workspace->put('tamper', Raster::toPng($mask), 'png');
                imagedestroy($mask);
            }

            if ($blank !== false) {
                imagedestroy($blank);
            }
        } else {
            $workspace->forget(['tamper']);
        }

        unset($watermark['xor']);

        $state = $workspace->state();
        $state['verification'] = array_merge($result, [
            'watermark' => $watermark,
            'source' => $documentLabel,
            'logo' => $logoLabel,
            'at' => now()->toIso8601String(),
        ]);
        $workspace->saveState($state);

        DocumentWorkspace::prune((int) config('document.workspace_ttl_hours'));

        return redirect()
            ->route('dokumen.verifikasi')
            ->with('status', 'Verifikasi selesai.');
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolveDocument(Request $request, DocumentWorkspace $workspace): array
    {
        if ($request->input('source') === 'upload') {
            $uploaded = $request->file('document');
            (new DocumentValidator)->validate($uploaded);

            return [(string) $uploaded->getRealPath(), $uploaded->getClientOriginalName()];
        }

        $path = $workspace->path('protected');

        if ($path === null || ! is_file($path)) {
            throw new InvalidArgumentException('Dokumen terlindungi tidak tersedia pada sesi ini. Unggah berkasnya di sini.');
        }

        $state = $workspace->state();

        return [$path, (string) ($state['document']['name'] ?? 'Dokumen dari sesi')];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolveLogo(Request $request, DocumentWorkspace $workspace): array
    {
        $source = $request->input('logo_source')
            ?: ($workspace->has('logo') ? 'session' : 'upload');

        if ($source === 'session') {
            $path = $workspace->path('logo');

            if ($path === null || ! is_file($path)) {
                throw new InvalidArgumentException('Logo sesi tidak ditemukan. Unggah logo watermark.');
            }

            return [$path, 'Logo dari sesi'];
        }

        if ($source === 'sample') {
            return [(string) config('document.sample_logo'), 'Logo sampel VeriMark'];
        }

        $uploaded = $request->file('logo');

        if ($uploaded === null) {
            throw new InvalidArgumentException('Unggah logo watermark yang dipakai saat penerbitan.');
        }

        return [(string) $uploaded->getRealPath(), 'Logo unggahan'];
    }

    private function megabytes(int $bytes): string
    {
        $value = $bytes / (1024 * 1024);

        return rtrim(rtrim(number_format($value, 1, ',', '.'), '0'), ',');
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\Document\DocumentProtector;
use App\Services\Document\DocumentType;
use App\Services\Document\DocumentValidator;
use App\Services\Document\DocumentWorkspace;
use App\Services\Document\Docx\DocxWatermarker;
use App\Services\Document\PatternImage;
use App\Services\Document\Pdf\PdfWatermarker;
use App\Services\Image\Raster;
use App\Services\Image\Watermark;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Throwable;

class DocumentController extends Controller
{
    /**
     * Formulir lindungi dokumen beserta hasil terakhir pada sesi ini.
     */
    public function index(): View
    {
        $workspace = $this->documentWorkspace();

        return view('dokumen.lindungi', [
            'workspace' => $workspace,
            'state' => $workspace->state(),
        ]);
    }

    /**
     * Validasi unggahan, sisipkan watermark transparan + payload, lalu
     * terbitkan record registry dan simpan artefak sesi.
     */
    public function store(Request $request): RedirectResponse
    {
        $maxKilobytes = (int) ceil(((int) config('document.max_bytes')) / 1024);

        $validated = $request->validate([
            'document' => ['required', 'file', 'max:'.$maxKilobytes],
            'logo_source' => ['required', 'in:sample,upload'],
            'logo' => ['exclude_unless:logo_source,upload', 'required', 'file', 'mimes:png,jpg,jpeg,bmp,webp', 'max:4096'],
            'owner' => ['nullable', 'string', 'max:120'],
            'recipient' => ['nullable', 'string', 'max:120'],
        ], [
            'document.required' => 'Pilih dokumen PDF atau DOCX yang akan dilindungi.',
            'document.max' => 'Ukuran dokumen maksimal '.$this->megabytes((int) config('document.max_bytes')).' MB.',
            'logo.required' => 'Unggah logo watermark atau pilih logo sampel.',
            'logo.mimes' => 'Format logo harus PNG, JPG, BMP, atau WebP.',
            'logo.max' => 'Ukuran logo maksimal 4 MB.',
        ]);

        $workspace = $this->documentWorkspace();
        $started = microtime(true);

        try {
            $uploaded = $request->file('document');
            $type = (new DocumentValidator)->validate($uploaded);

            $source = $request->file('logo');
            $logoPath = $validated['logo_source'] === 'sample'
                ? (string) config('document.sample_logo')
                : (string) $source?->getRealPath();
            $logoExtension = $validated['logo_source'] === 'sample'
                ? 'png'
                : $this->logoExtension($source?->getClientOriginalExtension());

            $result = (new DocumentProtector)->protect(
                (string) $uploaded->getRealPath(),
                $logoPath,
                [
                    'owner' => $this->blankToNull($validated['owner'] ?? null),
                    'recipient' => $this->blankToNull($validated['recipient'] ?? null),
                    'name' => $uploaded->getClientOriginalName(),
                ],
            );
        } catch (InvalidArgumentException $exception) {
            return back()->withInput()->withErrors([
                $this->errorField($exception->getMessage()) => $exception->getMessage(),
            ]);
        }

        $type = $result['type'];
        $docId = $result['payload']->docId;
        $sourceBytes = (string) file_get_contents((string) $uploaded->getRealPath());

        $workspace->flush();
        $workspace->put('source', $sourceBytes, $type->value);
        $workspace->put('protected', $result['bytes'], $type->value);
        $workspace->put('logo', (string) file_get_contents($logoPath), $logoExtension);

        $this->storePatternPreview($workspace, $type, $result['bytes'], $docId, $result['payload']->width, $result['payload']->height);

        $state = $workspace->state();
        $state['document'] = [
            'name' => $uploaded->getClientOriginalName(),
            'type' => $type->value,
            'type_label' => $type->label(),
            'doc_id' => $docId,
            'owner' => $result['payload']->owner,
            'recipient' => $result['payload']->recipient,
            'issued_at' => $result['payload']->issuedAt,
            'source_bytes' => strlen($sourceBytes),
            'protected_bytes' => strlen($result['bytes']),
            'pattern_width' => $result['payload']->width,
            'pattern_height' => $result['payload']->height,
            'zero_width' => $result['zero_width'] !== null,
            'logo' => $validated['logo_source'],
            'duration_ms' => (int) round((microtime(true) - $started) * 1000),
            'at' => now()->toIso8601String(),
        ];
        $workspace->saveState($state);

        DocumentWorkspace::prune((int) config('document.workspace_ttl_hours'));

        return redirect()
            ->route('dokumen.lindungi')
            ->with('status', 'Dokumen berhasil dilindungi. Watermark tak terlihat dan payload sudah tertanam.');
    }

    /**
     * Kosongkan ruang kerja dokumen pada sesi ini.
     */
    public function reset(): RedirectResponse
    {
        $this->documentWorkspace()->flush();

        return redirect()
            ->route('dokumen.lindungi')
            ->with('status', 'Ruang kerja dokumen sudah dikosongkan.');
    }

    private function storePatternPreview(
        DocumentWorkspace $workspace,
        DocumentType $type,
        string $bytes,
        string $docId,
        int $width,
        int $height,
    ): void {
        try {
            $png = match ($type) {
                DocumentType::Docx => (new DocxWatermarker)->readPatternPng($bytes, $docId),
                DocumentType::Pdf => (new PdfWatermarker)->readPatternPng($bytes),
            };

            if ($png === null) {
                return;
            }

            $bits = PatternImage::bitsFromPng($png)['bits'];
            $preview = Watermark::renderPattern($bits, $width, $height);

            $workspace->put('pattern', Raster::toPng($preview), 'png');
            imagedestroy($preview);
        } catch (Throwable) {
            // Pratinjau pola bersifat pelengkap; kegagalan di sini tidak membatalkan perlindungan.
        }
    }

    private function logoExtension(?string $extension): string
    {
        $extension = strtolower((string) $extension);

        return in_array($extension, ['png', 'jpg', 'jpeg', 'webp', 'bmp'], true) ? $extension : 'png';
    }

    private function blankToNull(?string $value): ?string
    {
        $value = $value === null ? null : trim($value);

        return $value === '' ? null : $value;
    }

    private function errorField(string $message): string
    {
        return str_contains(mb_strtolower($message), 'logo') ? 'logo' : 'document';
    }

    private function megabytes(int $bytes): string
    {
        $value = $bytes / (1024 * 1024);

        return rtrim(rtrim(number_format($value, 1, ',', '.'), '0'), ',');
    }
}

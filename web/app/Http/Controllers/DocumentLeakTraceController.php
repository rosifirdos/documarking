<?php

namespace App\Http\Controllers;

use App\Services\Document\DocumentRegistry;
use App\Services\Document\DocumentType;
use App\Services\Document\DocumentValidator;
use App\Services\Document\DocumentWorkspace;
use App\Services\Document\Docx\DocxWatermarker;
use App\Services\Document\ZeroWidth\ZeroWidthCodec;
use App\Services\Document\ZeroWidth\ZeroWidthPayload;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

class DocumentLeakTraceController extends Controller
{
    /**
     * Formulir pelacakan kebocoran: tempel teks atau unggah DOCX.
     */
    public function index(): View
    {
        $workspace = $this->documentWorkspace();

        return view('dokumen.lacak', [
            'workspace' => $workspace,
            'state' => $workspace->state(),
        ]);
    }

    /**
     * Ekstrak penanda zero-width lalu cocokkan docId dengan registry.
     */
    public function store(Request $request): RedirectResponse
    {
        $maxKilobytes = (int) ceil(((int) config('document.max_bytes')) / 1024);

        $validated = $request->validate([
            'mode' => ['required', 'in:docx,text'],
            'document' => ['nullable', 'required_if:mode,docx', 'file', 'max:'.$maxKilobytes],
            'text' => ['nullable', 'required_if:mode,text', 'string', 'max:200000'],
        ], [
            'mode.required' => 'Pilih sumber yang akan dilacak.',
            'document.required_if' => 'Unggah berkas DOCX yang akan dilacak.',
            'document.max' => 'Ukuran dokumen maksimal '.$this->megabytes((int) config('document.max_bytes')).' MB.',
            'text.required_if' => 'Tempel teks yang akan dilacak.',
            'text.max' => 'Teks terlalu panjang untuk dilacak (maksimal 200.000 karakter).',
        ]);

        try {
            [$payload, $modeLabel] = $this->extractPayload($request, $validated);
        } catch (InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['trace' => $exception->getMessage()]);
        }

        if ($payload === null) {
            return back()->withInput()->withErrors([
                'trace' => 'Penanda teks zero-width VeriMark tidak ditemukan pada sumber tersebut. '
                    .'Salin beberapa paragraf atau seluruh teks dari DOCX yang sudah dilindungi, '
                    .'atau unggah berkas DOCX-nya.',
            ]);
        }

        $record = (new DocumentRegistry)->find($payload->docId);

        $state = $this->documentWorkspace()->state();
        $state['trace'] = [
            'mode' => $modeLabel,
            'doc_id' => $payload->docId,
            'recipient_hash' => $payload->recipientHash,
            'issued_at' => $payload->issuedAt,
            'logo_fingerprint' => $payload->logoFingerprint,
            'registered' => $record !== null,
            'record' => $record === null ? null : [
                'owner' => $record['owner'] ?? null,
                'recipient' => $record['recipient'] ?? null,
                'issued_at' => $record['issuedAt'] ?? null,
                'type' => $record['type'] ?? null,
                'name' => $record['original']['name'] ?? null,
            ],
            'at' => now()->toIso8601String(),
        ];
        $this->documentWorkspace()->saveState($state);

        DocumentWorkspace::prune((int) config('document.workspace_ttl_hours'));

        return redirect()
            ->route('dokumen.lacak')
            ->with('status', $record === null
                ? 'Penanda teks ditemukan, tetapi docId belum terdaftar di registry.'
                : 'Penanda teks ditemukan dan cocok dengan record registry.');
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{0: ?ZeroWidthPayload, 1: string}
     */
    private function extractPayload(Request $request, array $validated): array
    {
        if ($validated['mode'] === 'docx') {
            $uploaded = $request->file('document');
            $type = (new DocumentValidator)->validate($uploaded);

            if ($type !== DocumentType::Docx) {
                throw new InvalidArgumentException('Pelacakan teks hanya tersedia untuk DOCX. PDF belum membawa penanda zero-width.');
            }

            $bytes = (string) file_get_contents((string) $uploaded->getRealPath());

            try {
                $payload = (new DocxWatermarker)->readZeroWidth($bytes);
            } catch (RuntimeException|InvalidArgumentException $exception) {
                throw new InvalidArgumentException('Berkas DOCX tidak dapat dibaca: '.$exception->getMessage(), 0, $exception);
            }

            return [$payload, 'Unggahan DOCX: '.$uploaded->getClientOriginalName()];
        }

        $text = (string) $validated['text'];

        return [ZeroWidthCodec::decode($text), 'Teks tempelan'];
    }

    private function megabytes(int $bytes): string
    {
        $value = $bytes / (1024 * 1024);

        return rtrim(rtrim(number_format($value, 1, ',', '.'), '0'), ',');
    }
}

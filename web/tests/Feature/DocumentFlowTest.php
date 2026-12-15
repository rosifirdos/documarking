<?php

namespace Tests\Feature;

use App\Services\Document\DocumentRegistry;
use App\Services\Document\DocumentWorkspace;
use App\Services\Document\PatternImage;
use App\Services\Document\Pdf\PdfWatermarker;
use DOMDocument;
use DOMXPath;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\DocxFixture;
use Tests\Support\PdfFixture;
use Tests\TestCase;
use ZipArchive;

class DocumentFlowTest extends TestCase
{
    private string $sessionId;

    private string $workspacePath;

    private string $registryPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workspacePath = storage_path('app/testing-document-flow-workspace');
        $this->registryPath = storage_path('app/testing-document-flow-registry');

        File::deleteDirectory($this->workspacePath);
        File::deleteDirectory($this->registryPath);

        config()->set('document.workspace_path', $this->workspacePath);
        config()->set('document.registry_path', $this->registryPath);
        config()->set('document.pattern_edge', 160);

        $this->withoutMiddleware(EncryptCookies::class);
        $this->sessionId = Str::random(40);
        $this->withUnencryptedCookie(config('session.cookie'), $this->sessionId);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->workspacePath);
        File::deleteDirectory($this->registryPath);

        foreach (glob(storage_path('app/testing-document-flow-upload.*')) ?: [] as $file) {
            @unlink($file);
        }

        parent::tearDown();
    }

    public function test_landing_and_studio_link_to_document_workspace(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(route('dokumen.lindungi'), false);

        $this->get(route('studio.embed'))
            ->assertOk()
            ->assertSee(route('dokumen.lindungi'), false);
    }

    public function test_document_pages_render_with_empty_workspace(): void
    {
        $this->get(route('dokumen.lindungi'))
            ->assertOk()
            ->assertSee('Lindungi PDF &amp; DOCX tanpa mengubah tampilan', false);

        $this->get(route('dokumen.verifikasi'))
            ->assertOk()
            ->assertSee('Belum ada hasil verifikasi', false);

        $this->get(route('dokumen.lacak'))
            ->assertOk()
            ->assertSee('Belum ada hasil pelacakan', false);
    }

    public function test_protect_docx_downloads_and_stores_registry_record(): void
    {
        $response = $this->protectDocx();

        $response->assertRedirect(route('dokumen.lindungi'));
        $response->assertSessionHas('status');

        $workspace = $this->workspace();
        $state = $workspace->state();

        $this->assertTrue($workspace->has('source'));
        $this->assertTrue($workspace->has('protected'));
        $this->assertTrue($workspace->has('pattern'));
        $this->assertTrue($workspace->has('logo'));
        $this->assertSame('docx', $state['document']['type']);
        $this->assertSame('Budi Santoso', $state['document']['recipient']);
        $this->assertTrue($state['document']['zero_width']);

        $record = (new DocumentRegistry)->find($state['document']['doc_id']);
        $this->assertNotNull($record);
        $this->assertSame('PT Contoh Nusantara', $record['owner']);

        $download = $this->get(route('dokumen.file.download', ['artifact' => 'protected']));
        $download->assertOk();
        $download->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $download->assertHeader('Content-Disposition', 'attachment; filename="terlindungi-kontrak.docx"');

        $this->get(route('dokumen.lindungi'))
            ->assertOk()
            ->assertSee($state['document']['doc_id'], false)
            ->assertSee('Terlindungi', false);
    }

    public function test_protect_pdf_from_form(): void
    {
        $this->protectPdf()->assertRedirect(route('dokumen.lindungi'));

        $state = $this->workspace()->state();

        $this->assertSame('pdf', $state['document']['type']);
        $this->assertFalse($state['document']['zero_width']);
        $this->assertSame(2, (new PdfWatermarker)->pageCount(
            (string) $this->workspace()->get('protected'),
        ));
    }

    public function test_verify_session_docx_reports_verified_with_separate_indicators(): void
    {
        $this->protectDocx();

        $this->post(route('dokumen.verifikasi.store'), [
            'source' => 'session',
            'from' => 'protected',
            'logo_source' => 'session',
        ])->assertRedirect(route('dokumen.verifikasi'));

        $verification = $this->workspace()->state()['verification'];

        $this->assertSame('VERIFIED', $verification['status']);
        $this->assertSame('INTACT', $verification['watermark']['status']);
        $this->assertEquals(0, $verification['watermark']['ber']);
        $this->assertSame('MATCH', $verification['file']['status']);
        $this->assertArrayNotHasKey('xor', $verification['watermark']);
        $this->assertTrue($verification['zero_width']['present']);

        $this->get(route('dokumen.verifikasi'))
            ->assertOk()
            ->assertSee('Asli · verified', false)
            ->assertSee('Indikator 1 — Pola watermark', false)
            ->assertSee('Indikator 2 — Integritas berkas', false)
            ->assertSee('Utuh', false)
            ->assertSee('Cocok', false);
    }

    public function test_verify_standalone_pdf_upload_against_registry(): void
    {
        $this->protectPdf();
        $protected = (string) $this->workspace()->get('protected');

        $this->freshVisitor();

        $this->post(route('dokumen.verifikasi.store'), [
            'source' => 'upload',
            'document' => $this->upload('salinan.pdf', $protected, 'application/pdf'),
            'logo_source' => 'sample',
        ])->assertRedirect(route('dokumen.verifikasi'));

        $verification = $this->workspace()->state()['verification'];

        $this->assertSame('VERIFIED', $verification['status']);
        $this->assertSame('pdf', $verification['type']);
        $this->assertSame('MATCH', $verification['file']['status']);
        $this->assertSame('INTACT', $verification['watermark']['status']);
    }

    public function test_tampered_document_is_reported_as_tampered(): void
    {
        $this->protectDocx();

        $workspace = $this->workspace();
        $bytes = (string) $workspace->get('protected');
        $workspace->put('protected', $bytes.'tambahan', 'docx');

        $this->post(route('dokumen.verifikasi.store'), [
            'source' => 'session',
            'from' => 'protected',
            'logo_source' => 'session',
        ])->assertRedirect(route('dokumen.verifikasi'));

        $verification = $workspace->state()['verification'];

        $this->assertSame('TAMPERED', $verification['status']);
        $this->assertSame('INTACT', $verification['watermark']['status']);
        $this->assertSame('MISMATCH', $verification['file']['status']);
    }

    public function test_tampered_pattern_creates_tamper_map_artifact(): void
    {
        $this->protectDocx();

        $workspace = $this->workspace();
        $state = $workspace->state();
        $entries = DocxFixture::entries((string) $workspace->get('protected'));
        $mediaName = 'word/media/verimark-pattern-'.$state['document']['doc_id'].'.png';
        $extracted = PatternImage::bitsFromPng($entries[$mediaName]);
        $bits = $extracted['bits'];
        $bits[0] = $bits[0] === "\0" ? "\1" : "\0";
        $entries[$mediaName] = PatternImage::pngFromBits(
            $bits,
            $extracted['width'],
            $extracted['height'],
        );
        $workspace->put('protected', DocxFixture::zip($entries), 'docx');

        $this->post(route('dokumen.verifikasi.store'), [
            'source' => 'session',
            'from' => 'protected',
            'logo_source' => 'session',
        ])->assertRedirect(route('dokumen.verifikasi'));

        $verification = $workspace->state()['verification'];

        $this->assertSame('TAMPERED', $verification['status']);
        $this->assertSame('DAMAGED', $verification['watermark']['status']);
        $this->assertSame(1, $verification['watermark']['tampered_bits']);
        $this->assertTrue($workspace->has('tamper'));
        $this->get(route('dokumen.file', ['artifact' => 'tamper']))->assertOk();
    }

    public function test_verify_with_different_logo_marks_watermark_damaged(): void
    {
        $this->protectDocx();

        $logo = UploadedFile::fake()->image('logo-lain.png', 40, 40);

        $this->post(route('dokumen.verifikasi.store'), [
            'source' => 'session',
            'from' => 'protected',
            'logo_source' => 'upload',
            'logo' => $logo,
        ])->assertRedirect(route('dokumen.verifikasi'));

        $verification = $this->workspace()->state()['verification'];

        $this->assertSame('TAMPERED', $verification['status']);
        $this->assertSame('DAMAGED', $verification['watermark']['status']);
        $this->assertTrue($verification['watermark']['logo_mismatch']);
        $this->assertSame('MATCH', $verification['file']['status']);
    }

    public function test_verify_plain_document_is_unregistered(): void
    {
        $this->post(route('dokumen.verifikasi.store'), [
            'source' => 'upload',
            'document' => $this->upload('polos.docx', DocxFixture::bytes(['Dokumen biasa.'])),
            'logo_source' => 'sample',
        ])->assertRedirect(route('dokumen.verifikasi'));

        $verification = $this->workspace()->state()['verification'];

        $this->assertSame('UNREGISTERED', $verification['status']);
        $this->assertNull($verification['doc_id']);

        $this->get(route('dokumen.verifikasi'))
            ->assertOk()
            ->assertSee('Tidak terdaftar', false);
    }

    public function test_trace_docx_upload_finds_registered_document(): void
    {
        $this->protectDocx();
        $protected = (string) $this->workspace()->get('protected');
        $docId = $this->workspace()->state()['document']['doc_id'];

        $this->post(route('dokumen.lacak.store'), [
            'mode' => 'docx',
            'document' => $this->upload('salinan.docx', $protected),
        ])->assertRedirect(route('dokumen.lacak'));

        $trace = $this->workspace()->state()['trace'];

        $this->assertTrue($trace['registered']);
        $this->assertSame($docId, $trace['doc_id']);
        $this->assertSame('Budi Santoso', $trace['record']['recipient']);

        $this->get(route('dokumen.lacak'))
            ->assertOk()
            ->assertSee('Terdaftar', false)
            ->assertSee($docId, false)
            ->assertSee('Budi Santoso', false);
    }

    public function test_trace_pasted_text_finds_document(): void
    {
        $this->protectDocx();
        $docId = $this->workspace()->state()['document']['doc_id'];
        $text = $this->documentText((string) $this->workspace()->get('protected'));

        $this->post(route('dokumen.lacak.store'), [
            'mode' => 'text',
            'text' => $text,
        ])->assertRedirect(route('dokumen.lacak'));

        $trace = $this->workspace()->state()['trace'];

        $this->assertTrue($trace['registered']);
        $this->assertSame($docId, $trace['doc_id']);
    }

    public function test_trace_reports_missing_zero_width_marker(): void
    {
        $this->post(route('dokumen.lacak.store'), [
            'mode' => 'text',
            'text' => 'Teks biasa tanpa penanda tersembunyi.',
        ])->assertSessionHasErrors('trace');

        $this->assertArrayNotHasKey('trace', $this->workspace()->state());
    }

    public function test_trace_rejects_pdf_upload(): void
    {
        $this->post(route('dokumen.lacak.store'), [
            'mode' => 'docx',
            'document' => $this->upload('dokumen.pdf', PdfFixture::bytes(1), 'application/pdf'),
        ])->assertSessionHasErrors('trace');
    }

    public function test_protect_rejects_unsupported_upload(): void
    {
        $this->post(route('dokumen.lindungi.store'), [
            'document' => UploadedFile::fake()->createWithContent('catatan.txt', 'bukan dokumen'),
            'logo_source' => 'sample',
        ])->assertSessionHasErrors('document');
    }

    public function test_reset_clears_document_workspace(): void
    {
        $this->protectDocx();

        $this->post(route('dokumen.reset'))->assertRedirect(route('dokumen.lindungi'));

        $this->assertFalse($this->workspace()->has('protected'));
        $this->assertSame([], $this->workspace()->state());
    }

    public function test_verify_rejects_missing_session_document(): void
    {
        $this->post(route('dokumen.verifikasi.store'), [
            'source' => 'session',
            'from' => 'protected',
            'logo_source' => 'sample',
        ])->assertSessionHasErrors('document');
    }

    private function protectDocx(): TestResponse
    {
        return $this->post(route('dokumen.lindungi.store'), [
            'document' => $this->upload('kontrak.docx', DocxFixture::bytes([
                'Perjanjian kerja sama ini dibuat pada hari Senin.',
                'Pasal pertama tentang lingkup pekerjaan.',
            ])),
            'logo_source' => 'sample',
            'owner' => 'PT Contoh Nusantara',
            'recipient' => 'Budi Santoso',
        ]);
    }

    private function protectPdf(): TestResponse
    {
        return $this->post(route('dokumen.lindungi.store'), [
            'document' => $this->upload('kontrak.pdf', PdfFixture::bytes(2), 'application/pdf'),
            'logo_source' => 'sample',
            'owner' => 'PT Contoh Nusantara',
            'recipient' => 'Budi Santoso',
        ]);
    }

    private function upload(string $name, string $bytes, string $mime = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'): UploadedFile
    {
        $path = storage_path('app/testing-document-flow-upload.'.pathinfo($name, PATHINFO_EXTENSION));
        file_put_contents($path, $bytes);

        return new UploadedFile($path, $name, $mime, null, true);
    }

    private function documentText(string $docxBytes): string
    {
        $path = storage_path('app/testing-document-flow-upload.docx');
        file_put_contents($path, $docxBytes);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path) === true);
        $xml = (string) $zip->getFromName('word/document.xml');
        $zip->close();

        $dom = new DOMDocument;
        $dom->loadXML($xml, LIBXML_NONET);
        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $text = '';

        foreach ($xpath->query('//w:t') ?: [] as $node) {
            $text .= $node->textContent.' ';
        }

        return $text;
    }

    private function freshVisitor(): void
    {
        $this->sessionId = Str::random(40);
        $this->withUnencryptedCookie(config('session.cookie'), $this->sessionId);
    }

    private function workspace(): DocumentWorkspace
    {
        return DocumentWorkspace::forSession($this->sessionId);
    }
}

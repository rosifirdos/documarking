<?php

namespace Tests\Feature;

use App\Services\Document\DocumentWorkspace;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class DocumentWorkspaceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        File::deleteDirectory(storage_path('app/document-workspace'));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('app/document-workspace'));

        parent::tearDown();
    }

    public function test_stores_and_reads_artifact_with_original_extension(): void
    {
        $workspace = DocumentWorkspace::forSession('sesi-uji');

        $filename = $workspace->put('source', '%PDF-1.7 example', 'pdf');

        $this->assertSame('source.pdf', $filename);
        $this->assertTrue($workspace->has('source'));
        $this->assertSame('%PDF-1.7 example', $workspace->get('source'));
        $this->assertSame('source.pdf', $workspace->filename('source'));
        $this->assertSame('source.pdf', $workspace->state()['files']['source']);
    }

    public function test_put_file_copies_existing_file(): void
    {
        $source = (string) tempnam(sys_get_temp_dir(), 'verimark');
        file_put_contents($source, 'isi-docx');

        $workspace = DocumentWorkspace::forSession('sesi-uji');
        $filename = $workspace->putFile('protected', $source, 'docx');

        @unlink($source);

        $this->assertSame('protected.docx', $filename);
        $this->assertSame('isi-docx', $workspace->get('protected'));
    }

    public function test_artifacts_are_isolated_between_sessions(): void
    {
        $first = DocumentWorkspace::forSession('sesi-a');
        $second = DocumentWorkspace::forSession('sesi-b');

        $first->put('pattern', 'pola', 'png');

        $this->assertTrue($first->has('pattern'));
        $this->assertFalse($second->has('pattern'));
    }

    public function test_forget_removes_artifact_and_state_entry(): void
    {
        $workspace = DocumentWorkspace::forSession('sesi-uji');
        $workspace->put('pattern', 'pola', 'png');

        $workspace->forget(['pattern']);

        $this->assertFalse($workspace->has('pattern'));
        $this->assertArrayNotHasKey('pattern', $workspace->state()['files'] ?? []);
    }

    public function test_flush_removes_whole_workspace(): void
    {
        $workspace = DocumentWorkspace::forSession('sesi-uji');
        $workspace->put('source', 'berkas', 'pdf');

        $directory = $workspace->directory();
        $workspace->flush();

        $this->assertDirectoryDoesNotExist($directory);
        $this->assertFalse($workspace->has('source'));
    }

    public function test_prune_removes_workspace_older_than_ttl(): void
    {
        $workspace = DocumentWorkspace::forSession('sesi-lama');
        $workspace->put('source', 'berkas', 'pdf');

        $old = now()->subHours(48)->getTimestamp();
        touch($workspace->directory(), $old);

        DocumentWorkspace::prune(24);

        $this->assertDirectoryDoesNotExist($workspace->directory());
    }

    public function test_merge_state_keeps_existing_metadata(): void
    {
        $workspace = DocumentWorkspace::forSession('sesi-uji');
        $workspace->mergeState(['document' => ['owner' => 'PT Contoh']]);
        $workspace->mergeState(['document' => ['recipient' => 'Budi']]);

        $this->assertSame('PT Contoh', $workspace->state()['document']['owner']);
        $this->assertSame('Budi', $workspace->state()['document']['recipient']);
    }
}

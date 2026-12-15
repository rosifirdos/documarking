<?php

namespace Tests\Feature;

use App\Services\Document\DocumentId;
use App\Services\Document\DocumentRegistry;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use Tests\TestCase;

class DocumentRegistryTest extends TestCase
{
    private string $path;

    protected function setUp(): void
    {
        parent::setUp();

        $this->path = storage_path('app/testing-document-registry');
        config()->set('document.registry_path', $this->path);

        File::deleteDirectory($this->path);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->path);

        parent::tearDown();
    }

    public function test_issue_creates_record_with_generated_id(): void
    {
        $registry = new DocumentRegistry;

        $record = $registry->issue([
            'file' => ['name' => 'kontrak.pdf', 'bytes' => 1024],
            'owner' => 'PT Contoh Nusantara',
        ]);

        $this->assertTrue(DocumentId::isValid($record['docId']));
        $this->assertNotEmpty($record['issuedAt']);
        $this->assertTrue($registry->exists($record['docId']));

        $stored = $registry->find($record['docId']);

        $this->assertSame('PT Contoh Nusantara', $stored['owner']);
        $this->assertSame('kontrak.pdf', $stored['file']['name']);
        $this->assertStringContainsString('"docId"', (string) file_get_contents($registry->path($record['docId'])));
    }

    public function test_issue_accepts_explicit_doc_id_and_keeps_given_issued_at(): void
    {
        $registry = new DocumentRegistry;

        $record = $registry->issue([
            'docId' => 'VM-7F3K9Q2M',
            'issuedAt' => '2026-12-15T10:00:00+07:00',
            'recipient' => 'Budi Santoso',
        ]);

        $this->assertSame('VM-7F3K9Q2M', $record['docId']);
        $this->assertSame('2026-12-15T10:00:00+07:00', $record['issuedAt']);
        $this->assertSame('Budi Santoso', $registry->find('VM-7F3K9Q2M')['recipient']);
    }

    public function test_issue_generates_unique_ids(): void
    {
        $registry = new DocumentRegistry;
        $ids = [];

        for ($index = 0; $index < 25; $index++) {
            $ids[] = $registry->issue()['docId'];
        }

        $this->assertCount(25, array_unique($ids));
    }

    public function test_find_returns_null_for_unknown_or_invalid_id(): void
    {
        $registry = new DocumentRegistry;

        $this->assertNull($registry->find('VM-7F3K9Q2M'));
        $this->assertNull($registry->find('../rahasia'));
    }

    public function test_save_rejects_invalid_doc_id(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('ID dokumen tidak valid.');

        (new DocumentRegistry)->save('../../etc/passwd', ['owner' => 'x']);
    }

    public function test_save_replaces_existing_record(): void
    {
        $registry = new DocumentRegistry;
        $registry->issue(['docId' => 'VM-7F3K9Q2M', 'owner' => 'Lama']);
        $registry->save('VM-7F3K9Q2M', ['owner' => 'Baru']);

        $this->assertSame('Baru', $registry->find('VM-7F3K9Q2M')['owner']);
    }
}

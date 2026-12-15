<?php

namespace Tests\Unit\Document;

use App\Services\Document\DocumentId;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class DocumentIdTest extends TestCase
{
    public function test_generated_id_uses_public_format(): void
    {
        $docId = DocumentId::generate();

        $this->assertTrue(DocumentId::isValid($docId));
        $this->assertStringStartsWith('VM-', $docId);
    }

    public function test_generated_ids_are_unique_enough(): void
    {
        $ids = [];

        for ($index = 0; $index < 50; $index++) {
            $ids[] = DocumentId::generate();
        }

        $this->assertCount(50, array_unique($ids));
    }

    public function test_rejects_ambiguous_or_malformed_ids(): void
    {
        $this->assertFalse(DocumentId::isValid('VM-7F3K9Q2'));
        $this->assertFalse(DocumentId::isValid('vm-7f3k9q2m'));
        $this->assertFalse(DocumentId::isValid('VM-7F3K9Q2MI'));
        $this->assertFalse(DocumentId::isValid('../VM-7F3K9Q2M'));
        $this->assertFalse(DocumentId::isValid(''));
    }

    public function test_assert_valid_throws_for_invalid_id(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DocumentId::assertValid('bukan-id');
    }
}

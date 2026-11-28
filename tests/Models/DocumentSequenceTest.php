<?php

namespace Tests\Models;

use App\Models\DocumentSequence;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Tests\Support\DatabaseBootstrapTrait;

/**
 * @internal
 */
final class DocumentSequenceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use DatabaseBootstrapTrait;

    protected $migrate     = true;
    protected $migrateOnce = true;
    protected $seed        = '';
    protected $seedOnce    = true;
    protected $refresh     = true;
    protected $namespace   = null;

    protected function setUp(): void
    {
        $this->resetDatabaseOnce();

        parent::setUp();
    }

    private function sequence(): DocumentSequence
    {
        return model(DocumentSequence::class);
    }

    public function testNextNumber_IncrementsSequentially(): void
    {
        $sequence = $this->sequence();

        $this->assertSame('1', $sequence->nextNumber('unit_basic'));
        $this->assertSame('2', $sequence->nextNumber('unit_basic'));
        $this->assertSame('3', $sequence->nextNumber('unit_basic'));
    }

    public function testNextNumber_IsolatesEachEntity(): void
    {
        $sequence = $this->sequence();

        $this->assertSame('1', $sequence->nextNumber('unit_entity', 1));
        $this->assertSame('1', $sequence->nextNumber('unit_entity', 2));
        $this->assertSame('2', $sequence->nextNumber('unit_entity', 1));
        $this->assertSame('2', $sequence->nextNumber('unit_entity', 2));
    }

    public function testNextNumber_IsolatesEachPeriod(): void
    {
        $sequence = $this->sequence();

        $this->assertSame('1', $sequence->nextNumber('unit_period', 0, '2026'));
        $this->assertSame('1', $sequence->nextNumber('unit_period', 0, '2027'));
        $this->assertSame('2', $sequence->nextNumber('unit_period', 0, '2026'));
    }

    public function testNextNumber_AppliesPrefixAndPadding(): void
    {
        $sequence = $this->sequence();

        $this->assertSame('INV-00001', $sequence->nextNumber('unit_format', 0, '', 'INV-', 5));
        $this->assertSame('INV-00002', $sequence->nextNumber('unit_format', 0, '', 'INV-', 5));
    }

    public function testPeekNumber_DoesNotConsumeSequence(): void
    {
        $sequence = $this->sequence();

        $this->assertSame('1', $sequence->peekNumber('unit_peek'));
        $this->assertSame('1', $sequence->peekNumber('unit_peek'));
        $this->assertSame('1', $sequence->nextNumber('unit_peek'));
        $this->assertSame('2', $sequence->nextNumber('unit_peek'));
    }
}

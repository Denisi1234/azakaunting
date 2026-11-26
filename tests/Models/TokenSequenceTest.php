<?php

namespace Tests\Models;

use App\Models\Tokens\Token_sequence;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Tests\Support\DatabaseBootstrapTrait;

/**
 * @internal
 */
final class TokenSequenceTest extends CIUnitTestCase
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

    public function testTokenId_ReturnsConfiguredId(): void
    {
        $token = new Token_sequence('token_alias', 'ALIAS');

        $this->assertSame('ALIAS', $token->token_id());
    }

    public function testGetValue_ConsumesConfiguredSequence(): void
    {
        $token = new Token_sequence('token_unit', 'TSEQ');

        $this->assertSame('1', $token->get_value());
        $this->assertSame('2', $token->get_value());
    }

    public function testGetValue_WithoutSaveDoesNotConsume(): void
    {
        $token = new Token_sequence('token_peek_unit', 'PSEQ');

        $this->assertSame('1', $token->get_value(false));
        $this->assertSame('1', $token->get_value(false));
        $this->assertSame('1', $token->get_value());
    }
}

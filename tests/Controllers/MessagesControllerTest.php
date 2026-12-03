<?php

namespace Tests\Controllers;

use App\Controllers\Messages;
use App\Controllers\Secure_Controller;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Test\CIUnitTestCase;
use ReflectionMethod;
use ReflectionNamedType;

/**
 * @internal
 */
final class MessagesControllerTest extends CIUnitTestCase
{
    public function testControllerExposesSmsWorkspaceEndpoints(): void
    {
        $this->assertTrue(is_subclass_of(Messages::class, Secure_Controller::class));

        foreach (['getIndex', 'getView'] as $stringMethod) {
            $this->assertTrue(method_exists(Messages::class, $stringMethod), "Missing {$stringMethod} on Messages");
            $returnType = (new ReflectionMethod(Messages::class, $stringMethod))->getReturnType();
            $this->assertInstanceOf(ReflectionNamedType::class, $returnType);
            $this->assertSame('string', $returnType->getName());
        }

        foreach (['send', 'send_form'] as $responseMethod) {
            $this->assertTrue(method_exists(Messages::class, $responseMethod), "Missing {$responseMethod} on Messages");
            $returnType = (new ReflectionMethod(Messages::class, $responseMethod))->getReturnType();
            $this->assertInstanceOf(ReflectionNamedType::class, $returnType);
            $this->assertSame(ResponseInterface::class, $returnType->getName());
        }
    }

    public function testSmsViewUsesOdooPaperSheetComposer(): void
    {
        $root   = dirname(__DIR__, 2);
        $source = (string) file_get_contents($root . '/app/Views/messages/sms.php');

        $this->assertNotSame('', $source);
        $this->assertStringNotContainsString('jumbotron', $source);
        $this->assertStringNotContainsString('glyphicon-', $source);
        $this->assertStringNotContainsString('#title_bar', $source);

        $this->assertStringContainsString('aza-cust-shell', $source);
        $this->assertStringContainsString('aza-doc-sheet', $source);
        $this->assertStringContainsString('aza-sms-form', $source);
        $this->assertStringContainsString('js-msg-recipient', $source);
    }
}

<?php

namespace Tests\Controllers;

use App\Controllers\Contacts;
use App\Controllers\Secure_Controller;
use CodeIgniter\Test\CIUnitTestCase;
use ReflectionMethod;
use ReflectionNamedType;

/**
 * @internal
 */
final class ContactsControllerTest extends CIUnitTestCase
{
    public function testControllerExposesStandaloneDirectoryEndpoint(): void
    {
        $this->assertTrue(is_subclass_of(Contacts::class, Secure_Controller::class));
        $this->assertTrue(method_exists(Contacts::class, 'getIndex'));

        $returnType = (new ReflectionMethod(Contacts::class, 'getIndex'))->getReturnType();
        $this->assertInstanceOf(ReflectionNamedType::class, $returnType);
        $this->assertSame('string', $returnType->getName());
    }

    public function testDirectoryViewUsesOdooStandaloneWorkspace(): void
    {
        $root   = dirname(__DIR__, 2);
        $source = (string) file_get_contents($root . '/app/Views/contacts/manage.php');

        $this->assertNotSame('', $source);
        $this->assertStringNotContainsString('#title_bar', $source);
        $this->assertStringNotContainsString('#table_holder', $source);
        $this->assertStringNotContainsString('bootstrap-table', $source);
        $this->assertStringNotContainsString('modal-dlg', $source);
        $this->assertStringNotContainsString('glyphicon-', $source);

        $this->assertStringContainsString('aza-cust-shell', $source);
        $this->assertStringContainsString('data-default-desktop-view="kanban"', $source);
        $this->assertStringContainsString('aza-cust-cp', $source);
        $this->assertStringContainsString('aza-cust-pipeline-bar', $source);
        $this->assertStringContainsString('aza-cust-kanban', $source);
    }
}

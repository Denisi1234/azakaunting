<?php

namespace Tests\Controllers;

use App\Controllers\Persons;
use App\Controllers\Suppliers;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Test\CIUnitTestCase;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionUnionType;

/**
 * @internal
 */
final class SuppliersControllerTest extends CIUnitTestCase
{
    public function testControllerExposesOdooAndModalCompatibleEndpoints(): void
    {
        $this->assertTrue(is_subclass_of(Suppliers::class, Persons::class));

        foreach (['getIndex', 'getView'] as $stringMethod) {
            $this->assertTrue(method_exists(Suppliers::class, $stringMethod), "Missing {$stringMethod} on Suppliers");
            $returnType = (new ReflectionMethod(Suppliers::class, $stringMethod))->getReturnType();
            $this->assertInstanceOf(ReflectionNamedType::class, $returnType);
            $this->assertSame('string', $returnType->getName());
        }

        $this->assertTrue(method_exists(Suppliers::class, 'getPrint'));
        $printType = (new ReflectionMethod(Suppliers::class, 'getPrint'))->getReturnType();
        $this->assertInstanceOf(ReflectionUnionType::class, $printType);
        $printNames = array_map(static fn (ReflectionNamedType $t): string => $t->getName(), $printType->getTypes());
        sort($printNames);
        $this->assertSame([RedirectResponse::class, 'string'], $printNames);

        foreach ([
            'getRow',
            'getSearch',
            'getSuggest',
            'suggest_search',
            'postSave',
            'postDelete',
            'postRestore',
            'getPdf',
        ] as $responseMethod) {
            $this->assertTrue(method_exists(Suppliers::class, $responseMethod), "Missing {$responseMethod} on Suppliers");
            $returnType = (new ReflectionMethod(Suppliers::class, $responseMethod))->getReturnType();
            $this->assertInstanceOf(ReflectionNamedType::class, $returnType);
            $this->assertSame(ResponseInterface::class, $returnType->getName());
        }
    }

    public function testViewsUseOdooWorkspaceWhilePreservingModalCompatibility(): void
    {
        $root = dirname(__DIR__, 2);

        foreach (['manage.php', 'form.php', 'supplier_doc.php'] as $file) {
            $source = (string) file_get_contents($root . '/app/Views/suppliers/' . $file);
            $this->assertNotSame('', $source, "Failed to read {$file}");
            $this->assertStringNotContainsString('#title_bar', $source);
            $this->assertStringNotContainsString('#table_holder', $source);
            $this->assertStringNotContainsString('bootstrap-table', $source);
            $this->assertStringNotContainsString('modal-dlg', $source);
            $this->assertStringNotContainsString('glyphicon-', $source);
        }

        $manageSource = (string) file_get_contents($root . '/app/Views/suppliers/manage.php');
        $this->assertStringContainsString('aza-cust-shell', $manageSource);
        $this->assertStringContainsString('aza-cust-cp', $manageSource);
        $this->assertStringContainsString('aza-cust-pipeline-bar', $manageSource);
        $this->assertStringContainsString('aza-cust-kanban', $manageSource);

        $formSource = (string) file_get_contents($root . '/app/Views/suppliers/form.php');
        $this->assertStringContainsString('aza-doc-sheet', $formSource);
        $this->assertStringContainsString('aza-doc-statusbar', $formSource);
        $this->assertStringContainsString('aza-supplier-form', $formSource);

        $docSource = (string) file_get_contents($root . '/app/Views/suppliers/supplier_doc.php');
        $this->assertStringContainsString('partial/doc_templates/bootstrap_document', $docSource);
        $this->assertStringContainsString('EnterpriseDocumentBuilder::fromSupplierProfile', $docSource);

        $modalSource = (string) file_get_contents($root . '/app/Views/suppliers/modal_form.php');
        $this->assertStringContainsString('supplier_form', $modalSource);
        $this->assertStringContainsString('dialog_support.hide()', $modalSource);
    }
}

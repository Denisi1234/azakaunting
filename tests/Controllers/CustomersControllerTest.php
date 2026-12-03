<?php

namespace Tests\Controllers;

use App\Controllers\Customers;
use App\Controllers\Persons;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Test\CIUnitTestCase;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionUnionType;

/**
 * @internal
 */
final class CustomersControllerTest extends CIUnitTestCase
{
    public function testControllerExposesOdooAndModalCompatibleEndpoints(): void
    {
        $this->assertTrue(is_subclass_of(Customers::class, Persons::class));

        foreach (['getIndex', 'getView', 'getCsvImport'] as $stringMethod) {
            $this->assertTrue(method_exists(Customers::class, $stringMethod), "Missing {$stringMethod} on Customers");
            $returnType = (new ReflectionMethod(Customers::class, $stringMethod))->getReturnType();
            $this->assertInstanceOf(ReflectionNamedType::class, $returnType);
            $this->assertSame('string', $returnType->getName());
        }

        $this->assertTrue(method_exists(Customers::class, 'getPrint'));
        $printType = (new ReflectionMethod(Customers::class, 'getPrint'))->getReturnType();
        $this->assertInstanceOf(ReflectionUnionType::class, $printType);
        $printNames = array_map(static fn (ReflectionNamedType $t): string => $t->getName(), $printType->getTypes());
        sort($printNames);
        $this->assertSame([RedirectResponse::class, 'string'], $printNames);

        $csvType = (new ReflectionMethod(Customers::class, 'getCsv'))->getReturnType();
        $this->assertInstanceOf(ReflectionNamedType::class, $csvType);
        $this->assertSame(DownloadResponse::class, $csvType->getName());

        foreach ([
            'getRow',
            'getSearch',
            'getSuggest',
            'suggest_search',
            'postSave',
            'postCheckEmail',
            'postCheckAccountNumber',
            'postDelete',
            'postRestore',
            'postImportCsvFile',
            'getPdf',
        ] as $responseMethod) {
            $this->assertTrue(method_exists(Customers::class, $responseMethod), "Missing {$responseMethod} on Customers");
            $returnType = (new ReflectionMethod(Customers::class, $responseMethod))->getReturnType();
            $this->assertInstanceOf(ReflectionNamedType::class, $returnType);
            $this->assertSame(ResponseInterface::class, $returnType->getName());
        }
    }

    public function testViewsUseOdooWorkspaceWhilePreservingModalCompatibility(): void
    {
        $root = dirname(__DIR__, 2);

        foreach (['manage.php', 'form.php', 'customer_doc.php'] as $file) {
            $source = (string) file_get_contents($root . '/app/Views/customers/' . $file);
            $this->assertNotSame('', $source, "Failed to read {$file}");
            $this->assertStringNotContainsString('#title_bar', $source);
            $this->assertStringNotContainsString('#table_holder', $source);
            $this->assertStringNotContainsString('bootstrap-table', $source);
            $this->assertStringNotContainsString('modal-dlg', $source);
            $this->assertStringNotContainsString('glyphicon-', $source);
        }

        $manageSource = (string) file_get_contents($root . '/app/Views/customers/manage.php');
        $this->assertStringContainsString('aza-cust-shell', $manageSource);
        $this->assertStringContainsString('aza-cust-cp', $manageSource);
        $this->assertStringContainsString('aza-cust-pipeline-bar', $manageSource);
        $this->assertStringContainsString('aza-cust-kanban', $manageSource);
        $this->assertStringContainsString('azaCustCsvImportModal', $manageSource);

        $formSource = (string) file_get_contents($root . '/app/Views/customers/form.php');
        $this->assertStringContainsString('aza-doc-sheet', $formSource);
        $this->assertStringContainsString('aza-doc-statusbar', $formSource);
        $this->assertStringContainsString('aza-customer-form', $formSource);

        $docSource = (string) file_get_contents($root . '/app/Views/customers/customer_doc.php');
        $this->assertStringContainsString('partial/doc_templates/bootstrap_document', $docSource);
        $this->assertStringContainsString('EnterpriseDocumentBuilder::fromCustomerProfile', $docSource);

        $modalSource = (string) file_get_contents($root . '/app/Views/customers/modal_form.php');
        $this->assertStringContainsString('customer_form', $modalSource);
        $this->assertStringContainsString('dialog_support.hide()', $modalSource);
    }
}

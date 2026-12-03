<?php

namespace Tests\Controllers;

use App\Controllers\Expenses;
use App\Controllers\Secure_Controller;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Test\CIUnitTestCase;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionUnionType;

/**
 * @internal
 */
final class ExpensesControllerTest extends CIUnitTestCase
{
    public function testGetIndexAndWorkspaceExposeOdooEndpoints(): void
    {
        $this->assertTrue(is_subclass_of(Expenses::class, Secure_Controller::class));

        foreach (['getIndex', 'getView', 'getReport', 'getReportPrint'] as $stringMethod) {
            $this->assertTrue(method_exists(Expenses::class, $stringMethod), "Missing {$stringMethod} on Expenses");
            $returnType = (new ReflectionMethod(Expenses::class, $stringMethod))->getReturnType();
            $this->assertInstanceOf(ReflectionNamedType::class, $returnType);
            $this->assertSame('string', $returnType->getName(), "{$stringMethod} must return string");
        }

        $this->assertTrue(method_exists(Expenses::class, 'getPrint'));
        $printType = (new ReflectionMethod(Expenses::class, 'getPrint'))->getReturnType();
        $this->assertInstanceOf(ReflectionUnionType::class, $printType);
        $printNames = array_map(static fn (ReflectionNamedType $t): string => $t->getName(), $printType->getTypes());
        sort($printNames);
        $this->assertSame([RedirectResponse::class, 'string'], $printNames);

        foreach (['getSearch', 'getRow', 'postSave', 'postApprove', 'postDelete', 'postRestore', 'getPdf', 'getReportPdf'] as $responseMethod) {
            $this->assertTrue(method_exists(Expenses::class, $responseMethod), "Missing {$responseMethod} on Expenses");
            $returnType = (new ReflectionMethod(Expenses::class, $responseMethod))->getReturnType();
            $this->assertInstanceOf(ReflectionNamedType::class, $returnType);
            $this->assertSame(ResponseInterface::class, $returnType->getName(), "{$responseMethod} must return ResponseInterface");
        }
    }

    public function testExpensesViewsUseOdooWorkspaceAndStandardDocuments(): void
    {
        $root  = dirname(__DIR__, 2);
        $views = ['manage.php', 'form.php', 'report.php', 'expense_doc.php', 'report_doc.php'];

        foreach ($views as $file) {
            $source = (string) file_get_contents($root . '/app/Views/expenses/' . $file);
            $this->assertNotSame('', $source, "Failed to read {$file}");
            $this->assertStringNotContainsString('#title_bar', $source);
            $this->assertStringNotContainsString('#table_holder', $source);
            $this->assertStringNotContainsString('bootstrap-table', $source);
            $this->assertStringNotContainsString('modal-dlg', $source);
            $this->assertStringNotContainsString('glyphicon-', $source);
        }

        foreach (['manage.php', 'form.php', 'report.php'] as $odooView) {
            $source = (string) file_get_contents($root . '/app/Views/expenses/' . $odooView);
            $this->assertStringContainsString('aza-exp-shell', $source);
            $this->assertStringContainsString('aza-exp-cp', $source);
        }

        $formSource = (string) file_get_contents($root . '/app/Views/expenses/form.php');
        $this->assertStringContainsString('aza-doc-sheet', $formSource);
        $this->assertStringContainsString('aza-doc-statusbar', $formSource);
        $this->assertStringContainsString('aza-stage-pipeline', $formSource);

        foreach (['expense_doc.php', 'report_doc.php'] as $docView) {
            $source = (string) file_get_contents($root . '/app/Views/expenses/' . $docView);
            $this->assertStringContainsString('partial/doc_templates/bootstrap_document', $source);
            $this->assertStringContainsString('EnterpriseDocumentBuilder::', $source);
            $this->assertStringContainsString('partial/print_receipt', $source);
        }
    }
}

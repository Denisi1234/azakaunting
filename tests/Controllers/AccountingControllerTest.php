<?php

namespace Tests\Controllers;

use App\Controllers\Accounting;
use App\Controllers\Secure_Controller;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Test\CIUnitTestCase;
use ReflectionMethod;
use ReflectionNamedType;

/**
 * @internal
 */
final class AccountingControllerTest extends CIUnitTestCase
{
    public function testGetCustomerStatementUsesStandardEnterpriseDocumentTemplate(): void
    {
        $this->assertTrue(is_subclass_of(Accounting::class, Secure_Controller::class));

        $stmtType = (new ReflectionMethod(Accounting::class, 'getCustomerStatement'))->getReturnType();
        $this->assertInstanceOf(ReflectionNamedType::class, $stmtType);
        $this->assertSame('string', $stmtType->getName());

        $pdfType = (new ReflectionMethod(Accounting::class, 'getCustomerStatementPdf'))->getReturnType();
        $this->assertInstanceOf(ReflectionNamedType::class, $pdfType);
        $this->assertSame(ResponseInterface::class, $pdfType->getName());

        $root      = dirname(__DIR__, 2);
        $docSource = (string) file_get_contents($root . '/app/Views/accounting/customer_statement_doc.php');
        $this->assertStringContainsString('partial/doc_templates/bootstrap_document', $docSource);
        $this->assertStringContainsString('partial/print_receipt', $docSource);
        $this->assertStringContainsString('EnterpriseDocumentBuilder::fromCustomerStatement', $docSource);
        $this->assertStringContainsString('accounting/customerStatementPdf/', $docSource);

        $linesSource = (string) file_get_contents($root . '/app/Views/partial/doc_templates/document_lines.php');
        $this->assertStringContainsString("=== 'statement'", $linesSource);
        $this->assertStringContainsString('Charges (Debit)', $linesSource);
        $this->assertStringContainsString('Payments (Credit)', $linesSource);
    }
}

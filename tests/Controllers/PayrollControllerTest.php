<?php

namespace Tests\Controllers;

use App\Controllers\Payroll;
use App\Controllers\Secure_Controller;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Test\CIUnitTestCase;
use ReflectionMethod;

/**
 * @internal
 */
final class PayrollControllerTest extends CIUnitTestCase
{
    public function testGetIndexExposesOdooWorkspaceEndpoints(): void
    {
        $this->assertTrue(is_subclass_of(Payroll::class, Secure_Controller::class));

        $stringViews = [
            'getIndex',
            'getRuns',
            'getPayslips',
            'getWorkingDays',
            'getNewPayslip',
            'getItems',
            'getPayslip',
            'getReport',
            'getCompliance',
            'getPaye',
            'getHealthInsurance',
            'getReturns',
            'getAccountingSettings',
        ];

        foreach ($stringViews as $method) {
            $this->assertTrue(method_exists(Payroll::class, $method), "Missing {$method} on Payroll");
            $returnType = (new ReflectionMethod(Payroll::class, $method))->getReturnType();
            $this->assertNotNull($returnType, "{$method} must declare return type");
            $this->assertSame('string', $returnType->getName(), "{$method} must return string");
        }
    }

    public function testPostSaveAccountingSettingDeclaresRedirectAndJsonMutations(): void
    {
        $redirectMethods = [
            'postSave',
            'postSavePayslip',
            'postSaveItem',
            'postSaveCompliance',
            'postSavePaye',
            'postSaveHealthScheme',
            'postSaveReturn',
            'postFileReturn',
            'postSaveAccountingSetting',
        ];

        foreach ($redirectMethods as $method) {
            $this->assertTrue(method_exists(Payroll::class, $method), "Missing {$method} on Payroll");
            $returnType = (new ReflectionMethod(Payroll::class, $method))->getReturnType();
            $this->assertNotNull($returnType, "{$method} must declare return type");
            $this->assertSame(RedirectResponse::class, $returnType->getName(), "{$method} must return RedirectResponse");
        }

        foreach (['postApprove', 'postPay', 'postDelete', 'getSearch', 'getPayslipPdf', 'getRunPdf', 'getReportPdf'] as $jsonMethod) {
            $this->assertTrue(method_exists(Payroll::class, $jsonMethod), "Missing {$jsonMethod} on Payroll");
            $returnType = (new ReflectionMethod(Payroll::class, $jsonMethod))->getReturnType();
            $this->assertNotNull($returnType, "{$jsonMethod} must declare return type");
            $this->assertSame(ResponseInterface::class, $returnType->getName(), "{$jsonMethod} must return ResponseInterface");
        }
    }

    public function testGetPayslipPrintAndRunPrintUseStandardDocumentTemplates(): void
    {
        $root = dirname(__DIR__, 2);

        $this->assertFileDoesNotExist($root . '/app/Views/payroll/_print_header.php');

        foreach (['getPayslipPrint', 'getRunPrint', 'getReportPrint'] as $printAction) {
            $this->assertTrue(method_exists(Payroll::class, $printAction), "Missing {$printAction} on Payroll");
        }

        foreach (['payslip_doc.php', 'run_doc.php', 'report_doc.php'] as $docView) {
            $source = (string) file_get_contents($root . '/app/Views/payroll/' . $docView);
            $this->assertStringContainsString('partial/doc_templates/bootstrap_document', $source);
            $this->assertStringContainsString('EnterpriseDocumentBuilder::', $source);
            $this->assertStringContainsString('partial/print_receipt', $source);
        }

        $payslipSource = (string) file_get_contents($root . '/app/Views/payroll/payslip.php');
        $itemsSource   = (string) file_get_contents($root . '/app/Views/payroll/items.php');
        $reportSource  = (string) file_get_contents($root . '/app/Views/payroll/report.php');

        $this->assertStringContainsString('payroll/payslipPrint/', $payslipSource);
        $this->assertStringContainsString('payroll/runPrint/', $itemsSource);
        $this->assertStringContainsString('payroll/reportPrint', $reportSource);
    }
}

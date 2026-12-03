<?php

namespace Tests\Controllers;

use App\Controllers\Employees;
use App\Controllers\Persons;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Test\CIUnitTestCase;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionUnionType;

/**
 * @internal
 */
final class EmployeesControllerTest extends CIUnitTestCase
{
    public function testControllerExposesOdooAndModalCompatibleEndpoints(): void
    {
        $this->assertTrue(is_subclass_of(Employees::class, Persons::class));

        foreach (['getIndex', 'getView'] as $stringMethod) {
            $this->assertTrue(method_exists(Employees::class, $stringMethod), "Missing {$stringMethod} on Employees");
            $returnType = (new ReflectionMethod(Employees::class, $stringMethod))->getReturnType();
            $this->assertInstanceOf(ReflectionNamedType::class, $returnType);
            $this->assertSame('string', $returnType->getName());
        }

        $this->assertTrue(method_exists(Employees::class, 'getPrint'));
        $printType = (new ReflectionMethod(Employees::class, 'getPrint'))->getReturnType();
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
            'getCheckUsername',
        ] as $responseMethod) {
            $this->assertTrue(method_exists(Employees::class, $responseMethod), "Missing {$responseMethod} on Employees");
            $returnType = (new ReflectionMethod(Employees::class, $responseMethod))->getReturnType();
            $this->assertInstanceOf(ReflectionNamedType::class, $returnType);
            $this->assertSame(ResponseInterface::class, $returnType->getName());
        }
    }

    public function testViewsRemoveAllLegacyMarkupAndSupportOdooOnboarding(): void
    {
        $root = dirname(__DIR__, 2);

        $this->assertFileDoesNotExist($root . '/app/Views/employees/form_page.php');
        $this->assertFileDoesNotExist($root . '/app/Views/employees/form_hr_info.php');

        foreach (['manage.php', 'form.php', 'employee_doc.php'] as $file) {
            $source = (string) file_get_contents($root . '/app/Views/employees/' . $file);
            $this->assertNotSame('', $source, "Failed to read {$file}");
            $this->assertStringNotContainsString('#title_bar', $source);
            $this->assertStringNotContainsString('#table_holder', $source);
            $this->assertStringNotContainsString('bootstrap-table', $source);
            $this->assertStringNotContainsString('modal-dlg', $source);
            $this->assertStringNotContainsString('glyphicon-', $source);
            $this->assertStringNotContainsString('o-inv-shell', $source);
            $this->assertStringNotContainsString('window.dialog_support', $source);
            $this->assertStringNotContainsString('<style', $source);
        }

        $manageSource = (string) file_get_contents($root . '/app/Views/employees/manage.php');
        $this->assertStringContainsString('aza-cust-shell', $manageSource);
        $this->assertStringContainsString('aza-emp-dept-aside', $manageSource);
        $this->assertStringContainsString('aza-cust-kanban', $manageSource);
        $this->assertStringContainsString('aza-cust-graph-wrap', $manageSource);

        $formSource = (string) file_get_contents($root . '/app/Views/employees/form.php');
        $this->assertStringContainsString('aza-doc-sheet', $formSource);
        $this->assertStringContainsString('aza-employee-form', $formSource);
        $this->assertStringContainsString('js-emp-role-card', $formSource);
        $this->assertStringContainsString('aza-emp-gen-pwd', $formSource);
        $this->assertStringContainsString('aza-emp-perm-grid', $formSource);

        $docSource = (string) file_get_contents($root . '/app/Views/employees/employee_doc.php');
        $this->assertStringContainsString('partial/doc_templates/bootstrap_document', $docSource);
        $this->assertStringContainsString('EnterpriseDocumentBuilder::fromEmployeeProfile', $docSource);

        $modalSource = (string) file_get_contents($root . '/app/Views/employees/modal_form.php');
        $this->assertStringContainsString('employee_form', $modalSource);
        $this->assertStringContainsString('dialog_support.hide()', $modalSource);
    }
}

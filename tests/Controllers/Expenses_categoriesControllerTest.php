<?php

namespace Tests\Controllers;

use App\Controllers\Expenses_categories;
use App\Controllers\Secure_Controller;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Test\CIUnitTestCase;
use ReflectionMethod;

/**
 * @internal
 */
final class Expenses_categoriesControllerTest extends CIUnitTestCase
{
    public function testGetIndexAndCrudExposeOdooEndpoints(): void
    {
        $this->assertTrue(is_subclass_of(Expenses_categories::class, Secure_Controller::class));

        foreach (['getIndex', 'getView'] as $stringMethod) {
            $this->assertTrue(method_exists(Expenses_categories::class, $stringMethod), "Missing {$stringMethod}");
            $returnType = (new ReflectionMethod(Expenses_categories::class, $stringMethod))->getReturnType();
            $this->assertNotNull($returnType);
            $this->assertSame('string', $returnType->getName());
        }

        foreach (['getSearch', 'getRow', 'postSave', 'postDelete'] as $responseMethod) {
            $this->assertTrue(method_exists(Expenses_categories::class, $responseMethod), "Missing {$responseMethod}");
            $returnType = (new ReflectionMethod(Expenses_categories::class, $responseMethod))->getReturnType();
            $this->assertNotNull($returnType);
            $this->assertSame(ResponseInterface::class, $returnType->getName());
        }
    }

    public function testCategoryViewsUseOdooWorkspaceWithoutLegacyMarkup(): void
    {
        $root = dirname(__DIR__, 2);

        $manageSource = (string) file_get_contents($root . '/app/Views/expenses_categories/manage.php');
        $formSource   = (string) file_get_contents($root . '/app/Views/expenses_categories/form.php');

        foreach ([$manageSource, $formSource] as $source) {
            $this->assertStringNotContainsString('#title_bar', $source);
            $this->assertStringNotContainsString('#table_holder', $source);
            $this->assertStringNotContainsString('bootstrap-table', $source);
            $this->assertStringNotContainsString('modal-dlg', $source);
            $this->assertStringNotContainsString('glyphicon-', $source);
            $this->assertStringContainsString('aza-exp-shell', $source);
            $this->assertStringContainsString('aza-exp-cp', $source);
        }

        $this->assertStringContainsString('azaNewExpCategoryModal', $manageSource);
        $this->assertStringContainsString('aza-exp-table', $manageSource);
        $this->assertStringContainsString('aza-doc-sheet', $formSource);
        $this->assertStringContainsString('aza-doc-statusbar', $formSource);
    }
}

<?php

namespace Tests\Controllers;

use App\Controllers\Salary_structures;
use App\Controllers\Secure_Controller;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\Test\CIUnitTestCase;
use ReflectionMethod;

/**
 * @internal
 */
final class Salary_structuresControllerTest extends CIUnitTestCase
{
    public function testGetIndexExposesSalaryStructureEndpoints(): void
    {
        $this->assertTrue(is_subclass_of(Salary_structures::class, Secure_Controller::class));

        $indexReturn = (new ReflectionMethod(Salary_structures::class, 'getIndex'))->getReturnType();
        $viewReturn  = (new ReflectionMethod(Salary_structures::class, 'getView'))->getReturnType();
        $saveReturn  = (new ReflectionMethod(Salary_structures::class, 'postSave'))->getReturnType();

        $this->assertNotNull($indexReturn);
        $this->assertNotNull($viewReturn);
        $this->assertNotNull($saveReturn);
        $this->assertSame('string', $indexReturn->getName());
        $this->assertSame('string', $viewReturn->getName());
        $this->assertSame(RedirectResponse::class, $saveReturn->getName());
    }
}

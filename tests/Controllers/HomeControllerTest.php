<?php

namespace Tests\Controllers;

use App\Controllers\Home;
use App\Models\Employee;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\Test\CIUnitTestCase;
use ReflectionClass;

final class HomeControllerTest extends CIUnitTestCase
{
    public function testGetLogout_RedirectsToLogin(): void
    {
        $employee = $this->createMock(Employee::class);
        $employee->expects($this->once())->method('logout');

        $response = $this->makeController($employee)->getLogout();

        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringEndsWith('/login', $response->getHeaderLine('Location'));
    }

    public function testGetChangePassword_RejectsAnotherEmployeeForNonAdmin(): void
    {
        $employee = $this->createMock(Employee::class);
        $employee->method('get_logged_in_employee_info')->willReturn((object) ['person_id' => 2]);
        $employee->expects($this->never())->method('get_info');

        $response = $this->makeController($employee)->getChangePassword(3);

        $this->assertSame(403, $response->getStatusCode());
    }

    public function testPostSave_UsesStoredUsernameAndPreservesAccountIdentity(): void
    {
        $employee = $this->makeEmployee();
        $employee->expects($this->once())->method('check_password')->with('cashier', 'old-password')->willReturn(true);
        $employee->expects($this->once())->method('change_password')->with(
            $this->callback(static fn (array $data): bool => ! isset($data['username'])
                && $data['hash_version'] === 2
                && password_verify('new-password', $data['password'])),
            2,
        )->willReturn(true);

        $response = $this->makeController($employee, [
            'username' => 'different-account',
            'current_password' => 'old-password',
            'password' => 'new-password',
            'repeat_password' => 'new-password',
        ])->postSave(2);

        $this->assertTrue(json_decode($response->getBody(), true)['success']);
    }

    public function testPostSave_RejectsMissingNewPassword(): void
    {
        $employee = $this->makeEmployee();
        $employee->method('check_password')->willReturn(true);
        $employee->expects($this->never())->method('change_password');

        $response = $this->makeController($employee, ['current_password' => 'old-password'])->postSave();

        $this->assertFalse(json_decode($response->getBody(), true)['success']);
    }

    public function testPostSave_RejectsMismatchedPasswordConfirmation(): void
    {
        $employee = $this->makeEmployee();
        $employee->method('check_password')->with('cashier', 'old-password')->willReturn(true);
        $employee->expects($this->never())->method('change_password');

        $response = $this->makeController($employee, [
            'current_password' => 'old-password',
            'password' => 'new-password',
            'repeat_password' => 'different-password',
        ])->postSave();

        $this->assertFalse(json_decode($response->getBody(), true)['success']);
    }

    private function makeEmployee(): Employee
    {
        $employee = $this->createMock(Employee::class);
        $employee->method('get_logged_in_employee_info')->willReturn((object) ['person_id' => 2]);
        $employee->method('get_info')->with(2)->willReturn((object) [
            'person_id' => 2,
            'organization_id' => 1,
            'deleted' => 0,
            'username' => 'cashier',
        ]);

        return $employee;
    }

    private function makeController(Employee $employee, array $post = []): Home
    {
        $request = $this->createMock(IncomingRequest::class);
        $request->method('getPost')->willReturnCallback(static fn (string $key) => $post[$key] ?? null);

        $class = new ReflectionClass(Home::class);
        $controller = $class->newInstanceWithoutConstructor();
        $class->getProperty('employee')->setValue($controller, $employee);
        $class->getProperty('request')->setValue($controller, $request);
        $class->getProperty('response')->setValue($controller, service('response'));

        return $controller;
    }
}

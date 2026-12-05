<?php

namespace App\Filters;

use App\Libraries\TenantContext;
use App\Models\Employee;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\Exceptions\RedirectException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class IsLoggedIn implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $path = trim($request->getUri()->getPath(), '/');
        if (str_starts_with($path, 'index.php/')) {
            $path = substr($path, strlen('index.php/'));
        }
        if (
            $path === 'super_admin'
            || str_starts_with($path, 'super_admin/')
            || $path === 'admin'
            || str_starts_with($path, 'admin/')
        ) {
            return null;
        }

        $employee = model(Employee::class);

        $loggedIn = $employee->is_logged_in();
        if ($loggedIn && $employee->getAssignedOrganizationId((int) session('person_id')) !== TenantContext::getOrganizationId()) {
            $employee->logout();
            $loggedIn = false;
        }

        if (! $loggedIn) {
            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON([
                        'success' => false,
                        'message' => 'Session expired. Please log in again.',
                    ]);
            }

            throw new RedirectException('login');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}

<?php

namespace App\Filters;

use App\Libraries\PlatformOperator;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

final class PlatformAccess implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null): ?ResponseInterface
    {
        $operator = PlatformOperator::current();
        if ($operator === null) {
            return redirect()->to('super_admin/login');
        }
        if (! empty($arguments) && ! in_array($operator['role'], $arguments, true)) {
            return service('response')->setStatusCode(403)->setBody('Your platform role cannot perform this action.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null): void
    {
    }
}

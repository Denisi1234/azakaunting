<?php

namespace App\Controllers;

use App\Models\Employee;
use CodeIgniter\HTTP\ResponseInterface;

class PublicSite extends BaseController
{
    public function getIndex(): ResponseInterface|string
    {
        $employee   = model(Employee::class);
        $isLoggedIn = $employee->is_logged_in();

        return view('public/landing', [
            'is_logged_in' => $isLoggedIn,
            'login_url'    => site_url('login'),
            'app_url'      => site_url('home'),
            'register_url' => site_url('register'),
        ]);
    }
}

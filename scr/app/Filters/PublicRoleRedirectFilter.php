<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class PublicRoleRedirectFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $userId = (int) session('user_id');
        $role = (string) session('role');
        $path = trim(uri_string(), '/');

        if ($userId > 0
            && in_array($role, ['admin', 'staff'], true)
            && in_array($path, ['auth/login', 'auth/signup'], true)) {
            return redirect()->to(site_url('admin/dashboard'));
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}

<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * AdminFilter - chỉ cho phép vai trò staff/admin truy cập /admin/*.
 */
class AdminFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $userId = session('user_id');
        $role   = session('role');

        if (! $userId) {
            return redirect()->to(site_url('auth/login'))
                ->with('error', 'Vui lòng đăng nhập để tiếp tục.');
        }

        if (! in_array($role, ['staff', 'admin'], true)) {
            $response = service('response');
            $response->setStatusCode(403);
            $response->setBody(view('errors/html/error_403', [
                'configs' => (new \App\Models\SystemConfigModel())->allAsKeyed(),
            ]));
            return $response;
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        //
    }
}

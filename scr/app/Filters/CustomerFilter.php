<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * CustomerFilter - chỉ cho phép vai trò customer truy cập /customer/*.
 */
class CustomerFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $userId = session('user_id');
        $role   = session('role');

        if (! $userId || $role !== 'customer') {
            if ($request->isAJAX()) {
                return service('response')->setStatusCode(401)->setJSON([
                    'success' => false,
                    'code' => 'session',
                    'message' => 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.',
                    'csrf_token' => csrf_hash(),
                ]);
            }
            return redirect()->to(site_url('auth/login'))
                            ->with('error', 'Bạn phải đăng nhập với vai trò khách hàng để truy cập trang này.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        //
    }
}

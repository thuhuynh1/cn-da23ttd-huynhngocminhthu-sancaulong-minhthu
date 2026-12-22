<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;

/**
 * Customer\Dashboard - trang khách hàng (cần đăng nhập với vai trò customer).
 */
class Dashboard extends BaseController
{
    public function index()
    {
        // Chỉ cho phép customer
        $redirect = $this->requireRole('customer');
        if ($redirect !== null) {
            return $redirect;
        }

        $bookingModel = new \App\Models\BookingModel();

        return view('customer/dashboard', [
            'currentUser' => $this->currentUser,
            'config'      => $this->siteConfig(),
            'history'     => $bookingModel->historyOf((int) $this->currentUser['id']),
        ]);
    }
}

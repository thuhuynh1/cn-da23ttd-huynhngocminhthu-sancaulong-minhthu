<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\ReportService;

class Dashboard extends BaseController
{
    protected ReportService $reportService;

    public function __construct()
    {
        $this->reportService = new ReportService();
    }

    public function index()
    {
        $redirect = $this->requireRole('admin', 'staff');
        if ($redirect !== null) {
            return $redirect;
        }

        $isAdmin = $this->currentUser['role'] === 'admin';
        $metrics = $this->reportService->dashboardMetrics($isAdmin);
        $this->logAction('VIEW_DASHBOARD', 'admin', null, 'Truy cập bảng điều khiển');

        return view('admin/dashboard', [
            'metrics' => $metrics,
            'isAdmin' => $isAdmin,
            'currentUser' => $this->currentUser,
            'configs' => $this->siteConfig(),
        ]);
    }
}

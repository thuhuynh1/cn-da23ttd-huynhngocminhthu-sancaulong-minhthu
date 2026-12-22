<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\ReportService;

class ReportManager extends BaseController
{
    protected ReportService $reportService;

    public function __construct()
    {
        $this->reportService = new ReportService();
    }

    public function revenue()
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        try {
            return view('admin/reports/revenue', [
                'report' => $this->reportService->revenueReport($this->request->getGet()),
                'currentUser' => $this->currentUser,
                'configs' => $this->siteConfig(),
            ]);
        } catch (\InvalidArgumentException $exception) {
            return $this->response->setStatusCode(400)->setBody(esc($exception->getMessage()));
        }
    }

    public function customers()
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        try {
            return view('admin/reports/customers', [
                'report' => $this->reportService->customerReport($this->request->getGet()),
                'currentUser' => $this->currentUser,
                'configs' => $this->siteConfig(),
            ]);
        } catch (\InvalidArgumentException $exception) {
            return $this->response->setStatusCode(400)->setBody(esc($exception->getMessage()));
        }
    }

    public function revenueCsv(string $dataset)
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        if (in_array($dataset, ['court', 'time-slot', 'slot'], true)) {
            return $this->response->setStatusCode(404)->setBody('Không tìm thấy báo cáo Excel này.');
        }

        try {
            return $this->exportResponse($this->reportService->revenueCsv(
                $this->request->getGet(),
                $dataset,
                (string) ($this->currentUser['full_name'] ?? '')
            ));
        } catch (\InvalidArgumentException $exception) {
            return $this->response->setStatusCode(400)->setBody(esc($exception->getMessage()));
        }
    }

    public function customersCsv(string $dataset = 'completed')
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        try {
            return $this->exportResponse($this->reportService->customerCsv(
                $this->request->getGet(),
                $dataset,
                (string) ($this->currentUser['full_name'] ?? '')
            ));
        } catch (\InvalidArgumentException $exception) {
            return $this->response->setStatusCode(400)->setBody(esc($exception->getMessage()));
        }
    }

    private function exportResponse(array $export)
    {
        return $this->response
            ->setHeader('Content-Type', $export['content_type'])
            ->setHeader('Content-Disposition', 'attachment; filename="' . $export['filename'] . '"')
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate')
            ->setBody($export['content']);
    }
}

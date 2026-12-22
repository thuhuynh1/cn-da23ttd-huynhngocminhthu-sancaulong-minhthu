<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ActionLogModel;

class LogManager extends BaseController
{
    public function index()
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $filters = [
            'date_from' => (string) $this->request->getGet('date_from'),
            'date_to' => (string) $this->request->getGet('date_to'),
            'user_id' => max(0, (int) $this->request->getGet('user_id')),
            'action' => trim((string) $this->request->getGet('action')),
        ];
        foreach (['date_from', 'date_to'] as $dateKey) {
            if ($filters[$dateKey] !== '') {
                if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $filters[$dateKey], $parts)
                    || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
                    return $this->response->setStatusCode(400)->setBody('Ngày lọc không hợp lệ.');
                }
            }
        }
        if ($filters['date_from'] !== '' && $filters['date_to'] !== '' && $filters['date_from'] > $filters['date_to']) {
            return $this->response->setStatusCode(400)->setBody('Khoảng ngày không hợp lệ.');
        }

        $page = max(1, (int) $this->request->getGet('page'));
        $model = new ActionLogModel();
        $result = $model->searchPage($filters, $page);
        foreach ($result['rows'] as &$log) {
            if (($log['action'] ?? '') === 'LOGIN_FAILED') {
                $log['description'] = preg_replace('/\s+từ IP\s+.*$/iu', '', (string) ($log['description'] ?? ''))
                    ?? (string) ($log['description'] ?? '');
            }
        }
        unset($log);

        return view('admin/logs/index', [
            'logs' => $result['rows'],
            'total' => $result['total'],
            'page' => $page,
            'totalPages' => (int) ceil($result['total'] / 30),
            'filters' => $filters,
            'actors' => $model->actors(),
            'currentUser' => $this->currentUser,
            'configs' => $this->siteConfig(),
        ]);
    }
}

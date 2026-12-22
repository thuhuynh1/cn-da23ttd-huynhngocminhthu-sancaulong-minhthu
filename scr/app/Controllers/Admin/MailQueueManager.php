<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\MailService;

class MailQueueManager extends BaseController
{
    public function run()
    {
        $redirect = $this->requireRole('admin', 'staff');
        if ($redirect !== null) {
            return $redirect;
        }

        $db = \Config\Database::connect();
        $pending = $db->table('email_queue')->where('status', 'pending')->countAllResults();
        if ($pending === 0) {
            return $this->response->setJSON([
                'success' => true,
                'sent' => 0,
                'csrf_token' => csrf_hash(),
            ]);
        }

        $lockFile = WRITEPATH . 'mail_queue.lock';
        $handle = fopen($lockFile, 'c');
        if (! $handle || ! flock($handle, LOCK_EX | LOCK_NB)) {
            if ($handle) {
                fclose($handle);
            }
            return $this->response->setJSON([
                'success' => true,
                'sent' => 0,
                'locked' => true,
                'csrf_token' => csrf_hash(),
            ]);
        }

        try {
            $sent = (new MailService())->processQueue(20);
            return $this->response->setJSON([
                'success' => true,
                'sent' => $sent,
                'csrf_token' => csrf_hash(),
            ]);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}

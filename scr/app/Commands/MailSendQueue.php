<?php

namespace App\Commands;

use App\Services\MailService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class MailSendQueue extends BaseCommand
{
    protected $group = 'mail';
    protected $name = 'mail:send-queue';
    protected $description = 'Gửi tối đa 20 thư trong hàng đợi email.';

    public function run(array $params)
    {
        CLI::write('Đã gửi ' . (new MailService())->processQueue(20) . ' thư.');
    }
}

<?php

namespace App\Services;

use App\Models\UserModel;
use CodeIgniter\Email\Email;
use Config\Email as EmailConfig;
use Config\Services;
use DateTimeImmutable;
use DateTimeZone;

class MailService
{
    public function queueNotification(int $userId, int $notificationId, string $type, string $title, string $body, ?string $link): bool
    {
        if ((int) site_config('notify_email_enabled', '0') !== 1) {
            return false;
        }
        if ($type === 'password_reset_request') {
            return false;
        }
        $user = (new UserModel())->find($userId);
        if (! $this->isEligibleNotificationRecipient($user)) {
            return false;
        }
        $recipientEmail = $this->resolveRecipientEmail($user);
        if ($this->recipientAddressProblem($recipientEmail) !== null) {
            $this->logInvalidAddress($recipientEmail);
            return false;
        }
        $db = \Config\Database::connect();
        $exists = $db->table('email_queue')
            ->where('notification_id', $notificationId)
            ->whereIn('status', ['pending', 'sent'])
            ->countAllResults();
        if ($exists > 0) {
            return true;
        }
        return (bool) $db->table('email_queue')->insert([
            'notification_id' => $notificationId,
            'to_email' => $recipientEmail,
            'status' => 'pending',
            'attempts' => 0,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function processQueue(int $limit = 20): int
    {
        $db = \Config\Database::connect();
        $rows = $db->table('email_queue')
            ->where('status', 'pending')
            ->where('attempts <', 3)
            ->orderBy('created_at', 'ASC')
            ->limit(min(20, max(1, $limit)))
            ->get()
            ->getResultArray();
        $sent = 0;

        foreach ($rows as $row) {
            $notificationId = (int) $row['notification_id'];
            $notification = $db->table('notifications')->where('id', $notificationId)->get()->getRowArray();
            if (! $notification) {
                $db->table('email_queue')->where('id', (int) $row['id'])->update(['status' => 'failed', 'attempts' => 3]);
                continue;
            }
            $notificationRow = $db->query(
                'SELECT n.*, u.full_name, u.email, u.role, u.status, u.is_guest, u.email_notifications
                 FROM notifications n JOIN users u ON u.id = n.user_id WHERE n.id = ?',
                [$notificationId]
            )->getRowArray();
            if (! $notificationRow
                || ! $this->isEligibleNotificationRecipient($notificationRow)
                || ! empty($notificationRow['mailed_at'])) {
                $db->table('email_queue')->where('id', (int) $row['id'])->update(['status' => 'sent', 'sent_at' => date('Y-m-d H:i:s')]);
                continue;
            }

            $attempts = (int) $row['attempts'] + 1;
            $db->table('email_queue')->where('id', (int) $row['id'])->update(['attempts' => $attempts]);
            try {
                if (! $this->reserveHourlyQuota((int) $notificationRow['user_id'], $notificationId)) {
                    continue;
                }
                $content = $this->renderMessage(
                    (string) $notificationRow['type'],
                    (string) $notificationRow['title'],
                    (string) $notificationRow['body'],
                    '',
                    (string) $notificationRow['full_name'],
                    (string) ($notificationRow['link'] ?? '')
                );
                $this->send((string) $row['to_email'], (string) $notificationRow['full_name'], $content['subject'], $content['html'], $content['text']);
                $now = date('Y-m-d H:i:s');
                $db->query('UPDATE notifications SET mailed_at = ? WHERE id = ? AND mailed_at IS NULL', [$now, $notificationId]);
                $db->table('email_queue')->where('id', (int) $row['id'])->update([
                    'status' => 'sent',
                    'attempts' => $attempts,
                    'sent_at' => $now,
                ]);
                $sent++;
            } catch (\Throwable $exception) {
                $db->table('email_queue')->where('id', (int) $row['id'])->update([
                    'status' => $attempts >= 3 ? 'failed' : 'pending',
                    'attempts' => $attempts,
                ]);
                log_message('error', 'Queued notification email failed: {reason}', ['reason' => $this->classifyFailure($exception)]);
            }
        }

        return $sent;
    }

    private function classifyFailure(\Throwable $exception): string
    {
        $text = strtolower($exception->getMessage());
        $host = trim((string) env('email.SMTPHost', 'smtp.gmail.com'));
        $port = max(1, min(65535, (int) env('email.SMTPPort', 587)));

        if (str_contains($text, 'smtp credentials are not configured')
            || str_contains($text, 'sender email is not configured')
            || str_contains($text, 'smtp host')
            || str_contains($text, 'smtp authentication')) {
            return 'Chưa cấu hình SMTP trong .env';
        }

        if (str_contains($text, '535')
            || str_contains($text, '530')
            || str_contains($text, 'auth')
            || str_contains($text, 'authentication')
            || str_contains($text, 'credentials')
            || str_contains($text, 'username')
            || str_contains($text, 'password')) {
            return 'Sai tên đăng nhập hoặc mật khẩu ứng dụng Gmail';
        }

        if (str_contains($text, 'openssl')
            || str_contains($text, 'starttls')
            || str_contains($text, 'tls')
            || str_contains($text, 'ssl')
            || str_contains($text, 'certificate')
            || str_contains($text, 'crypto')) {
            return 'Không bật được TLS (thiếu openssl hoặc chứng chỉ CA)';
        }

        if (str_contains($text, 'fsockopen')
            || str_contains($text, 'connection')
            || str_contains($text, 'connect')
            || str_contains($text, 'timed out')
            || str_contains($text, 'timeout')
            || str_contains($text, 'network')
            || str_contains($text, 'could not')
            || str_contains($text, 'errno')) {
            return 'Không kết nối được ' . ($host !== '' ? $host : 'smtp.gmail.com') . ':' . $port
                . ' (kiểm tra tường lửa, antivirus hoặc mạng)';
        }

        if (str_contains($text, 'unable to create email log directory')
            || str_contains($text, 'unable to write email log')) {
            return 'mail.driver đang là log nên thư chỉ được ghi vào file';
        }

        return 'Không kết nối được ' . ($host !== '' ? $host : 'smtp.gmail.com') . ':' . $port
            . ' (kiểm tra tường lửa, antivirus hoặc mạng)';
    }

    private function maskEmail(string $email): string
    {
        $email = trim($email);
        $parts = explode('@', $email, 2);
        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
            return 'email không hợp lệ';
        }

        $local = $parts[0];
        $first = function_exists('mb_substr') ? mb_substr($local, 0, 1) : substr($local, 0, 1);

        return $first . '***@' . $parts[1];
    }

    private function isStaffOrAdmin(?array $user): bool
    {
        return $user !== null
            && ($user['status'] ?? '') === 'active'
            && (int) ($user['is_guest'] ?? 0) !== 1
            && in_array($user['role'] ?? '', ['staff', 'admin'], true);
    }

    private function isEligibleNotificationRecipient(?array $user): bool
    {
        return $this->isStaffOrAdmin($user)
            && (int) ($user['email_notifications'] ?? 1) === 1;
    }

    private function recipientAddressProblem(?string $email): ?string
    {
        $email = trim((string) $email);
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return 'invalid';
        }

        $separator = strrpos($email, '@');
        if ($separator === false) {
            return 'invalid';
        }

        $domain = strtolower(substr($email, $separator + 1));
        if ($domain === 'localhost'
            || str_ends_with($domain, '.localhost')
            || preg_match('/\.(?:test|local|invalid|example)$/', $domain) === 1) {
            return 'reserved';
        }

        foreach (['example.com', 'example.org', 'example.net'] as $exampleDomain) {
            if ($domain === $exampleDomain || str_ends_with($domain, '.' . $exampleDomain)) {
                return 'reserved';
            }
        }

        return null;
    }

    private function resolveRecipientEmail(?array $user): string
    {
        if ($user === null) {
            return '';
        }

        $notifyEmail = trim((string) ($user['notify_email'] ?? ''));
        if ($notifyEmail !== '') {
            return $notifyEmail;
        }

        return trim((string) ($user['email'] ?? ''));
    }

    private function normalizeEmail(string $email): string
    {
        return strtolower(preg_replace('/\s+/u', '', trim($email)) ?? '');
    }

    private function eventRecipientKey(array $message, string $recipientEmail): string
    {
        $event = implode("\0", [
            (string) ($message['type'] ?? ''),
            (string) ($message['title'] ?? ''),
            (string) ($message['body'] ?? ''),
            (string) ($message['customer_name'] ?? ''),
            (string) ($message['link'] ?? ''),
        ]);

        return hash('sha256', $event . "\0" . $this->normalizeEmail($recipientEmail));
    }

    private function logInvalidAddress(?string $email): void
    {
        log_message(
            'warning',
            'Bỏ qua địa chỉ không hợp lệ {emailMasked}',
            ['emailMasked' => $this->maskEmail((string) $email)]
        );
    }

    private function markNotificationMailed(int $notificationId): bool
    {
        $db = \Config\Database::connect();
        $db->query(
            'UPDATE notifications SET mailed_at = ? WHERE id = ? AND mailed_at IS NULL',
            [date('Y-m-d H:i:s'), $notificationId]
        );

        return $db->affectedRows() === 1;
    }

    private function reserveHourlyQuota(int $userId, ?int $notificationId): bool
    {
        $limit = max(0, (int) site_config('notify_email_max_per_hour', '20'));
        if ($limit === 0) {
            return false;
        }

        $timezone = new DateTimeZone((string) site_config('timezone', 'Asia/Ho_Chi_Minh'));
        $now = new DateTimeImmutable('now', $timezone);
        $cutoff = $now->modify('-1 hour')->format('Y-m-d H:i:s');
        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $recipient = $db->query(
                'SELECT id FROM users WHERE id = ? FOR UPDATE',
                [$userId]
            )->getRowArray();
            if ($recipient === null) {
                $db->transCommit();
                return false;
            }

            $sent = (int) $db->table('notification_email_log')
                ->where('user_id', $userId)
                ->where('created_at >=', $cutoff)
                ->countAllResults();
            if ($sent >= $limit) {
                $db->transCommit();
                return false;
            }

            if (! $db->table('notification_email_log')->insert([
                'user_id' => $userId,
                'notification_id' => $notificationId,
                'created_at' => $now->format('Y-m-d H:i:s'),
            ])) {
                throw new \RuntimeException('Unable to reserve email quota.');
            }

            if (! $db->transStatus()) {
                throw new \RuntimeException('Unable to reserve email quota.');
            }

            $db->transCommit();

            return true;
        } catch (\Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }
    }

    private function renderMessage(
        string $type,
        string $title,
        string $body,
        string $customerName,
        string $businessName,
        string $link
    ): array {
        $businessName = trim((string) site_config('business_name', 'Sân Cầu Lông Minh Thu')) ?: 'Sân Cầu Lông Minh Thu';
        if ($type === 'password_reset_request') {
            $title = 'Yêu cầu đặt lại mật khẩu';
            $body = 'Có yêu cầu đặt lại mật khẩu từ khách ' . ($customerName !== '' ? $customerName : 'hàng') . '. '
                . 'Đăng nhập trang quản trị để xem mã và hỗ trợ khách.';
        }

        $destination = $this->notificationUrl($link);
        $date = new DateTimeImmutable(
            'now',
            new DateTimeZone((string) site_config('timezone', 'Asia/Ho_Chi_Minh'))
        );
        $time = $date->format('d/m/Y H:i');
        $subject = '[' . $businessName . '] ' . $title;
        $safeBusiness = esc($businessName, 'attr');
        $safeTitle = esc($title);
        $safeBody = nl2br(esc($body), false);
        $safeTime = esc($time);
        $safeDestination = esc($destination, 'attr');
        $safeLinkText = esc($destination);
        $html = '<!doctype html><html lang="vi"><body style="margin:0;padding:24px;background:#f3f7f4;font-family:Arial,sans-serif;color:#24352b">'
            . '<div style="max-width:560px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden">'
            . '<div style="padding:22px 26px;background:#166534;color:#fff;font-size:18px;font-weight:bold">' . $safeBusiness . '</div>'
            . '<div style="padding:26px"><h1 style="margin:0 0 16px;font-size:21px">' . $safeTitle . '</h1>'
            . '<p style="font-size:15px;line-height:1.6">' . $safeBody . '</p>'
            . '<p style="color:#66736a;font-size:13px">Thời gian: ' . $safeTime . '</p>'
            . '<p style="margin:24px 0"><a href="' . $safeDestination . '" style="display:inline-block;padding:11px 18px;border-radius:8px;background:#198754;color:#fff;text-decoration:none;font-weight:bold">Xem chi tiết</a></p>'
            . '<p style="font-size:12px;color:#66736a;word-break:break-all">' . $safeLinkText . '</p>'
            . '</div></div></body></html>';
        $text = $businessName . "\n\n" . $title . "\n\n" . $body
            . "\n\nThời gian: " . $time . "\nXem chi tiết: " . $destination;

        return ['subject' => $subject, 'html' => $html, 'text' => $text];
    }

    private function passwordResetCustomerName(string $body): string
    {
        if (preg_match('/^Khách (.+?) \([^)]*\) yêu cầu/u', $body, $matches) === 1) {
            return trim($matches[1]);
        }

        return '';
    }

    private function notificationUrl(string $link): string
    {
        $baseUrl = rtrim((string) config('App')->baseURL, '/') . '/';
        $path = $link !== '' && str_starts_with($link, '/') ? ltrim($link, '/') : 'admin/notifications';

        return $baseUrl . $path;
    }

    private function send(string $recipientEmail, string $recipientName, string $subject, string $html, string $text): void
    {
        $driver = strtolower(trim((string) env('mail.driver', 'smtp')));
        if (! in_array($driver, ['smtp', 'mail', 'log'], true)) {
            throw new \RuntimeException('Unsupported email driver.');
        }

        $config = $this->emailConfig($driver);
        if ($driver === 'log') {
            $this->writeEml($recipientEmail, $recipientName, $subject, $html, $text, $config);
            return;
        }

        /** @var Email $email */
        $email = Services::email($config, false);
        $email->setFrom($config->fromEmail, $config->fromName);
        $email->setTo($recipientEmail);
        $email->setSubject($subject);
        $email->setMailType('html');
        $email->setAltMessage($text);
        $email->setMessage($html);
        if (! $email->send()) {
            throw new \RuntimeException(strip_tags($email->printDebugger(['headers'])));
        }
    }

    private function emailConfig(string $driver): EmailConfig
    {
        $config = config(EmailConfig::class);
        $config->fromEmail = trim((string) env('email.fromEmail', $config->fromEmail));
        $config->fromName = trim((string) env('email.fromName', $config->fromName));
        if ($config->fromName === '') {
            $config->fromName = (string) site_config('business_name', 'Sân Cầu Lông Minh Thu');
        }
        if ($driver === 'log' && $config->fromEmail === '') {
            $config->fromEmail = 'no-reply@example.test';
        }

        $config->protocol = strtolower(trim((string) env('email.protocol', $driver === 'mail' ? 'mail' : 'smtp')));
        if (! in_array($config->protocol, ['smtp', 'mail'], true)) {
            throw new \RuntimeException('Unsupported email protocol.');
        }
        if ($driver !== 'log' && $driver !== $config->protocol) {
            throw new \RuntimeException('Email driver and protocol must match.');
        }

        $config->SMTPHost = trim((string) env('email.SMTPHost', 'smtp.gmail.com'));
        $config->SMTPPort = max(1, min(65535, (int) env('email.SMTPPort', 587)));
        $config->SMTPCrypto = strtolower(trim((string) env('email.SMTPCrypto', 'tls')));
        $config->SMTPUser = trim((string) env('email.SMTPUser', ''));
        $rawPassword = (string) env('email.SMTPPass', '');
        $rawPassword = trim($rawPassword);
        if (strlen($rawPassword) >= 2
            && (($rawPassword[0] === '"' && substr($rawPassword, -1) === '"')
                || ($rawPassword[0] === "'" && substr($rawPassword, -1) === "'"))) {
            $rawPassword = substr($rawPassword, 1, -1);
        }
        $config->SMTPPass = preg_replace('/\s+/u', '', $rawPassword) ?? '';
        $config->SMTPTimeout = 5;
        $config->mailType = 'html';
        $config->charset = 'UTF-8';
        $config->validate = true;

        if ($config->fromEmail === '' || filter_var($config->fromEmail, FILTER_VALIDATE_EMAIL) === false) {
            throw new \RuntimeException('Sender email is not configured.');
        }
        if ($driver !== 'log'
            && $config->protocol === 'smtp'
            && ($config->SMTPHost === '' || $config->SMTPUser === '' || $config->SMTPPass === '')) {
            throw new \RuntimeException('SMTP credentials are not configured.');
        }
        if (! in_array($config->SMTPCrypto, ['', 'tls', 'ssl'], true)) {
            throw new \RuntimeException('Unsupported SMTP encryption.');
        }

        return $config;
    }

    private function writeEml(
        string $recipientEmail,
        string $recipientName,
        string $subject,
        string $html,
        string $text,
        EmailConfig $config
    ): void {
        $directory = WRITEPATH . 'mail';
        if (! is_dir($directory) && ! mkdir($directory, 0770, true) && ! is_dir($directory)) {
            throw new \RuntimeException('Unable to create email log directory.');
        }

        $boundary = '=_sancaulong_' . bin2hex(random_bytes(16));
        $headers = [
            'Date: ' . date(DATE_RFC2822),
            'From: ' . $this->encodedName($config->fromName) . ' <' . $config->fromEmail . '>',
            'To: ' . $this->encodedName($recipientName) . ' <' . $recipientEmail . '>',
            'Subject: ' . $this->encodedName($subject),
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        ];
        $message = implode("\r\n", $headers) . "\r\n\r\n"
            . '--' . $boundary . "\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($text), 76, "\r\n")
            . '--' . $boundary . "\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html), 76, "\r\n")
            . '--' . $boundary . "--\r\n";
        $path = $directory . DIRECTORY_SEPARATOR . gmdate('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.eml';
        if (file_put_contents($path, $message, LOCK_EX) === false) {
            throw new \RuntimeException('Unable to write email log.');
        }
    }

    private function encodedName(string $value): string
    {
        $value = str_replace(["\r", "\n"], '', $value);

        return '=?UTF-8?B?' . base64_encode($value) . '?=';
    }
}

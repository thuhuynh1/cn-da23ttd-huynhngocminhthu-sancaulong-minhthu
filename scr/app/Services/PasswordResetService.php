<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;

class PasswordResetService
{
    protected BaseConnection $db;
    protected NotificationService $notificationService;

    public function __construct(?BaseConnection $db = null, ?NotificationService $notificationService = null)
    {
        $this->db = $db ?? \Config\Database::connect();
        $this->notificationService = $notificationService ?? new NotificationService();
    }

    public function requestOtp(string $identifier): ?string
    {
        $identifier = trim($identifier);
        if ($identifier === '') {
            return null;
        }

        $this->db->transBegin();
        try {
            $user = $this->db->query(
                'SELECT id, full_name, email FROM users
                 WHERE role = ? AND status = ? AND is_guest = 0
                   AND (email = ? OR phone = ?)
                 FOR UPDATE',
                ['customer', 'active', $identifier, $identifier]
            )->getRowArray();

            if (! $user) {
                $this->db->transCommit();
                return null;
            }

            $cutoff = date('Y-m-d H:i:s', time() - 60 * 60);
            $requestCount = $this->db->table('password_reset_tokens')
                ->where('user_id', (int) $user['id'])
                ->where('created_at >=', $cutoff)
                ->countAllResults();

            if ($requestCount >= 3) {
                $this->db->transCommit();
                return (string) $user['email'];
            }

            $this->invalidateUnusedTokens((int) $user['id']);
            $otp = (string) random_int(100000, 999999);
            $expiresAt = date('Y-m-d H:i:s', time() + 30 * 60);

            $inserted = $this->db->table('password_reset_tokens')->insert([
                'user_id' => (int) $user['id'],
                'token_hash' => hash('sha256', random_bytes(32)),
                'otp_code' => $this->otpHash($otp),
                'attempt_count' => 0,
                'expires_at' => $expiresAt,
                'used_at' => null,
            ]);

            if (! $inserted) {
                throw new \RuntimeException('Không thể tạo mã xác minh đặt lại mật khẩu.');
            }

            $link = '/admin/users/' . (int) $user['id'];
            $title = mb_substr('Yêu cầu đặt lại mật khẩu - ' . $user['full_name'], 0, 150);
            $body = 'Khách ' . $user['full_name'] . ' (' . $user['email']
                . ') yêu cầu đặt lại mật khẩu. MÃ XÁC MINH: ' . $otp
                . '. Hiệu lực 30 phút. Hãy gửi mã này cho khách qua Gmail hoặc điện thoại sau khi xác minh danh tính.';

            foreach (['staff', 'admin'] as $role) {
                $this->notificationService->notifyRole($role, 'password_reset_request', $title, $body, $link);
            }

            if (! $this->db->transStatus()) {
                throw new \RuntimeException('Không thể ghi nhận yêu cầu đặt lại mật khẩu.');
            }

            $this->db->transCommit();

            return (string) $user['email'];
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function verifyOtp(string $email, string $otp): array
    {
        $this->db->transBegin();
        try {
            $user = $this->db->query(
                'SELECT id, email FROM users
                 WHERE email = ? AND role = ? AND status = ? AND is_guest = 0
                 FOR UPDATE',
                [trim($email), 'customer', 'active']
            )->getRowArray();

            if (! $user) {
                $this->db->transCommit();
                return ['status' => 'invalid'];
            }

            $token = $this->db->query(
                'SELECT id, otp_code, attempt_count, expires_at
                 FROM password_reset_tokens
                 WHERE user_id = ? AND used_at IS NULL AND otp_code <> ?
                 ORDER BY id DESC LIMIT 1 FOR UPDATE',
                [(int) $user['id'], '']
            )->getRowArray();

            if (! $token || strtotime($token['expires_at']) <= time()) {
                if ($token) {
                    $this->invalidateUnusedTokens((int) $user['id']);
                }
                $this->db->transCommit();
                return ['status' => 'restart'];
            }

            if ((int) $token['attempt_count'] >= 5) {
                $this->invalidateUnusedTokens((int) $user['id']);
                $this->db->transCommit();
                return ['status' => 'restart'];
            }

            $matches = preg_match('/^\d{6}$/D', $otp) === 1
                && hash_equals((string) $token['otp_code'], $this->otpHash($otp));

            if (! $matches) {
                $attemptCount = (int) $token['attempt_count'] + 1;
                $this->db->table('password_reset_tokens')
                    ->where('id', (int) $token['id'])
                    ->update(['attempt_count' => $attemptCount]);

                if ($attemptCount >= 5) {
                    $this->invalidateUnusedTokens((int) $user['id']);
                    $this->db->transCommit();
                    return ['status' => 'restart'];
                }

                $this->db->transCommit();
                return ['status' => 'invalid'];
            }

            $this->invalidateUnusedTokens((int) $user['id']);
            if (! $this->db->transStatus()) {
                throw new \RuntimeException('Không thể xác minh mã đặt lại mật khẩu.');
            }
            $this->db->transCommit();

            return [
                'status' => 'verified',
                'user_id' => (int) $user['id'],
                'email' => (string) $user['email'],
                'token_id' => (int) $token['id'],
            ];
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function completeOtpReset(int $userId, int $tokenId, string $password): void
    {
        $this->db->transBegin();
        try {
            $user = $this->db->query(
                'SELECT id, email FROM users
                 WHERE id = ? AND role = ? AND status = ? AND is_guest = 0
                 FOR UPDATE',
                [$userId, 'customer', 'active']
            )->getRowArray();

            $token = $this->db->query(
                'SELECT id FROM password_reset_tokens
                 WHERE id = ? AND user_id = ? AND otp_code <> ?
                   AND used_at IS NOT NULL AND attempt_count < 5
                 FOR UPDATE',
                [$tokenId, $userId, '']
            )->getRowArray();

            if (! $user || ! $token) {
                throw new \DomainException('Phiên đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.');
            }

            $this->db->table('users')
                ->where('id', $userId)
                ->update(['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);

            $this->invalidateUnusedTokens($userId);
            $this->db->table('login_attempts')->where('email', $user['email'])->delete();

            if (! $this->db->transStatus()) {
                throw new \RuntimeException('Không thể hoàn tất việc đặt lại mật khẩu.');
            }

            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function notificationOtpPresentation(array $notification): ?array
    {
        if (($notification['type'] ?? '') !== 'password_reset_request'
            || preg_match('#^/admin/users/(\d+)$#D', (string) ($notification['link'] ?? ''), $linkMatch) !== 1
            || preg_match('/MÃ XÁC MINH:\s*(\d{6})/u', (string) ($notification['body'] ?? ''), $codeMatch) !== 1) {
            return null;
        }

        $customerName = '';
        $customerEmail = '';
        if (preg_match('/^Khách (.+?) \(([^()]*)\) yêu cầu/u', (string) $notification['body'], $identityMatch) === 1) {
            $customerName = $identityMatch[1];
            $customerEmail = $identityMatch[2];
        }

        $notificationTime = strtotime((string) ($notification['created_at'] ?? '')) ?: 0;
        $token = $this->db->table('password_reset_tokens')
            ->select('expires_at, used_at, attempt_count, created_at')
            ->where('user_id', (int) $linkMatch[1])
            ->where('otp_code', $this->otpHash($codeMatch[1]))
            ->where('created_at >=', date('Y-m-d H:i:s', max(0, $notificationTime - 60)))
            ->where('created_at <=', date('Y-m-d H:i:s', $notificationTime + 60))
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        $isActive = $token
            && $token['used_at'] === null
            && (int) $token['attempt_count'] < 5
            && strtotime($token['expires_at']) > time();

        $body = preg_replace(
            '/MÃ XÁC MINH:\s*\d{6}\./u',
            'Mã xác minh được hiển thị riêng bên dưới.',
            (string) $notification['body']
        );

        return [
            'customer_name' => $customerName,
            'customer_email' => $customerEmail,
            'body' => $body,
            'code' => $isActive ? $codeMatch[1] : null,
            'expires_in_minutes' => $isActive
                ? max(1, (int) ceil((strtotime($token['expires_at']) - time()) / 60))
                : null,
            'expired' => ! $isActive,
        ];
    }

    private function otpHash(string $otp): string
    {
        $key = (string) config('Encryption')->key;
        if ($key === '') {
            throw new \RuntimeException('Khóa mã hóa ứng dụng chưa được cấu hình.');
        }

        return hash_hmac('sha256', $otp, $key);
    }

    private function invalidateUnusedTokens(int $userId): void
    {
        $unusedTokens = $this->db->table('password_reset_tokens')
            ->select('id')
            ->where('user_id', $userId)
            ->where('used_at', null)
            ->get()
            ->getResultArray();
        if ($unusedTokens === []) {
            return;
        }

        $existingRows = $this->db->query(
            'SELECT used_at FROM password_reset_tokens
             WHERE user_id = ? AND used_at IS NOT NULL',
            [$userId]
        )->getResultArray();
        $usedAtValues = array_fill_keys(array_column($existingRows, 'used_at'), true);
        $candidateTime = time();

        foreach ($unusedTokens as $unusedToken) {
            do {
                $usedAt = date('Y-m-d H:i:s', $candidateTime--);
            } while (isset($usedAtValues[$usedAt]));

            $updated = $this->db->table('password_reset_tokens')
                ->where('id', (int) $unusedToken['id'])
                ->update(['used_at' => $usedAt]);
            if (! $updated) {
                throw new \RuntimeException('Không thể vô hiệu hóa mã đặt lại mật khẩu cũ.');
            }
            $usedAtValues[$usedAt] = true;
        }
    }
}

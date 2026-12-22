<?php

namespace App\Models;

/**
 * LoginAttemptModel - chống brute force.
 * Ghi lại số lần đăng nhập sai từ mỗi email + IP.
 * Khóa tạm sau N lần sai (ví dụ 5 lần).
 */
class LoginAttemptModel extends BaseModel
{
    protected $table      = 'login_attempts';
    protected $primaryKey = 'id';
    protected $allowedFields = ['email', 'ip_address', 'attempt_count', 'locked_until'];

    /**
     * Lấy bản ghi attempt hiện tại cho email + IP.
     */
    public function getCurrentAttempt(string $email, string $ip): ?array
    {
        return $this->where(['email' => $email, 'ip_address' => $ip])->first();
    }

    /**
     * Kiểm tra xem email + IP có bị khóa tạm không.
     */
    public function isLocked(string $email, string $ip): bool
    {
        $attempt = $this->getCurrentAttempt($email, $ip);
        if (! $attempt) {
            return false;
        }

        if (! $attempt['locked_until']) {
            return false;
        }

        $now = new \DateTime();
        $lockTime = new \DateTime($attempt['locked_until']);

        return $now < $lockTime;
    }

    /**
     * Tăng số lần đăng nhập sai, khóa tạm nếu vượt ngưỡng.
     * Thực hiện cảnh báo sau 5 lần sai, khóa 15 phút.
     */
    public function recordFailedAttempt(string $email, string $ip): void
    {
        $attempt = $this->getCurrentAttempt($email, $ip);
        $now = new \DateTime();
        $max_attempts = 5;
        $lock_minutes = 15;

        if (! $attempt) {
            $this->insert([
                'email'       => $email,
                'ip_address'  => $ip,
                'attempt_count' => 1,
                'locked_until' => null,
            ]);
        } else {
            $newCount = $attempt['attempt_count'] + 1;
            $lockUntil = null;

            if ($newCount >= $max_attempts) {
                $lockUntil = $now->modify("+{$lock_minutes} minutes")->format('Y-m-d H:i:s');
            }

            $this->update($attempt['id'], [
                'attempt_count' => $newCount,
                'locked_until'  => $lockUntil,
            ]);
        }
    }

    /**
     * Reset attempt sau đăng nhập thành công.
     */
    public function clearAttempts(string $email, string $ip): void
    {
        $this->where(['email' => $email, 'ip_address' => $ip])->delete();
    }
}

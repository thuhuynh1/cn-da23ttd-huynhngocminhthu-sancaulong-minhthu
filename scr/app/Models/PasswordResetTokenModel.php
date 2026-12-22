<?php

namespace App\Models;

/**
 * PasswordResetTokenModel - quên mật khẩu.
 * Lưu token dùng một lần, có hạn (ví dụ 30 phút).
 * Token được lưu dạng hash để không expose nếu DB bị dump.
 */
class PasswordResetTokenModel extends BaseModel
{
    protected $table      = 'password_reset_tokens';
    protected $primaryKey = 'id';
    protected $allowedFields = ['user_id', 'token_hash', 'expires_at', 'used_at'];

    /**
     * Tạo token quên mật khẩu cho user.
     * Trả về token plain (gửi email), lưu hash vào DB.
     */
    public function createToken(int $userId, int $expiryMinutes = 30): string
    {
        // Tạo token random
        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);

        $expiresAt = (new \DateTime())->modify("+{$expiryMinutes} minutes")->format('Y-m-d H:i:s');

        $this->insert([
            'user_id'    => $userId,
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
        ]);

        return $token;
    }

    /**
     * Xác nhận token: kiểm tra tồn tại, chưa dùng, chưa hết hạn.
     * Trả về user_id nếu hợp lệ, null ngược lại.
     */
    public function verifyToken(string $token): ?int
    {
        $tokenHash = hash('sha256', $token);
        $now = new \DateTime();

        $row = $this->where('token_hash', $tokenHash)
                    ->where('used_at', null)  // Chưa dùng
                    ->first();

        if (! $row) {
            return null;
        }

        $expiresAt = new \DateTime($row['expires_at']);
        if ($now > $expiresAt) {
            return null;  // Hết hạn
        }

        return (int) $row['user_id'];
    }

    /**
     * Đánh dấu token đã dùng (sau khi đặt mật khẩu mới thành công).
     */
    public function markAsUsed(string $token): void
    {
        $tokenHash = hash('sha256', $token);
        $this->where('token_hash', $tokenHash)
              ->update(['used_at' => date('Y-m-d H:i:s')]);
    }
}

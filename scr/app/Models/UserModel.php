<?php

namespace App\Models;

/**
 * UserModel - tài khoản (admin / staff / customer).
 */
class UserModel extends BaseModel
{
    protected $table      = 'users';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'full_name', 'email', 'notify_email', 'email_notifications', 'phone',
        'password_hash', 'role', 'status', 'is_guest',
        'booking_blocked_until', 'booking_block_reason',
    ];

    /**
     * Tìm người dùng theo email (dùng cho đăng nhập).
     */
    public function findByEmail(string $email): ?array
    {
        $row = $this->where('email', $email)->first();

        return $row ?: null;
    }
}

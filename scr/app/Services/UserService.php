<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;

class UserService
{
    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    public function deletionEligibility(int $userId, int $currentUserId): array
    {
        $user = $this->db->table('users')
            ->select('id, role, status')
            ->where('id', $userId)
            ->get()
            ->getRowArray();

        if (! $user) {
            return ['can_delete' => false, 'reason' => 'Người dùng không tồn tại.', 'counts' => []];
        }

        $orderCount = $this->db->table('bookings')
            ->groupStart()
                ->where('customer_id', $userId)
                ->orWhere('staff_id', $userId)
            ->groupEnd()
            ->countAllResults();
        $cancellationCount = $this->db->table('cancellations')
            ->where('cancelled_by', $userId)
            ->countAllResults();
        $paymentCount = $this->db->table('payments')
            ->where('confirmed_by', $userId)
            ->countAllResults();
        $activeAdminCount = $user['role'] === 'admin'
            ? $this->db->table('users')
                ->where('role', 'admin')
                ->where('status', 'active')
                ->countAllResults()
            : null;

        $counts = [
            'orders' => (int) $orderCount,
            'cancellations' => (int) $cancellationCount,
            'payments' => (int) $paymentCount,
            'active_admins' => $activeAdminCount,
        ];
        $reasons = [];

        if ($userId === $currentUserId) {
            $reasons[] = 'Không thể xóa tài khoản đang đăng nhập.';
        }
        if ($user['role'] === 'admin' && $user['status'] === 'active' && $activeAdminCount <= 1) {
            $reasons[] = 'Không thể xóa quản trị viên cuối cùng đang hoạt động.';
        }
        if ($orderCount > 0) {
            $reasons[] = "Tài khoản đã có {$orderCount} đơn đặt sân nên không thể xóa. Hãy dùng Khóa tài khoản.";
        }
        if ($cancellationCount > 0) {
            $reasons[] = "Tài khoản đã có {$cancellationCount} bản ghi hủy nên không thể xóa.";
        }
        if ($paymentCount > 0) {
            $reasons[] = "Tài khoản đã xác nhận {$paymentCount} khoản thanh toán nên không thể xóa.";
        }

        return [
            'can_delete' => $reasons === [],
            'reason' => implode(' ', $reasons),
            'counts' => $counts,
            'user' => $user,
        ];
    }

    public function deleteIfEligible(int $userId, int $currentUserId): array
    {
        $this->db->transBegin();

        try {
            $this->db->query(
                "SELECT id FROM users WHERE role = 'admin' AND status = 'active' FOR UPDATE"
            );
            $eligibility = $this->deletionEligibility($userId, $currentUserId);

            if (! $eligibility['can_delete']) {
                $this->db->transRollback();
                return $eligibility;
            }

            $this->db->table('users')->where('id', $userId)->delete();
            if ($this->db->affectedRows() !== 1 || ! $this->db->transStatus()) {
                $this->db->transRollback();
                return [
                    'can_delete' => false,
                    'reason' => 'Không thể xóa tài khoản do dữ liệu vừa thay đổi. Vui lòng tải lại trang.',
                    'counts' => $eligibility['counts'],
                    'user' => $eligibility['user'],
                ];
            }

            $this->db->transCommit();
            return $eligibility;
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }
}

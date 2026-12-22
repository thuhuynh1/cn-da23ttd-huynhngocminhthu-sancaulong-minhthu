<?php

namespace App\Services;

use App\Libraries\AppClock;

/**
 * ExpiredBookingService - Tự động dọn các đơn "giữ chỗ" hết hạn
 * 
 * Không dùng cron. Gọi method này:
 * - Khi khách xem lịch trống
 * - Khi khách xác nhận đặt
 * Để sân được nhả kịp thời.
 */
class ExpiredBookingService
{
    protected $bookingModel;
    protected $bookingSlotModel;
    protected $db;
    protected \App\Services\NotificationService $notificationService;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
        $this->bookingModel = new \App\Models\BookingModel();
        $this->bookingSlotModel = new \App\Models\BookingSlotModel();
        $this->notificationService = new \App\Services\NotificationService();
    }

    /**
     * Dọn các đơn "pending" (giữ chỗ) hết hạn.
     * Đơn hết hạn → status đổi thành "expired"
     * Tất cả booking_slots của đơn đó → status = "expired"
     */
    public function cleanExpiredBookings(): int
    {
        $now = AppClock::now();
        $nowValue = $now->format('Y-m-d H:i:s');

        $this->db->transBegin();
        try {
            $expiredBookings = $this->db->query(
                "SELECT b.*, COALESCE(p.paid, 0) AS amount_paid
                 FROM bookings b
                 LEFT JOIN (
                    SELECT booking_id,
                        SUM(CASE WHEN payment_type = 'refund' THEN -amount ELSE amount END) AS paid
                    FROM payments
                    WHERE status = 'paid'
                    GROUP BY booking_id
                 ) p ON p.booking_id = b.id
                 WHERE b.status IN ('pending_payment', 'reserved', 'pending', '')
                   AND b.hold_expires_at <= ?
                 FOR UPDATE",
                [$nowValue]
            )->getResultArray();
            $bookingIds = array_map(static fn (array $booking): int => (int) $booking['id'], $expiredBookings);

            if ($bookingIds !== []) {
                $this->db->table('bookings')
                    ->whereIn('id', $bookingIds)
                    ->update(['status' => 'expired', 'expired_at' => $nowValue]);
                $this->db->table('booking_slots')
                    ->whereIn('booking_id', $bookingIds)
                    ->where('status', 'active')
                    ->update(['status' => 'expired']);
            }

            if (! $this->db->transStatus()) {
                throw new \RuntimeException('Không thể dọn đơn hết hạn');
            }
            $this->db->transCommit();

            foreach ($expiredBookings as $booking) {
                $hasTransferReport = ! empty($booking['transfer_reported_at']);
                $businessPhone = (string) site_config('business_phone', '0900 000 000');
                try {
                    $this->notificationService->notifyBookingCustomer(
                        (int) $booking['customer_id'],
                        'booking_expired',
                        'Đơn đã hết hạn giữ chỗ',
                        $hasTransferReport
                            ? 'Đơn đã hết hạn giữ chỗ. Nếu bạn đã chuyển khoản, vui lòng liên hệ ' . $businessPhone . '.'
                            : 'Đơn ' . $booking['code'] . ' đã hết hạn giữ chỗ.',
                        '/booking/detail/' . rawurlencode($booking['code'])
                    );
                } catch (\Throwable $exception) {
                    log_message('error', 'Expired booking notification failed: {message}', [
                        'message' => $exception->getMessage(),
                    ]);
                }
                if ($hasTransferReport) {
                    $body = 'Đơn ' . $booking['code'] . ' đã hết hạn giữ chỗ sau khi khách báo chuyển khoản. Vui lòng liên hệ khách để kiểm tra.';
                    foreach (['staff', 'admin'] as $role) {
                        $this->notificationService->notifyRole(
                            $role,
                            'transfer_report_expired',
                            'Đơn báo chuyển khoản đã hết hạn ' . $booking['code'],
                            $body,
                            '/admin/payments/' . (int) $booking['id']
                        );
                    }
                }
            }

            return count($bookingIds);
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Lấy số đơn đã dọn
     */
    public function getExpiredCount(): int
    {
        $now = AppClock::now()->format('Y-m-d H:i:s');
        return $this->db->table('bookings')
            ->whereIn('status', ['pending_payment', 'pending', ''])
            ->where('hold_expires_at <=', $now)
            ->countAllResults();
    }
}

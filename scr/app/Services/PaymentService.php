<?php

namespace App\Services;

use App\Libraries\AppClock;

/**
 * PaymentService - Xử lý thanh toán, cọc, hoàn tiền
 */
class PaymentService
{
    private const BLOCKED_BANK_ACCOUNTS = [
        '970436:1234567890',
    ];

    protected $db;
    protected $paymentModel;
    protected $bookingModel;
    protected \App\Services\NotificationService $notificationService;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
        $this->paymentModel = new \App\Models\PaymentModel();
        $this->bookingModel = new \App\Models\BookingModel();
        $this->notificationService = new \App\Services\NotificationService();
    }

    /**
     * Tính cọc tối thiểu (theo %)
     */
    public function calculateDepositAmount(float $totalAmount, ?array $booking = null): float
    {
        $configuredPercent = site_config('deposit_percent', '30');
        $depositPercent = min(100, max(0, (int) $configuredPercent));
        return round($totalAmount * $depositPercent / 100, 2);
    }

    public function isBankConfigured(?array $configs = null): bool
    {
        $configs ??= (new \App\Models\SystemConfigModel())->allAsKeyed();
        $bankId = trim((string) ($configs['bank_id'] ?? ''));
        $account = trim((string) ($configs['bank_account_no'] ?? ''));
        $accountName = trim((string) ($configs['bank_account_name'] ?? ''));

        if (preg_match('/^\d{6}$/D', $bankId) !== 1
            || preg_match('/^\d{6,19}$/D', $account) !== 1
            || $accountName === ''
            || $this->isBlockedBankAccount($bankId, $account)) {
            return false;
        }

        return true;
    }

    public function isBlockedBankAccount(string $bankId, string $account): bool
    {
        if (preg_match('/^\d{6,19}$/D', $account) !== 1) {
            return false;
        }

        if (in_array($bankId . ':' . $account, self::BLOCKED_BANK_ACCOUNTS, true)
            || preg_match('/^(\d)\1+$/D', $account) === 1) {
            return true;
        }

        $digits = str_split($account);
        for ($index = 1, $length = count($digits); $index < $length; $index++) {
            if ((int) $digits[$index] !== (((int) $digits[$index - 1] + 1) % 10)) {
                return false;
            }
        }

        return $digits !== [];
    }

    public function getDefaultQrAmount(array $booking): ?int
    {
        if (in_array($booking['status'] ?? '', ['cancelled', 'expired'], true)) {
            return null;
        }

        $summary = $this->getPaymentSummary($booking);
        if ($summary['remaining'] <= 0) {
            return null;
        }

        if ($summary['paid'] <= 0) {
            return (int) round($this->calculateDepositAmount((float) $booking['total_amount'], $booking));
        }

        return (int) round($summary['remaining']);
    }

    /**
     * Ghi nhận thanh toán
     */
    public function recordPayment(int $bookingId, string $method, float $amount, int $confirmedBy, string $referenceCode = '', string $paymentType = 'payment'): int
    {
        if (! in_array($method, ['cash', 'transfer'], true)
            || ! in_array($paymentType, ['deposit', 'payment'], true)
            || $amount <= 0) {
            throw new \DomainException('Thông tin thanh toán không hợp lệ');
        }

        $this->db->transBegin();
        try {
            $booking = $this->db->query(
                'SELECT * FROM bookings WHERE id = ? FOR UPDATE',
                [$bookingId]
            )->getRowArray();
            if (! $booking) {
                throw new \DomainException('Đơn không tồn tại');
            }
            if (in_array($booking['status'], ['cancelled', 'expired'], true)) {
                throw new \DomainException('Không thể thanh toán đơn đã hủy hoặc hết hạn');
            }

            $remaining = max(0, (float) $booking['total_amount'] - $this->getTotalPaid($bookingId));
            if ($amount > $remaining) {
                throw new \DomainException('Số tiền vượt quá phải thu (' . $remaining . ' VND)');
            }

            $paymentId = $this->paymentModel->insert([
                'booking_id'    => $bookingId,
                'method'        => $method,
                'payment_type'  => $paymentType,
                'status'        => 'paid',
                'amount'        => $amount,
                'paid_at'       => AppClock::now()->format('Y-m-d H:i:s'),
                'confirmed_by'  => $confirmedBy,
                'reference_code' => $referenceCode,
            ]);

            if (!$paymentId) {
                throw new \RuntimeException('Không thể ghi nhận thanh toán');
            }

            $totalPaid = $this->getTotalPaid($bookingId);
            $depositRequired = $this->calculateDepositAmount((float) $booking['total_amount'], $booking);

            if ($totalPaid >= $depositRequired && $booking['status'] === 'pending_payment') {
                if (! $this->bookingModel->update($bookingId, ['status' => 'reserved'])) {
                    throw new \RuntimeException('Không thể cập nhật trạng thái giữ chỗ');
                }
            }

            if (! $this->db->transStatus()) {
                throw new \RuntimeException('Giao dịch thanh toán thất bại');
            }
            $this->db->transCommit();
            $this->notifyCustomerSafely(
                (int) $booking['customer_id'],
                'payment_received',
                'Đã ghi nhận thanh toán',
                'Đơn ' . $booking['code'] . ' đã nhận ' . number_format($amount, 0, ',', '.') . ' đ.',
                '/booking/detail/' . rawurlencode($booking['code'])
            );
            return $paymentId;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Tính tổng đã thanh toán (deposit + payment, trừ refund)
     */
    public function getTotalPaid(int $bookingId): float
    {
        $result = $this->db->table('payments')
            ->select("SUM(CASE WHEN payment_type != 'refund' THEN amount ELSE 0 END) AS amount_received", false)
            ->select("SUM(CASE WHEN payment_type = 'refund' THEN amount ELSE 0 END) AS amount_refunded", false)
            ->where('booking_id', $bookingId)
            ->where('status', 'paid')
            ->get()
            ->getRow();

        return max(0, $this->calculateNetCollected(
            (float) ($result->amount_received ?? 0),
            (float) ($result->amount_refunded ?? 0)
        ));
    }

    public function calculateNetCollected(float $collected, float $refunded): float
    {
        return $collected - $refunded;
    }

    /** Xác định trạng thái thanh toán theo thực thu ròng và lịch sử hoàn tiền. */
    public function getPaymentStatus(
        float $totalAmount,
        float $amountReceived,
        float $amountRefunded,
        string $bookingStatus = ''
    ): string
    {
        $amountRefunded = max(0, $amountRefunded);
        $netPaid = $this->calculateNetCollected($amountReceived, $amountRefunded);

        if ($netPaid <= 0) {
            return $amountRefunded > 0 ? 'refunded' : 'unpaid';
        }

        if ($bookingStatus === 'cancelled') {
            return 'cancelled_retained';
        }

        return $netPaid < $totalAmount ? 'deposited' : 'paid';
    }

    /**
     * Tổng hợp số tiền và trạng thái thanh toán cho một đơn.
     */
    public function getPaymentSummary(array $booking): array
    {
        $totals = $this->db->table('payments')
            ->select("SUM(CASE WHEN payment_type != 'refund' THEN amount ELSE 0 END) AS amount_received", false)
            ->select("SUM(CASE WHEN payment_type = 'refund' THEN amount ELSE 0 END) AS amount_refunded", false)
            ->where('booking_id', $booking['id'])
            ->where('status', 'paid')
            ->get()
            ->getRowArray();

        $amountReceived = (float) ($totals['amount_received'] ?? 0);
        $amountRefunded = (float) ($totals['amount_refunded'] ?? 0);
        $paid = max(0, $this->calculateNetCollected($amountReceived, $amountRefunded));
        $remaining = in_array($booking['status'], ['cancelled', 'expired'], true)
            ? 0
            : max(0, (float) $booking['total_amount'] - $paid);

        return [
            'amount_received' => $amountReceived,
            'amount_refunded' => $amountRefunded,
            'paid'            => $paid,
            'remaining'       => $remaining,
            'status'          => $this->getPaymentStatus(
                (float) $booking['total_amount'],
                $amountReceived,
                $amountRefunded,
                (string) $booking['status']
            ),
        ];
    }

    /**
     * Hoàn tiền
     */
    public function processRefund(int $bookingId, float $refundAmount, int $staffId): int
    {
        if ($refundAmount <= 0) {
            throw new \DomainException('Số tiền hoàn phải lớn hơn 0');
        }

        $this->db->transBegin();
        try {
            $booking = $this->db->query(
                'SELECT * FROM bookings WHERE id = ? FOR UPDATE',
                [$bookingId]
            )->getRowArray();
            if (! $booking) {
                throw new \DomainException('Đơn không tồn tại');
            }

            $totalPaid = $this->getTotalPaid($bookingId);
            if ($refundAmount > $totalPaid) {
                throw new \DomainException("Hoàn tiền vượt tổng đã thu ($totalPaid VND)");
            }

            $lastPayment = $this->db->table('payments')
                ->where('booking_id', $bookingId)
                ->where('status', 'paid')
                ->where('payment_type !=', 'refund')
                ->orderBy('id', 'DESC')
                ->limit(1)
                ->get()
                ->getRow();
            if (! $lastPayment) {
                throw new \DomainException('Không tìm thấy thanh toán để hoàn');
            }

            $paymentId = $this->paymentModel->insert([
                'booking_id'           => $bookingId,
                'method'               => $lastPayment->method,
                'payment_type'         => 'refund',
                'status'               => 'paid',
                'amount'               => $refundAmount,
                'paid_at'              => AppClock::now()->format('Y-m-d H:i:s'),
                'confirmed_by'         => $staffId,
                'refund_of_payment_id' => $lastPayment->id,
            ]);

            if (!$paymentId) {
                throw new \RuntimeException('Không thể ghi hoàn tiền');
            }

            if (! $this->db->transStatus()) {
                throw new \RuntimeException('Giao dịch hoàn tiền thất bại');
            }
            $this->db->transCommit();
            $this->notifyCustomerSafely(
                (int) $booking['customer_id'],
                'payment_refunded',
                'Đã hoàn tiền',
                'Đơn ' . $booking['code'] . ' đã hoàn ' . number_format($refundAmount, 0, ',', '.') . ' đ.',
                '/booking/detail/' . rawurlencode($booking['code'])
            );
            return $paymentId;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    private function notifyCustomerSafely(int $userId, string $type, string $title, string $body, string $link): void
    {
        try {
            $this->notificationService->notifyBookingCustomer($userId, $type, $title, $body, $link);
        } catch (\Throwable $exception) {
            log_message('error', 'Payment notification failed: {message}', ['message' => $exception->getMessage()]);
        }
    }
}

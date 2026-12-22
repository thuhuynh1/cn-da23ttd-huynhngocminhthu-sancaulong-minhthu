<?php

namespace App\Services;

use App\Libraries\AppClock;
use App\Libraries\HoldPolicy;

/**
 * BookingService - Logic đặt sân, quản lý trạng thái, thanh toán
 */
class BookingService
{
    protected $db;
    protected $bookingModel;
    protected $paymentModel;
    protected $bookingSlotModel;
    protected $cancellationModel;
    protected $paymentService;
    protected $userModel;
    protected \App\Services\RefundService $refundService;
    protected \App\Services\NotificationService $notificationService;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
        $this->bookingModel = new \App\Models\BookingModel();
        $this->paymentModel = new \App\Models\PaymentModel();
        $this->bookingSlotModel = new \App\Models\BookingSlotModel();
        $this->cancellationModel = new \App\Models\CancellationModel();
        $this->paymentService = new PaymentService();
        $this->userModel = new \App\Models\UserModel();
        $this->refundService = new RefundService();
        $this->notificationService = new \App\Services\NotificationService();
    }

    /**
     * Bảng chuyển trạng thái hợp lệ
     */
    public function getValidTransitions(): array
    {
        return [
            'pending_payment' => ['reserved', 'cancelled'],
            'reserved'        => ['confirmed', 'cancelled'],
            'confirmed'       => ['completed', 'cancelled'],
            'completed'       => [],
            'cancelled'       => [],
            'expired'         => [],
        ];
    }

    /**
     * Kiểm tra chuyển trạng thái hợp lệ
     */
    public function validateStatusTransition(string $from, string $to): void
    {
        $transitions = $this->getValidTransitions();
        if (!isset($transitions[$from]) || !in_array($to, $transitions[$from])) {
            throw new \Exception("Không thể chuyển từ $from sang $to");
        }
    }

    /**
     * Tính tổng đã thu (deposit + payment, trừ refund)
     */
    public function getTotalPaid(int $bookingId): float
    {
        return $this->paymentService->getTotalPaid($bookingId);
    }

    public function getDepositRequired(array $booking): float
    {
        return $this->paymentService->calculateDepositAmount((float) $booking['total_amount'], $booking);
    }

    public function findById(int $bookingId): ?array
    {
        return $this->bookingModel->find($bookingId) ?: null;
    }

    public function searchCustomers(string $query): array
    {
        $query = trim($query);
        if (mb_strlen($query) < 2) {
            return [];
        }

        return $this->db->table('users')
            ->select('id, full_name, phone')
            ->where('role', 'customer')
            ->where('status', 'active')
            ->groupStart()
                ->like('full_name', $query)
                ->orLike('phone', $query)
            ->groupEnd()
            ->orderBy('full_name', 'ASC')
            ->limit(10)
            ->get()
            ->getResultArray();
    }

    /**
     * Tìm kiếm và phân trang đơn đặt cùng tổng thanh toán theo từng đơn.
     */
    public function search(array $filters = []): array
    {
        $page = max(1, (int) ($filters['page'] ?? 1));
        $limit = 20;
        $where = [];
        $params = [];

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $escapedSearch = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
            $where[] = "(b.code LIKE ? ESCAPE '!' OR u.full_name LIKE ? ESCAPE '!' OR u.phone LIKE ? ESCAPE '!')";
            $searchTerm = '%' . $escapedSearch . '%';
            array_push($params, $searchTerm, $searchTerm, $searchTerm);
        }

        $status = (string) ($filters['status'] ?? '');
        if ($status !== '') {
            $where[] = 'b.status = ?';
            $params[] = $status;
        }

        foreach (['date_from' => '>=', 'date_to' => '<='] as $key => $operator) {
            $date = (string) ($filters[$key] ?? '');
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
                $where[] = "DATE(b.created_at) $operator ?";
                $params[] = $date;
            }
        }

        $paymentStatus = (string) ($filters['payment_status'] ?? '');
        $transferReportedOnly = ! empty($filters['transfer_reported']);

        $paymentTotals = "SELECT booking_id,
                SUM(CASE WHEN payment_type != 'refund' AND status = 'paid' THEN amount ELSE 0 END) AS amount_received,
                SUM(CASE WHEN payment_type = 'refund' AND status = 'paid' THEN amount ELSE 0 END) AS amount_refunded
            FROM payments
            GROUP BY booking_id";
        $joins = " FROM bookings b
            LEFT JOIN users u ON u.id = b.customer_id
            LEFT JOIN ($paymentTotals) payment_totals ON payment_totals.booking_id = b.id";
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        if ($transferReportedOnly) {
            $where[] = "b.status = 'pending_payment'";
            $where[] = 'b.transfer_reported_at IS NOT NULL';
            $whereSql = ' WHERE ' . implode(' AND ', $where);
        }

        if (in_array($paymentStatus, ['unpaid', 'deposited', 'paid', 'refunded'], true)) {
            $matchingIds = [];
            $paymentRows = $this->db->query(
                "SELECT b.id, b.status, b.total_amount,
                    COALESCE(payment_totals.amount_received, 0) AS amount_received,
                    COALESCE(payment_totals.amount_refunded, 0) AS amount_refunded
                $joins
                $whereSql",
                $params
            )->getResultArray();

            foreach ($paymentRows as $paymentRow) {
                if ($this->paymentService->getPaymentStatus(
                    (float) $paymentRow['total_amount'],
                    (float) $paymentRow['amount_received'],
                    (float) $paymentRow['amount_refunded'],
                    (string) $paymentRow['status']
                ) === $paymentStatus) {
                    $matchingIds[] = (int) $paymentRow['id'];
                }
            }

            if ($matchingIds === []) {
                return [
                    'bookings'   => [],
                    'total'      => 0,
                    'page'       => $page,
                    'limit'      => $limit,
                    'totalPages' => 1,
                ];
            }

            $where[] = 'b.id IN (' . implode(',', $matchingIds) . ')';
            $whereSql = ' WHERE ' . implode(' AND ', $where);
        }

        $count = $this->db->query(
            'SELECT COUNT(*) AS total' . $joins . $whereSql,
            $params
        )->getRowArray();

        $received = 'COALESCE(payment_totals.amount_received, 0)';
        $refunded = 'COALESCE(payment_totals.amount_refunded, 0)';
        $netPaid = "GREATEST($received - $refunded, 0)";
        $bookings = $this->db->query(
            "SELECT b.*, u.full_name, u.phone, u.email,
                $received AS amount_received,
                $refunded AS amount_refunded,
                $netPaid AS paid,
                CASE WHEN b.status IN ('cancelled', 'expired') THEN 0
                    ELSE GREATEST(b.total_amount - $netPaid, 0) END AS remaining
            $joins
            $whereSql
            ORDER BY " . ($transferReportedOnly ? 'b.hold_expires_at ASC, b.id ASC' : 'b.created_at DESC, b.id DESC') . "
            LIMIT $limit OFFSET " . (($page - 1) * $limit),
            $params
        )->getResultArray();

        foreach ($bookings as &$booking) {
            $booking['payment_status'] = $this->paymentService->getPaymentStatus(
                (float) $booking['total_amount'],
                (float) $booking['amount_received'],
                (float) $booking['amount_refunded'],
                (string) $booking['status']
            );
        }
        unset($booking);

        $total = (int) ($count['total'] ?? 0);

        return [
            'bookings'   => $bookings,
            'total'      => $total,
            'page'       => $page,
            'limit'      => $limit,
            'totalPages' => max(1, (int) ceil($total / $limit)),
        ];
    }

    /**
     * Lấy các dữ liệu liên quan để hiển thị chi tiết đơn.
     */
    public function getBookingDetails(array $booking): array
    {
        $bookingId = (int) $booking['id'];
        $customer = $this->db->table('users')
            ->where('id', $booking['customer_id'])
            ->get()
            ->getRowArray();

        $slots = $this->db->table('booking_slots bs')
            ->join('courts c', 'c.id = bs.court_id')
            ->join('time_slots ts', 'ts.id = bs.time_slot_id')
            ->where('bs.booking_id', $bookingId)
            ->select('bs.*, c.name as court_name, ts.start_time, ts.end_time')
            ->orderBy('bs.booking_date', 'ASC')
            ->orderBy('ts.start_time', 'ASC')
            ->get()
            ->getResultArray();

        $services = $this->db->table('booking_services bsvc')
            ->join('services s', 's.id = bsvc.service_id')
            ->where('bsvc.booking_id', $bookingId)
            ->select('bsvc.*, s.name as service_name')
            ->get()
            ->getResultArray();

        $payments = $this->db->table('payments')
            ->where('booking_id', $bookingId)
            ->orderBy('created_at', 'DESC')
            ->get()
            ->getResultArray();

        $cancellations = $this->db->table('cancellations ca')
            ->join('users u', 'u.id = ca.cancelled_by')
            ->where('ca.booking_id', $bookingId)
            ->select('ca.*, u.full_name as cancelled_by_name')
            ->orderBy('ca.cancelled_at', 'DESC')
            ->get()
            ->getResultArray();

        $actionLogs = $this->db->table('action_logs')
            ->where('entity_type', 'bookings')
            ->where('entity_id', $bookingId)
            ->orderBy('created_at', 'DESC')
            ->get()
            ->getResultArray();

        $availableServices = (new \App\Models\ServiceModel())
            ->where('status', 'active')
            ->orderBy('name', 'ASC')
            ->findAll();

        return [
            'customer'          => $customer,
            'slots'             => $slots,
            'services'          => $services,
            'payments'          => $payments,
            'refunds'            => array_values(array_filter($payments, static fn (array $payment): bool => $payment['payment_type'] === 'refund')),
            'cancellations'     => $cancellations,
            'actionLogs'        => $actionLogs,
            'availableServices' => $availableServices,
        ];
    }

    public function confirmBooking(int $bookingId): void
    {
        $this->db->transBegin();
        try {
            $now = AppClock::now();
            $booking = $this->db->query(
                'SELECT * FROM bookings WHERE id = ? FOR UPDATE',
                [$bookingId]
            )->getRowArray();
            if (! $booking || ! in_array($booking['status'], ['pending_payment', 'reserved'], true)) {
                throw new \DomainException('Đơn không ở trạng thái có thể xác nhận');
            }

            $paid = $this->paymentService->getTotalPaid($bookingId);
            $requiredDeposit = $this->paymentService->calculateDepositAmount((float) $booking['total_amount'], $booking);
            if ($paid < $requiredDeposit) {
                throw new \DomainException('Chưa nhận đủ tiền cọc tối thiểu để xác nhận đơn');
            }

            if (! $this->bookingModel->update($bookingId, ['status' => 'confirmed'])) {
                throw new \RuntimeException('Không thể xác nhận đơn');
            }
            $this->commitTransaction();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        $this->notifyCustomerSafely(
            (int) $booking['customer_id'],
            'booking_confirmed',
            'Đơn đã được xác nhận',
            'Đơn ' . $booking['code'] . ' đã được xác nhận.',
            '/booking/detail/' . rawurlencode($booking['code'])
        );
    }

    public function checkIn(int $bookingId): void
    {
        $booking = $this->bookingModel->find($bookingId);
        if (! $booking || $booking['status'] !== 'confirmed') {
            throw new \DomainException('Chỉ nhận sân cho đơn đã xác nhận');
        }

        $hasSlotToday = $this->bookingSlotModel
            ->where('booking_id', $bookingId)
            ->where('booking_date', AppClock::now()->format('Y-m-d'))
            ->where('status', 'active')
            ->first();

        if (! $hasSlotToday) {
            throw new \DomainException('Chỉ nhận sân đúng ngày chơi');
        }

        if (! empty($booking['checked_in_at'])) {
            throw new \DomainException('Đơn đã nhận sân');
        }

        $this->db->table('bookings')
            ->where('id', $bookingId)
            ->where('status', 'confirmed')
            ->where('checked_in_at', null)
            ->update(['checked_in_at' => AppClock::now()->format('Y-m-d H:i:s')]);
        if ($this->db->affectedRows() !== 1) {
            throw new \DomainException('Đơn đã nhận sân hoặc không còn hợp lệ');
        }
    }

    public function completeBooking(int $bookingId): void
    {
        $booking = $this->bookingModel->find($bookingId);
        if (! $booking || $booking['status'] !== 'confirmed' || empty($booking['checked_in_at'])) {
            throw new \DomainException('Cần nhận sân trước khi kết thúc đơn');
        }

        $this->db->table('bookings')
            ->where('id', $bookingId)
            ->where('status', 'confirmed')
            ->where('checked_in_at !=', null)
            ->update([
                'status'       => 'completed',
                'completed_at' => AppClock::now()->format('Y-m-d H:i:s'),
            ]);
        if ($this->db->affectedRows() !== 1) {
            throw new \DomainException('Đơn không còn hợp lệ để kết thúc');
        }
    }

    public function addService(int $bookingId, int $serviceId, int $quantity): int
    {
        if ($quantity <= 0) {
            throw new \DomainException('Số lượng phải lớn hơn 0');
        }

        $this->db->transBegin();
        try {
            $this->requireEditableBooking($bookingId);
            $service = (new \App\Models\ServiceModel())->find($serviceId);
            if (! $service || $service['status'] !== 'active') {
                throw new \DomainException('Dịch vụ không tồn tại hoặc đã ngừng bán');
            }

            if ($service['is_inventory']) {
                $this->decrementInventory($serviceId, $quantity);
            }

            $model = new \App\Models\BookingServiceModel();
            $existing = $model->where('booking_id', $bookingId)
                ->where('service_id', $serviceId)
                ->first();

            if ($existing) {
                if (! $model->update($existing['id'], ['quantity' => (int) $existing['quantity'] + $quantity])) {
                    throw new \RuntimeException('Không thể cập nhật số lượng dịch vụ');
                }
                $bookingServiceId = (int) $existing['id'];
            } else {
                $bookingServiceId = (int) $model->insert([
                    'booking_id'     => $bookingId,
                    'service_id'     => $serviceId,
                    'quantity'       => $quantity,
                    'price_snapshot' => $service['unit_price'],
                ]);
                if ($bookingServiceId <= 0) {
                    throw new \RuntimeException('Không thể thêm dịch vụ vào đơn');
                }
            }

            $this->recalculateBookingTotal($bookingId);
            $this->commitTransaction();
            return $bookingServiceId;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function updateServiceQuantity(int $bookingServiceId, int $quantity): int
    {
        if ($quantity <= 0) {
            throw new \DomainException('Số lượng phải lớn hơn 0');
        }

        $model = new \App\Models\BookingServiceModel();
        $bookingService = $model->find($bookingServiceId);
        if (! $bookingService) {
            throw new \DomainException('Dịch vụ trong đơn không tồn tại');
        }

        $bookingId = (int) $bookingService['booking_id'];
        $this->db->transBegin();
        try {
            $this->requireEditableBooking($bookingId);
            $bookingService = $model->find($bookingServiceId);
            if (! $bookingService || (int) $bookingService['booking_id'] !== $bookingId) {
                throw new \DomainException('Dịch vụ trong đơn không tồn tại');
            }
            $service = (new \App\Models\ServiceModel())->find($bookingService['service_id']);
            if (! $service) {
                throw new \DomainException('Dịch vụ không tồn tại');
            }
            $delta = $quantity - (int) $bookingService['quantity'];

            if ($service['is_inventory'] && $delta > 0) {
                $this->decrementInventory((int) $service['id'], $delta);
            } elseif ($service['is_inventory'] && $delta < 0) {
                $this->incrementInventory((int) $service['id'], -$delta);
            }

            if (! $model->update($bookingServiceId, ['quantity' => $quantity])) {
                throw new \RuntimeException('Không thể cập nhật số lượng dịch vụ');
            }
            $this->recalculateBookingTotal($bookingId);
            $this->commitTransaction();
            return $bookingId;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function removeService(int $bookingServiceId): int
    {
        $model = new \App\Models\BookingServiceModel();
        $bookingService = $model->find($bookingServiceId);
        if (! $bookingService) {
            throw new \DomainException('Dịch vụ trong đơn không tồn tại');
        }

        $bookingId = (int) $bookingService['booking_id'];
        $this->db->transBegin();
        try {
            $this->requireEditableBooking($bookingId);
            $bookingService = $model->find($bookingServiceId);
            if (! $bookingService || (int) $bookingService['booking_id'] !== $bookingId) {
                throw new \DomainException('Dịch vụ trong đơn không tồn tại');
            }
            $service = (new \App\Models\ServiceModel())->find($bookingService['service_id']);
            if (! $service) {
                throw new \DomainException('Dịch vụ không tồn tại');
            }

            if ($service['is_inventory']) {
                $this->incrementInventory((int) $service['id'], (int) $bookingService['quantity']);
            }

            if (! $model->delete($bookingServiceId)) {
                throw new \RuntimeException('Không thể xóa dịch vụ khỏi đơn');
            }
            $this->recalculateBookingTotal($bookingId);
            $this->commitTransaction();
            return $bookingId;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    private function requireEditableBooking(int $bookingId): array
    {
        $booking = $this->db->query(
            'SELECT * FROM bookings WHERE id = ? FOR UPDATE',
            [$bookingId]
        )->getRowArray();
        if (! $booking) {
            throw new \DomainException('Đơn không tồn tại');
        }

        if ($booking['status'] !== 'confirmed'
            || in_array($booking['status'], ['completed', 'cancelled', 'expired'], true)) {
            throw new \DomainException('Chỉ sửa dịch vụ khi đơn đã xác nhận hoặc đã nhận sân');
        }

        return $booking;
    }

    private function decrementInventory(int $serviceId, int $quantity): void
    {
        $this->db->table('services')
            ->set('stock_quantity', "stock_quantity - $quantity", false)
            ->where('id', $serviceId)
            ->where('stock_quantity >=', $quantity)
            ->update();

        if ($this->db->affectedRows() !== 1) {
            $service = (new \App\Models\ServiceModel())->find($serviceId);
            $available = (int) ($service['stock_quantity'] ?? 0);
            throw new \DomainException("Không đủ tồn kho ($available còn lại)");
        }
    }

    private function incrementInventory(int $serviceId, int $quantity): void
    {
        $this->db->table('services')
            ->set('stock_quantity', "stock_quantity + $quantity", false)
            ->where('id', $serviceId)
            ->update();

        if ($this->db->affectedRows() !== 1) {
            throw new \RuntimeException('Không thể hoàn tồn kho');
        }
    }

    private function recalculateBookingTotal(int $bookingId): void
    {
        $slotTotal = $this->db->table('booking_slots')
            ->selectSum('price_snapshot')
            ->where('booking_id', $bookingId)
            ->where('status', 'active')
            ->get()
            ->getRowArray();
        $serviceTotal = $this->db->query(
            'SELECT COALESCE(SUM(price_snapshot * quantity), 0) AS total FROM booking_services WHERE booking_id = ?',
            [$bookingId]
        )->getRowArray();
        $retainedTotal = $this->db->table('booking_slots')
            ->selectSum('retained_amount')
            ->where('booking_id', $bookingId)
            ->where('status', 'released')
            ->get()
            ->getRowArray();

        $total = (float) ($slotTotal['price_snapshot'] ?? 0)
            + (float) ($retainedTotal['retained_amount'] ?? 0)
            + (float) ($serviceTotal['total'] ?? 0);
        if (! $this->bookingModel->update($bookingId, ['total_amount' => $total])) {
            throw new \RuntimeException('Không thể cập nhật tổng tiền đơn');
        }
    }

    private function commitTransaction(): void
    {
        if (! $this->db->transStatus()) {
            throw new \RuntimeException('Không thể lưu thay đổi');
        }

        $this->db->transCommit();
    }

    /**
     * Tính phải hoàn tiền theo chính sách
     */
    public function calculateRefundAmount(int $bookingId, ?\DateTimeImmutable $now = null): float
    {
        return (float) $this->refundService->previewCancellation($bookingId, $now)['refund_total'];
    }

    /**
     * Tạo đơn đặt sân (dùng chung cho khách online, counter, phone)
     */
    public function createBooking(int $customerId, array $slots, array $options = []): int
    {
        $source = $options['source'] ?? 'online';
        $staffId = $options['staff_id'] ?? null;
        $note = trim((string) ($options['note'] ?? ''));
        if (! in_array($source, ['online', 'counter', 'phone'], true)) {
            throw new \DomainException('Nguồn đặt sân không hợp lệ');
        }
        if ($slots === []) {
            throw new \DomainException('Vui lòng chọn ít nhất một khung giờ');
        }
        $customer = $this->userModel->find($customerId);
        if (! $customer || $customer['role'] !== 'customer' || $customer['status'] !== 'active') {
            throw new \DomainException('Khách hàng không tồn tại hoặc không hoạt động');
        }

        $courtModel = new \App\Models\CourtModel();
        $timeSlotModel = new \App\Models\TimeSlotModel();
        $priceModel = new \App\Models\PriceRuleModel();
        $closureModel = new \App\Models\CourtClosureModel();

        $this->db->transBegin();

        try {
            $totalAmount = 0;
            $validSlots = [];
            $firstSlotStart = null;
            $firstSlotEnd = null;
            $now = AppClock::now();
            $timezone = $now->getTimezone();
            $suspiciousAlert = null;

            foreach ($slots as $slot) {
                $courtId = (int) ($slot['court_id'] ?? 0);
                $slotId = (int) ($slot['slot_id'] ?? 0);
                $date = (string) ($slot['date'] ?? '');
                $parsedDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $date, $timezone);

                if ($courtId <= 0 || $slotId <= 0 || ! $parsedDate || $parsedDate->format('Y-m-d') !== $date) {
                    throw new \Exception('Dữ liệu khung giờ không hợp lệ');
                }
                $court = $courtModel->find($courtId);
                if (! $court || $court['status'] !== 'active') {
                    throw new \DomainException('Sân đóng cửa hoặc đang bảo trì, không thể đặt');
                }

                $timeSlot = $timeSlotModel->find($slotId);
                if (! $timeSlot || ! $timeSlot['is_active']) {
                    throw new \Exception("Khung giờ #{$slotId} không tồn tại");
                }
                if (is_slot_past($date, (string) $timeSlot['end_time'], $now)) {
                    throw new \DomainException('Khung giờ này đã kết thúc');
                }
                $slotStart = new \DateTimeImmutable($date . ' ' . $timeSlot['start_time'], $timezone);
                $slotEnd = new \DateTimeImmutable($date . ' ' . $timeSlot['end_time'], $timezone);
                if ($firstSlotStart === null || $slotStart < $firstSlotStart) {
                    $firstSlotStart = $slotStart;
                    $firstSlotEnd = $slotEnd;
                }
                if ($closureModel->isClosedOnDate($courtId, $date)) {
                    throw new \DomainException('Sân đóng cửa ngày này');
                }

                $dayOfWeek = $parsedDate->format('l');
                $dayType = in_array($dayOfWeek, ['Saturday', 'Sunday']) ? 'weekend' : 'weekday';
                $price = $priceModel->getPrice($courtId, $timeSlot['category'], $dayType);

                if ($price === null) {
                    throw new \Exception("Chưa cấu hình giá cho sân #{$courtId}");
                }
                $totalAmount += (float) $price;
                $validSlots[] = [
                    'court_id'       => $courtId,
                    'slot_id'        => $slotId,
                    'date'           => $date,
                    'price'          => (float) $price,
                    'start_at'       => $slotStart,
                    'end_at'         => $slotEnd,
                ];
            }

            $usesCustomerHoldPolicy = $source === 'online' && $staffId === null;
            if ($usesCustomerHoldPolicy) {
                $customer = $this->validateOnlineBookingLimits($customerId, $validSlots, $now);
                $holdExpiresAt = HoldPolicy::holdUntil($customer, $validSlots, $now);
            } else {
                $holdMinutes = max(1, (int) site_config('hold_minutes', '15'));
                $holdExpiresAt = $now->modify('+' . $holdMinutes . ' minutes');
                $holdDeadline = $firstSlotStart;
                if ($firstSlotStart !== null && $firstSlotEnd !== null && $now >= $firstSlotStart) {
                    $holdDeadline = $firstSlotEnd;
                }
                if ($holdDeadline !== null && $holdExpiresAt > $holdDeadline) {
                    $holdExpiresAt = $holdDeadline;
                }
            }
            $bookingCode = $this->generateBookingCode();
            $bookingId = $this->bookingModel->insert([
                'code'           => $bookingCode,
                'customer_id'    => $customerId,
                'staff_id'       => $staffId,
                'source'         => $source,
                'status'         => 'pending_payment',
                'total_amount'   => $totalAmount,
                'note'           => $note,
                'hold_expires_at' => $holdExpiresAt->format('Y-m-d H:i:s'),
                'created_at' => $now->format('Y-m-d H:i:s'),
            ]);

            if (! $bookingId) {
                throw new \Exception('Không thể tạo đơn');
            }

            foreach ($validSlots as $slot) {
                $slotId = $this->bookingSlotModel->insert([
                    'booking_id'     => $bookingId,
                    'court_id'       => $slot['court_id'],
                    'booking_date'   => $slot['date'],
                    'time_slot_id'   => $slot['slot_id'],
                    'price_snapshot' => $slot['price'],
                    'status'         => 'active',
                ]);
                if (! $slotId) {
                    $databaseError = $this->db->error();
                    if ((int) ($databaseError['code'] ?? 0) === 1062) {
                        throw new \App\Exceptions\BookingConflictException(
                            'Khung giờ vừa có người đặt, vui lòng chọn lại'
                        );
                    }
                    throw new \RuntimeException('Không thể lưu khung giờ');
                }
            }

            if ($usesCustomerHoldPolicy) {
                $suspiciousAlert = $this->reserveSuspiciousBookingAlert($customerId, $now);
            }

            $this->commitTransaction();
            if ($source === 'online') {
                $message = 'Khách vừa tạo đơn ' . $bookingCode . '.';
                $link = '/admin/bookings/' . $bookingId;
                $this->notifyOperationsSafely('new_booking', 'Đơn mới ' . $bookingCode, $message, $link);
            }
            if ($suspiciousAlert !== null) {
                $body = 'Khách ' . $suspiciousAlert['name'] . ' vừa đặt '
                    . $suspiciousAlert['slots'] . ' ô tại ' . $suspiciousAlert['courts']
                    . ' sân trong 10 phút.';
                $this->notifyOperationsSafely(
                    'suspicious_booking',
                    'Phát hiện lượt đặt sân bất thường',
                    $body,
                    '/admin/users/' . $customerId
                );
            }
            return $bookingId;
        } catch (\CodeIgniter\Database\Exceptions\DatabaseException $e) {
            $this->db->transRollback();
            if (str_contains($e->getMessage(), 'uk_bs_court_date_slot_guard')
                || str_contains($e->getMessage(), 'Duplicate entry')) {
                throw new \App\Exceptions\BookingConflictException(
                    'Khung giờ vừa có người đặt, vui lòng chọn lại',
                    0,
                    $e
                );
            }
            throw $e;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    private function validateOnlineBookingLimits(int $customerId, array $slots, \DateTimeImmutable $now): array
            {
                $customer = $this->db->query(
                    'SELECT * FROM users WHERE id = ? FOR UPDATE',
                    [$customerId]
                )->getRowArray();
                if (! $customer) {
                    throw new \DomainException('Tài khoản khách hàng không tồn tại.');
                }

                $blockedUntil = trim((string) ($customer['booking_blocked_until'] ?? ''));
                if ($blockedUntil !== '') {
                    $blockedDate = new \DateTimeImmutable($blockedUntil, $now->getTimezone());
                    if ($blockedDate > $now) {
                        $reason = trim((string) ($customer['booking_block_reason'] ?? ''));
                        throw new \DomainException(
                            'Tài khoản tạm thời bị khóa đặt sân đến ' . $blockedDate->format('H:i d/m/Y')
                            . '. Lý do: ' . ($reason !== '' ? $reason : 'Tài khoản đang bị khóa')
                            . '. Liên hệ ' . site_config('business_phone', '0900 000 000')
                        );
                    }
                }

                $futureCount = (int) ($this->db->query(
                    "SELECT COUNT(*) AS total
                     FROM booking_slots bs
                     JOIN bookings b ON b.id = bs.booking_id
                     JOIN time_slots ts ON ts.id = bs.time_slot_id
                     WHERE b.customer_id = ?
                       AND bs.status = 'active'
                       AND CONCAT(bs.booking_date, ' ', ts.start_time) > ?
                       AND (
                            (b.status IN ('pending_payment', 'reserved') AND b.hold_expires_at > ?)
                            OR b.status = 'confirmed'
                       )",
                    [
                        $customerId,
                        $now->format('Y-m-d H:i:s'),
                        $now->format('Y-m-d H:i:s'),
                    ]
                )->getRowArray()['total'] ?? 0);
                $maxFuture = max(1, (int) site_config('max_future_slots_per_customer', '8'));
                if ($futureCount + count(array_filter(
                    $slots,
                    static fn (array $slot): bool => ($slot['start_at'] ?? $now) > $now
                )) > $maxFuture) {
                    throw new \DomainException('Bạn chỉ được giữ hoặc xác nhận tối đa ' . $maxFuture . ' khung giờ tương lai.');
                }

                return $customer;
            }

            private function reserveSuspiciousBookingAlert(int $customerId, \DateTimeImmutable $now): ?array
            {
                $windowStart = $now->modify('-10 minutes')->format('Y-m-d H:i:s');
                $counts = $this->db->table('bookings b')
                    ->select('COUNT(bs.id) AS slot_count, COUNT(DISTINCT bs.court_id) AS court_count')
                    ->join('booking_slots bs', 'bs.booking_id = b.id')
                    ->where('b.customer_id', $customerId)
                    ->where('b.source', 'online')
                    ->where('b.staff_id', null)
                    ->where('b.created_at >=', $windowStart)
                    ->get()
                    ->getRowArray();
                $slotCount = (int) ($counts['slot_count'] ?? 0);
                $courtCount = (int) ($counts['court_count'] ?? 0);
                $threshold = max(1, (int) site_config('burst_slots_threshold', '5'));
                if ($slotCount < $threshold && $courtCount < 3) {
                    return null;
                }

                $lastAlert = $this->db->table('booking_abuse_alerts')
                    ->where('customer_id', $customerId)
                    ->get()
                    ->getRowArray();
                $throttleStart = $now->modify('-30 minutes')->format('Y-m-d H:i:s');
                if ($lastAlert !== null && $lastAlert['last_notified_at'] > $throttleStart) {
                    return null;
                }

                if ($lastAlert === null) {
                    $this->db->table('booking_abuse_alerts')->insert([
                        'customer_id' => $customerId,
                        'last_notified_at' => $now->format('Y-m-d H:i:s'),
                    ]);
                } else {
                    $this->db->table('booking_abuse_alerts')
                        ->where('customer_id', $customerId)
                        ->update(['last_notified_at' => $now->format('Y-m-d H:i:s')]);
                }

                $customer = $this->db->table('users')
                    ->select('full_name')
                    ->where('id', $customerId)
                    ->get()
                    ->getRowArray();

                return [
                    'name' => (string) ($customer['full_name'] ?? 'Khách hàng'),
                    'slots' => $slotCount,
                    'courts' => $courtCount,
                ];
    }

    public function createGuestBooking(string $fullName, string $phone, array $slots, array $options = []): int
    {
        $fullName = trim($fullName);
        $phone = trim($phone);
        if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 150
            || ! preg_match('/^0\d{9}$/', $phone)) {
            throw new \DomainException('Vui lòng nhập họ tên và số điện thoại hợp lệ');
        }

        $this->db->transBegin();
        try {
            $customer = $this->userModel->where('phone', $phone)->first();
            if ($customer && $customer['role'] !== 'customer') {
                throw new \DomainException('Số điện thoại đã được tài khoản nhân viên sử dụng');
            }

            if (! $customer) {
                $email = 'guest-' . $phone . '-' . bin2hex(random_bytes(4)) . '@guest.local';
                $customerId = $this->userModel->insert([
                    'full_name'     => $fullName,
                    'email'         => $email,
                    'phone'         => $phone,
                    'password_hash' => password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT),
                    'role'          => 'customer',
                    'status'        => 'active',
                    'is_guest'      => 1,
                ]);
                if (! $customerId) {
                    throw new \RuntimeException('Không thể tạo hồ sơ khách');
                }
            } else {
                $customerId = (int) $customer['id'];
            }

            $options['source'] = $options['source'] ?? 'counter';
            $bookingId = $this->createBooking((int) $customerId, $slots, $options);
            $this->commitTransaction();
            return $bookingId;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function reportTransfer(int $bookingId, int $customerId, string $reference): array
    {
        $reference = trim($reference);
        $now = AppClock::now();
        if (mb_strlen($reference) > 40 || preg_match('/^[A-Za-z0-9 ]*$/D', $reference) !== 1) {
            throw new \DomainException('Mã giao dịch chỉ được gồm tối đa 40 chữ cái, chữ số hoặc khoảng trắng.');
        }

        $this->db->transBegin();
        try {
            $booking = $this->db->query(
                'SELECT * FROM bookings WHERE id = ? FOR UPDATE',
                [$bookingId]
            )->getRowArray();
            if (! $booking || (int) $booking['customer_id'] !== $customerId) {
                throw new \DomainException('Đơn không tồn tại.');
            }
            if (! empty($booking['transfer_reported_at'])) {
                throw new \DomainException('Bạn đã báo chuyển khoản rồi.');
            }
            if ($booking['status'] !== 'pending_payment'
                || empty($booking['hold_expires_at'])
                || $booking['hold_expires_at'] <= $now->format('Y-m-d H:i:s')) {
                throw new \DomainException('Đơn không còn trong thời hạn chờ thanh toán.');
            }

            $timezone = $now->getTimezone();
            $currentExpiry = new \DateTimeImmutable($booking['hold_expires_at'], $timezone);
            $extendMinutes = max(1, (int) site_config('transfer_report_extend_minutes', '60'));
            $extendedExpiry = $now->modify('+' . $extendMinutes . ' minutes');
            $newExpiry = $currentExpiry > $extendedExpiry ? $currentExpiry : $extendedExpiry;
            $firstSlot = $this->db->table('booking_slots bs')
                ->join('time_slots ts', 'ts.id = bs.time_slot_id')
                ->where('bs.booking_id', $bookingId)
                ->select('bs.booking_date, ts.start_time, ts.end_time')
                ->orderBy('bs.booking_date', 'ASC')
                ->orderBy('ts.start_time', 'ASC')
                ->get()
                ->getRowArray();
            if ($firstSlot !== null) {
                $slotStart = new \DateTimeImmutable(
                    $firstSlot['booking_date'] . ' ' . $firstSlot['start_time'],
                    $timezone
                );
                $slotEnd = new \DateTimeImmutable(
                    $firstSlot['booking_date'] . ' ' . $firstSlot['end_time'],
                    $timezone
                );
                $boundary = $slotStart > $now ? $slotStart : $slotEnd;
                if ($boundary->getTimestamp() - $now->getTimestamp() <= 300) {
                    throw new \DomainException(
                        'Khung giờ sắp kết thúc, vui lòng đặt tại quầy hoặc liên hệ '
                        . site_config('business_phone', '0900 000 000')
                    );
                }
                if ($newExpiry > $boundary) {
                    $newExpiry = $boundary;
                }
            }
            if ($newExpiry <= $now) {
                throw new \DomainException(
                    'Khung giờ sắp kết thúc, vui lòng đặt tại quầy hoặc liên hệ '
                    . site_config('business_phone', '0900 000 000')
                );
            }

            $reportedAt = $now->format('Y-m-d H:i:s');
            $expiryValue = $newExpiry->format('Y-m-d H:i:s');
            $this->db->table('bookings')
                ->where('id', $bookingId)
                ->update([
                    'transfer_reported_at' => $reportedAt,
                    'transfer_ref' => $reference === '' ? null : $reference,
                    'hold_expires_at' => $expiryValue,
                ]);
            if (! $this->db->transStatus()) {
                throw new \RuntimeException('Không thể lưu thông tin báo chuyển khoản.');
            }
            $this->db->transCommit();

            $deposit = $this->paymentService->calculateDepositAmount((float) $booking['total_amount'], $booking);
            $body = 'Đơn ' . $booking['code'] . ' đã báo chuyển khoản. Tiền cọc gợi ý: '
                . number_format($deposit, 0, ',', '.') . ' đ. Mã giao dịch: '
                . ($reference === '' ? 'Không cung cấp' : $reference) . '.';
            $link = '/admin/payments/' . $bookingId;
            $this->notifyOperationsSafely(
                'transfer_reported',
                'Khách báo đã chuyển khoản ' . $booking['code'],
                $body,
                $link
            );

            return [
                'reported_at' => $reportedAt,
                'hold_expires_at' => $expiryValue,
                'code' => $booking['code'],
            ];
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    /**
     * Sinh mã đơn unique
     */
    private function generateBookingCode(): string
    {
        while (true) {
            $code = 'BK' . AppClock::now()->format('ymd') . strtoupper(substr(uniqid(), -6));
            $exist = $this->bookingModel->where('code', $code)->first();
            if (!$exist) {
                return $code;
            }
        }
    }

    public function restoreExpiredBooking(int $bookingId): array
    {
        $now = AppClock::now();
        $this->db->transBegin();
        try {
            $booking = $this->db->query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$bookingId])->getRowArray();
            if ($booking === null || $booking['status'] !== 'expired') {
                throw new \DomainException('Chỉ có thể khôi phục đơn đã hết hạn.');
            }
            $slots = $this->db->query(
                'SELECT bs.id, bs.court_id, bs.booking_date, bs.time_slot_id, bs.status, ts.start_time
                 FROM booking_slots bs JOIN time_slots ts ON ts.id = bs.time_slot_id
                 WHERE bs.booking_id = ? ORDER BY bs.booking_date, ts.start_time FOR UPDATE',
                [$bookingId]
            )->getResultArray();
            if ($slots === []) {
                throw new \DomainException('Đơn không có khung giờ để khôi phục.');
            }

            $firstStart = null;
            foreach ($slots as $slot) {
                $slotStart = new \DateTimeImmutable($slot['booking_date'] . ' ' . $slot['start_time'], $now->getTimezone());
                if ($slotStart <= $now) {
                    throw new \DomainException('Không thể khôi phục vì một hoặc nhiều khung giờ đã bắt đầu.');
                }
                $firstStart = $firstStart === null || $slotStart < $firstStart ? $slotStart : $firstStart;
                if ($slot['status'] !== 'expired') {
                    throw new \DomainException('Không thể khôi phục vì trạng thái khung giờ đã thay đổi.');
                }
                $conflict = $this->db->table('booking_slots')
                    ->where('court_id', $slot['court_id'])
                    ->where('booking_date', $slot['booking_date'])
                    ->where('time_slot_id', $slot['time_slot_id'])
                    ->where('status', 'active')
                    ->where('booking_id !=', $bookingId)
                    ->countAllResults();
                if ($conflict > 0) {
                    throw new \DomainException('Ô giờ đã có người đặt.');
                }
            }

            $holdUntil = $now->modify('+30 minutes');
            if ($firstStart < $holdUntil) {
                $holdUntil = $firstStart;
            }
            $this->db->table('booking_slots')
                ->where('booking_id', $bookingId)->where('status', 'expired')
                ->update(['status' => 'active']);
            if ($this->db->affectedRows() !== count($slots)) {
                throw new \DomainException('Không thể khôi phục tất cả khung giờ của đơn.');
            }
            $this->db->table('bookings')->where('id', $bookingId)->where('status', 'expired')->update([
                'status' => 'pending_payment',
                'hold_expires_at' => $holdUntil->format('Y-m-d H:i:s'),
            ]);
            if (! $this->db->transStatus()) {
                throw new \RuntimeException('Không thể lưu trạng thái khôi phục đơn.');
            }
            $this->db->transCommit();
            return [
                'customer_id' => (int) $booking['customer_id'],
                'code' => (string) $booking['code'],
                'hold_expires_at' => $holdUntil->format('Y-m-d H:i:s'),
            ];
        } catch (\CodeIgniter\Database\Exceptions\DatabaseException $exception) {
            $this->db->transRollback();
            if (str_contains($exception->getMessage(), 'uk_bs_court_date_slot_guard')
                || str_contains($exception->getMessage(), 'Duplicate entry')) {
                throw new \DomainException('Ô giờ đã có người đặt.', 0, $exception);
            }
            throw $exception;
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function cancelBooking(
        int $bookingId,
        string $reason,
        int $cancelledBy,
        string $cancelledByRole = 'staff',
        array $options = []
    ): float
    {
        return $this->refundService->cancelBooking(
            $bookingId,
            $reason,
            $cancelledBy,
            $cancelledByRole,
            $options
        );
    }

    public function getPaymentSummary(array $booking): array
    {
        return $this->paymentService->getPaymentSummary($booking);
    }

    private function notifyOperationsSafely(string $type, string $title, string $body, string $link): void
    {
        foreach (['staff', 'admin'] as $role) {
            try {
                $this->notificationService->notifyRole($role, $type, $title, $body, $link);
            } catch (\Throwable $exception) {
                log_message('error', 'Booking notification failed: {message}', ['message' => $exception->getMessage()]);
            }
        }
    }

    private function notifyCustomerSafely(int $userId, string $type, string $title, string $body, string $link): void
    {
        try {
            $this->notificationService->notifyBookingCustomer($userId, $type, $title, $body, $link);
        } catch (\Throwable $exception) {
            log_message('error', 'Booking notification failed: {message}', ['message' => $exception->getMessage()]);
        }
    }
}

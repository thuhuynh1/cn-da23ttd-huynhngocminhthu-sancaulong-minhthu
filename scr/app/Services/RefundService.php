<?php

namespace App\Services;

use App\Libraries\AppClock;

class RefundService
{
    private $db;
    private NotificationService $notificationService;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
        $this->notificationService = new NotificationService();
    }

    public function effectivePercent(
        array $slot,
        array $customer,
        ?\DateTimeImmutable $now = null,
        bool $venueFault = false
    ): int {
        if ($venueFault) {
            return 100;
        }

        $timezone = new \DateTimeZone((string) site_config('timezone', 'Asia/Ho_Chi_Minh'));
        $now ??= AppClock::now();
        $date = (string) ($slot['booking_date'] ?? $slot['date'] ?? '');
        $startTime = (string) ($slot['start_time'] ?? '');
        $start = new \DateTimeImmutable($date . ' ' . $startTime, $timezone);
        $secondsRemaining = $start->getTimestamp() - $now->getTimestamp();
        $minimumHours = max(0, (int) site_config('min_cancel_hours', '2'));
        $fullHours = max(0, (int) site_config('cancel_refund_full_hours', '24'));
        $partialPercent = min(100, max(0, (int) site_config('cancel_refund_partial_percent', '50')));

        if ($secondsRemaining <= 0) {
            $base = 0;
        } elseif ($secondsRemaining >= $fullHours * 3600) {
            $base = 100;
        } elseif ($secondsRemaining >= $minimumHours * 3600) {
            $base = $partialPercent;
        } else {
            $base = 0;
        }

        if ($base === 0) {
            return 0;
        }

        $percent = $base;
        $freeQuota = max(0, (int) site_config('free_cancel_quota', '3'));
        if ($freeQuota > 0 && $this->countRecentEvents((int) ($customer['id'] ?? 0), $now, true) >= $freeQuota) {
            $percent = min($percent, 50);
        }

        return $percent;
    }

    public function previewCancellation(
        int $bookingId,
        ?\DateTimeImmutable $now = null,
        array $overrides = [],
        bool $venueFault = false
    ): array {
        $now ??= AppClock::now();
        $context = $this->bookingContext($bookingId);
        return $this->buildPreview($context, $now, $overrides, $venueFault);
    }

    public function previewRelease(
        int $bookingId,
        int $slotId,
        ?\DateTimeImmutable $now = null,
        array $overrides = [],
        bool $venueFault = false,
        bool $defaultZero = false
    ): array {
        return $this->previewReleaseSlots(
            $bookingId,
            [$slotId],
            $now,
            $overrides,
            $venueFault,
            $defaultZero
        );
    }

    public function previewReleaseSlots(
        int $bookingId,
        array $slotIds,
        ?\DateTimeImmutable $now = null,
        array $overrides = [],
        bool $venueFault = false,
        bool $defaultZero = false
    ): array {
        $now ??= AppClock::now();
        $context = $this->bookingContext($bookingId);
        $selected = $this->validateReleaseSelection($context, $slotIds, $now, $defaultZero);
        $basePreview = $this->buildPreview($context, $now, $overrides, $venueFault, $defaultZero);
        $linesById = [];
        foreach ($basePreview['slot_lines'] as $line) {
            $linesById[(int) $line['id']] = $line;
        }
        $releasedPrice = 0.0;
        $retainedPenalty = 0.0;
        $selectedLines = [];
        foreach ($selected as $slot) {
            $line = $linesById[(int) $slot['id']];
            $releasedPrice += (float) $slot['price_snapshot'];
            $retainedPenalty += (float) $line['penalty'];
            $selectedLines[] = $line;
        }

        $newTotal = max(0, $basePreview['current_total'] - $releasedPrice + $retainedPenalty);
        $cashRefund = max(0, $basePreview['paid_net'] - $newTotal);
        $remaining = max(0, $newTotal - ($basePreview['paid_net'] - $cashRefund));

        return [
            'booking_id' => $bookingId,
            'slot_lines' => $selectedLines,
            'refund_total' => array_sum(array_column($selectedLines, 'refund')),
            'new_total' => $newTotal,
            'paid_net' => $basePreview['paid_net'],
            'cash_refund' => $cashRefund,
            'remaining' => $remaining,
            'retained_penalty' => $retainedPenalty,
            'current_total' => $basePreview['current_total'],
            'venue_fault' => $venueFault,
        ];
    }

    public function cancelBooking(
        int $bookingId,
        string $reason,
        int $cancelledBy,
        string $cancelledByRole = 'staff',
        array $options = []
    ): float {
        if ($reason === '' || mb_strlen($reason) > 500) {
            throw new \DomainException('Vui lòng nhập lý do hủy (tối đa 500 ký tự)');
        }
        $venueFault = (bool) ($options['venue_fault'] ?? false);
        $now = AppClock::now();
        $this->db->transBegin();

        try {
            $booking = $this->lockBooking($bookingId);
            if (! in_array($booking['status'], ['pending_payment', 'reserved', 'confirmed'], true)) {
                throw new \DomainException('Không thể hủy đơn ở trạng thái này');
            }
            $this->lockCustomer((int) $booking['customer_id']);
            if ($cancelledByRole === 'customer') {
                if ($venueFault || ($options['overrides'] ?? []) !== []) {
                    throw new \DomainException('Khách hàng không được ghi đè phần trăm hoàn tiền.');
                }
                $this->assertCustomerCanCancel($bookingId, $booking['status'], $now);
            }
            if ($venueFault && trim((string) ($options['venue_fault_reason'] ?? '')) === '') {
                throw new \DomainException('Vui lòng nhập lý do lỗi từ phía sân.');
            }

            $context = $this->bookingContext($bookingId);
            $preview = $this->buildPreview(
                $context,
                $now,
                $cancelledByRole === 'customer' ? [] : (array) ($options['overrides'] ?? []),
                $venueFault
            );
            $cancellationReason = $reason;
            if ($venueFault) {
                $cancellationReason = mb_substr($reason, 0, 220) . ' | Lỗi từ phía sân: '
                    . mb_substr(trim((string) $options['venue_fault_reason']), 0, 250);
            }
            if (! $this->db->table('cancellations')->insert([
                'booking_id' => $bookingId,
                'reason' => mb_substr($cancellationReason, 0, 500),
                'cancelled_by' => $cancelledBy,
                'cancelled_at' => $now->format('Y-m-d H:i:s'),
                'venue_fault' => $venueFault ? 1 : 0,
                'customer_cancelled' => $cancelledByRole === 'customer' ? 1 : 0,
            ])) {
                throw new \RuntimeException('Không thể ghi lịch sử hủy');
            }

            $this->db->table('booking_slots')
                ->where('booking_id', $bookingId)
                ->where('status', 'active')
                ->update(['status' => 'cancelled']);
            $this->db->table('bookings')->where('id', $bookingId)->update(['status' => 'cancelled']);
            $method = $this->refundMethod($bookingId, $options['refund_method'] ?? null);
            $this->recordRefund($bookingId, (int) $preview['refund_total'], $method, $cancelledBy, $now);
            if (! $venueFault) {
                $this->updateCancellationBlock((int) $booking['customer_id'], $now);
            }
            $this->commit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }

        $refundAmount = (float) $preview['refund_total'];
        if ($cancelledByRole === 'customer') {
            $text = 'Khách đã hủy đơn ' . $booking['code'] . '. Lý do: ' . mb_substr($reason, 0, 300)
                . '. Số tiền hoàn: ' . number_format($refundAmount, 0, ',', '.') . ' đ.';
            $this->notifyRole(
                'customer_cancellation',
                'Khách hủy đơn ' . $booking['code'],
                $text,
                '/admin/bookings/' . $bookingId
            );
        } else {
            $this->notifyCustomer(
                (int) $booking['customer_id'],
                'booking_cancelled',
                'Đơn đã bị hủy',
                'Đơn ' . $booking['code'] . ' đã bị nhân viên hủy. Số tiền hoàn: '
                    . number_format($refundAmount, 0, ',', '.') . ' đ.',
                '/booking/detail/' . rawurlencode($booking['code'])
            );
        }

        return $refundAmount;
    }

    public function releaseSlots(
        int $bookingId,
        array $slotIds,
        int $releasedBy,
        array $options = []
    ): array {
        $now = AppClock::now();
        $venueFault = (bool) ($options['venue_fault'] ?? false);
        $defaultZero = (bool) ($options['default_zero'] ?? false);
        if ($venueFault && trim((string) ($options['venue_fault_reason'] ?? '')) === '') {
            throw new \DomainException('Vui lòng nhập lý do lỗi từ phía sân.');
        }
        $this->db->transBegin();

        try {
            $booking = $this->lockBooking($bookingId);
            if (! in_array($booking['status'], ['pending_payment', 'reserved', 'confirmed'], true)) {
                throw new \DomainException('Không thể trả ô ở trạng thái đơn này.');
            }
            $this->lockCustomer((int) $booking['customer_id']);
            $context = $this->bookingContext($bookingId);
            $preview = $this->previewFromContext(
                $context,
                $slotIds,
                $now,
                (array) ($options['overrides'] ?? []),
                $venueFault,
                $defaultZero
            );
            $reason = trim((string) ($options['reason'] ?? ''));
            if ($reason === '' || mb_strlen($reason) > 255) {
                throw new \DomainException('Vui lòng nhập lý do trả ô (tối đa 255 ký tự).');
            }
            $method = $this->refundMethod($bookingId, $options['refund_method'] ?? null);

            foreach ($preview['slot_lines'] as $line) {
                $releaseReason = $reason;
                if ($venueFault) {
                    $releaseReason = mb_substr($reason, 0, 100) . ' | Lỗi từ phía sân: '
                        . mb_substr(trim((string) $options['venue_fault_reason']), 0, 125);
                }
                if (! $this->db->table('booking_slots')
                    ->where('id', (int) $line['id'])
                    ->where('booking_id', $bookingId)
                    ->where('status', 'active')
                    ->update([
                        'status' => 'released',
                        'released_at' => $now->format('Y-m-d H:i:s'),
                        'released_by' => $releasedBy,
                        'release_percent' => $line['percent'],
                        'retained_amount' => $line['penalty'],
                        'release_reason' => mb_substr($releaseReason, 0, 255),
                        'released_due_to_venue_fault' => $venueFault ? 1 : 0,
                    ])) {
                    throw new \RuntimeException('Không thể cập nhật ô giờ đã trả.');
                }
            }

            $this->db->table('bookings')->where('id', $bookingId)->update([
                'total_amount' => $preview['new_total'],
            ]);
            $this->recordRefund(
                $bookingId,
                (int) $preview['cash_refund'],
                $method,
                $releasedBy,
                $now
            );
            if (! $venueFault) {
                $this->updateCancellationBlock((int) $booking['customer_id'], $now);
            }
            $this->commit();
        } catch (\CodeIgniter\Database\Exceptions\DatabaseException $exception) {
            $this->db->transRollback();
            throw $exception;
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }

        $names = implode(', ', array_map(
            static fn (array $line): string => $line['booking_date'] . ' ' . substr($line['start_time'], 0, 5),
            $preview['slot_lines']
        ));
        $this->notifyCustomer(
            (int) $booking['customer_id'],
            'booking_slot_released',
            'Đã trả ô trong đơn đặt sân',
            'Ô giờ ' . $names . ' đã được trả. Số tiền hoàn: '
                . number_format((float) $preview['cash_refund'], 0, ',', '.') . ' đ.',
            '/booking/detail/' . rawurlencode($booking['code'])
        );
        $this->notifyRole(
            'booking_slot_released',
            'Đã trả ô trong đơn ' . $booking['code'],
            'Nhân viên đã trả ' . count($preview['slot_lines']) . ' ô. Lý do: ' . $reason,
            '/admin/bookings/' . $bookingId
        );

        return $preview;
    }

    private function previewFromContext(
        array $context,
        array $slotIds,
        \DateTimeImmutable $now,
        array $overrides,
        bool $venueFault,
        bool $defaultZero
    ): array {
        $selected = $this->validateReleaseSelection($context, $slotIds, $now, $defaultZero);
        $basePreview = $this->buildPreview($context, $now, $overrides, $venueFault, $defaultZero);
        $linesById = [];
        foreach ($basePreview['slot_lines'] as $line) {
            $linesById[(int) $line['id']] = $line;
        }
        $selectedLines = [];
        $releasedPrice = 0.0;
        $penalty = 0.0;
        foreach ($selected as $slot) {
            $line = $linesById[(int) $slot['id']];
            $selectedLines[] = $line;
            $releasedPrice += (float) $slot['price_snapshot'];
            $penalty += (float) $line['penalty'];
        }
        $newTotal = max(0, $basePreview['current_total'] - $releasedPrice + $penalty);
        $cashRefund = max(0, $basePreview['paid_net'] - $newTotal);
        return [
            'booking_id' => (int) $context['booking']['id'],
            'slot_lines' => $selectedLines,
            'refund_total' => array_sum(array_column($selectedLines, 'refund')),
            'new_total' => $newTotal,
            'paid_net' => $basePreview['paid_net'],
            'cash_refund' => $cashRefund,
            'remaining' => max(0, $newTotal - ($basePreview['paid_net'] - $cashRefund)),
            'retained_penalty' => $penalty,
            'current_total' => $basePreview['current_total'],
            'venue_fault' => $venueFault,
        ];
    }

    private function buildPreview(
        array $context,
        \DateTimeImmutable $now,
        array $overrides = [],
        bool $venueFault = false,
        bool $defaultZero = false
    ): array {
        $active = array_values(array_filter(
            $context['slots'],
            static fn (array $slot): bool => $slot['status'] === 'active'
        ));
        $slotTotal = array_sum(array_map(static fn (array $slot): float => (float) $slot['price_snapshot'], $active));
        $retained = array_sum(array_map(
            static fn (array $slot): float => $slot['status'] === 'released' ? (float) $slot['retained_amount'] : 0.0,
            $context['slots']
        ));
        $paidNet = $this->paidNet((int) $context['booking']['id']);
        $base = min(max(0, $paidNet - $retained), $slotTotal);
        $currentTotal = $this->totalFromContext($context);
        $lines = [];

        foreach ($active as $slot) {
            $suggested = $this->effectivePercent($slot, $context['customer'], $now, $venueFault);
            $percent = $suggested;
            $slotId = (int) $slot['id'];
            if (array_key_exists($slotId, $overrides) && ! $venueFault) {
                $override = $overrides[$slotId];
                if (! is_numeric($override) || (int) $override < 0 || (int) $override > 100 || (string) (int) $override !== (string) $override) {
                    throw new \DomainException('Phần trăm hoàn phải là số nguyên từ 0 đến 100.');
                }
                $percent = (int) $override;
                if ($percent !== $suggested && trim((string) (($overrides['reasons'][$slotId] ?? ''))) === '') {
                    throw new \DomainException('Vui lòng nhập lý do khi ghi đè phần trăm hoàn.');
                }
            } elseif ($defaultZero && ! $venueFault) {
                $percent = 0;
            }
            $share = $slotTotal > 0 ? (int) floor($base * (float) $slot['price_snapshot'] / $slotTotal) : 0;
            $refund = (int) floor($share * $percent / 100);
            $lines[] = [
                'id' => $slotId,
                'booking_date' => $slot['booking_date'],
                'start_time' => $slot['start_time'],
                'end_time' => $slot['end_time'],
                'court_name' => $slot['court_name'],
                'price' => (float) $slot['price_snapshot'],
                'share' => $share,
                'suggested_percent' => $suggested,
                'percent' => $percent,
                'refund' => $refund,
                'penalty' => $share - $refund,
                'override_reason' => trim((string) ($overrides['reasons'][$slotId] ?? '')),
            ];
        }

        $servicePaid = min(
            max(0, $paidNet - $retained - $base),
            (float) $context['service_total']
        );
        $servicePercent = $active === []
            ? 0
            : ($venueFault ? 100 : $this->serviceRefundPercent($active[0], $now));
        $serviceRefund = (int) floor($servicePaid * $servicePercent / 100);
        $slotRefund = array_sum(array_column($lines, 'refund'));

        return [
            'booking' => $context['booking'],
            'slot_lines' => $lines,
            'refund_total' => $slotRefund + $serviceRefund,
            'slot_refund_total' => $slotRefund,
            'service_paid' => $servicePaid,
            'service_percent' => $servicePercent,
            'service_refund' => $serviceRefund,
            'retained_total' => max(0, $paidNet - $slotRefund - $serviceRefund),
            'paid_net' => $paidNet,
            'base' => $base,
            'slot_total' => $slotTotal,
            'released_retained' => $retained,
            'current_total' => $currentTotal,
            'service_total' => $context['service_total'],
            'venue_fault' => $venueFault,
        ];
    }

    private function bookingContext(int $bookingId): array
    {
        $booking = $this->db->table('bookings')->where('id', $bookingId)->get()->getRowArray();
        if (! $booking) {
            throw new \DomainException('Đơn không tồn tại.');
        }
        $customer = $this->db->table('users')->where('id', (int) $booking['customer_id'])->get()->getRowArray();
        if (! $customer) {
            throw new \DomainException('Không tìm thấy khách hàng của đơn.');
        }
        $slots = $this->db->table('booking_slots bs')
            ->select('bs.*, ts.start_time, ts.end_time, c.name AS court_name')
            ->join('time_slots ts', 'ts.id = bs.time_slot_id')
            ->join('courts c', 'c.id = bs.court_id')
            ->where('bs.booking_id', $bookingId)
            ->orderBy('bs.booking_date', 'ASC')
            ->orderBy('ts.start_time', 'ASC')
            ->get()
            ->getResultArray();
        $services = $this->db->query(
            'SELECT COALESCE(SUM(price_snapshot * quantity), 0) AS total FROM booking_services WHERE booking_id = ?',
            [$bookingId]
        )->getRowArray();
        return [
            'booking' => $booking,
            'customer' => $customer,
            'slots' => $slots,
            'service_total' => (float) ($services['total'] ?? 0),
        ];
    }

    private function validateReleaseSelection(
        array $context,
        array $slotIds,
        \DateTimeImmutable $now,
        bool $defaultZero
    ): array {
        $booking = $context['booking'];
        if (! in_array($booking['status'], ['pending_payment', 'reserved', 'confirmed'], true)) {
            throw new \DomainException('Không thể trả ô ở trạng thái đơn này.');
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', $slotIds), static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            throw new \DomainException('Vui lòng chọn ít nhất một ô để trả.');
        }
        $active = array_values(array_filter(
            $context['slots'],
            static fn (array $slot): bool => $slot['status'] === 'active'
        ));
        $selected = array_values(array_filter(
            $active,
            static fn (array $slot): bool => in_array((int) $slot['id'], $ids, true)
        ));
        if (count($selected) !== count($ids)) {
            throw new \DomainException('Ô đã được trả, đã kết thúc hoặc không thuộc đơn này.');
        }
        if (count($active) - count($selected) < 1) {
            throw new \DomainException('Không thể trả hết các ô. Muốn bỏ toàn bộ, hãy hủy đơn.');
        }
        $timezone = new \DateTimeZone((string) site_config('timezone', 'Asia/Ho_Chi_Minh'));
        foreach ($selected as $slot) {
            $end = new \DateTimeImmutable($slot['booking_date'] . ' ' . $slot['end_time'], $timezone);
            if ($end <= $now) {
                throw new \DomainException('Không thể trả ô đã kết thúc.');
            }
            if ($defaultZero) {
                $start = new \DateTimeImmutable($slot['booking_date'] . ' ' . $slot['start_time'], $timezone);
                if ($start < $now) {
                    throw new \DomainException('Chỉ có thể trả các ô chưa bắt đầu.');
                }
            }
        }
        return $selected;
    }

    private function totalFromContext(array $context): float
    {
        $slotTotal = 0.0;
        $retainedTotal = 0.0;
        foreach ($context['slots'] as $slot) {
            if ($slot['status'] === 'active') {
                $slotTotal += (float) $slot['price_snapshot'];
            } elseif ($slot['status'] === 'released') {
                $retainedTotal += (float) $slot['retained_amount'];
            }
        }
        return $slotTotal + $retainedTotal + (float) $context['service_total'];
    }

    private function serviceRefundPercent(array $slot, \DateTimeImmutable $now): int
    {
        $timezone = new \DateTimeZone((string) site_config('timezone', 'Asia/Ho_Chi_Minh'));
        $start = new \DateTimeImmutable($slot['booking_date'] . ' ' . $slot['start_time'], $timezone);
        $secondsRemaining = $start->getTimestamp() - $now->getTimestamp();
        if ($secondsRemaining <= 0) {
            return 0;
        }
        if ($secondsRemaining >= max(0, (int) site_config('cancel_refund_full_hours', '24')) * 3600) {
            return 100;
        }
        return min(100, max(0, (int) site_config('cancel_refund_partial_percent', '50')));
    }

    private function paidNet(int $bookingId): int
    {
        $row = $this->db->query(
            "SELECT COALESCE(SUM(CASE WHEN payment_type IN ('deposit','payment') THEN amount
                                      WHEN payment_type = 'refund' THEN -amount ELSE 0 END), 0) AS paid_net
             FROM payments WHERE booking_id = ? AND status = 'paid'",
            [$bookingId]
        )->getRowArray();
        return max(0, (int) floor((float) ($row['paid_net'] ?? 0)));
    }

    private function refundMethod(int $bookingId, $requested): string
    {
        if ($requested !== null && $requested !== '') {
            if (! in_array($requested, ['cash', 'transfer'], true)) {
                throw new \DomainException('Vui lòng chọn phương thức hoàn tiền hợp lệ.');
            }
            return $requested;
        }
        $payment = $this->db->table('payments')
            ->where('booking_id', $bookingId)
            ->where('status', 'paid')
            ->where('payment_type !=', 'refund')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
        return in_array($payment['method'] ?? null, ['cash', 'transfer'], true) ? $payment['method'] : 'transfer';
    }

    private function recordRefund(int $bookingId, int $amount, string $method, int $confirmedBy, \DateTimeImmutable $now): void
    {
        if ($amount <= 0) {
            return;
        }
        $sources = $this->db->query(
            "SELECT p.id, p.amount, COALESCE(SUM(r.amount), 0) AS already_refunded
             FROM payments p
             LEFT JOIN payments r ON r.refund_of_payment_id = p.id
                 AND r.status = 'paid' AND r.payment_type = 'refund'
             WHERE p.booking_id = ? AND p.status = 'paid' AND p.payment_type IN ('deposit','payment')
             GROUP BY p.id, p.amount
             HAVING p.amount > COALESCE(SUM(r.amount), 0)
             ORDER BY p.id DESC",
            [$bookingId]
        )->getResultArray();
        $remaining = $amount;
        foreach ($sources as $source) {
            $available = max(0, (int) floor((float) $source['amount'] - (float) $source['already_refunded']));
            $part = min($remaining, $available);
            if ($part <= 0) {
                continue;
            }
            if (! $this->db->table('payments')->insert([
                'booking_id' => $bookingId,
                'method' => $method,
                'payment_type' => 'refund',
                'status' => 'paid',
                'amount' => $part,
                'paid_at' => $now->format('Y-m-d H:i:s'),
                'refund_of_payment_id' => (int) $source['id'],
                'confirmed_by' => $confirmedBy,
            ])) {
                throw new \RuntimeException('Không thể ghi giao dịch hoàn tiền.');
            }
            $remaining -= $part;
            if ($remaining === 0) {
                break;
            }
        }
        if ($remaining > 0) {
            throw new \DomainException('Không tìm thấy khoản thu đủ để ghi nhận số tiền hoàn.');
        }
    }

    private function countRecentEvents(int $customerId, \DateTimeImmutable $now, bool $customerCancellationsOnly = false): int
    {
        if ($customerId <= 0) {
            return 0;
        }
        $since = $now->modify('-30 days')->format('Y-m-d H:i:s');
        $row = $this->db->query(
            "SELECT COUNT(*) AS total FROM (
                SELECT c.id
                FROM cancellations c
                JOIN bookings b ON b.id = c.booking_id
                WHERE b.customer_id = ? AND c.cancelled_at >= ? AND c.venue_fault = 0
                  AND (? = 0 OR c.customer_cancelled = 1 OR c.cancelled_by = b.customer_id)
                UNION ALL
                SELECT bs.id
                FROM booking_slots bs
                JOIN bookings b ON b.id = bs.booking_id
                WHERE b.customer_id = ? AND bs.status = 'released'
                  AND bs.released_at >= ? AND bs.released_due_to_venue_fault = 0
            ) AS cancellation_events",
            [$customerId, $since, $customerCancellationsOnly ? 1 : 0, $customerId, $since]
        )->getRowArray();
        return (int) ($row['total'] ?? 0);
    }

    private function updateCancellationBlock(int $customerId, \DateTimeImmutable $now): void
    {
        $threshold = max(1, (int) site_config('cancel_block_threshold', '5'));
        if ($this->countRecentEvents($customerId, $now) < $threshold) {
            return;
        }
        $days = max(1, (int) site_config('cancel_block_days', '7'));
        $until = $now->modify('+' . $days . ' days');
        $this->db->table('users')->where('id', $customerId)->update([
            'booking_blocked_until' => $until->format('Y-m-d H:i:s'),
            'booking_block_reason' => 'Hủy đơn quá nhiều lần',
        ]);
    }

    private function assertCustomerCanCancel(int $bookingId, string $status, \DateTimeImmutable $now): void
    {
        $context = $this->bookingContext($bookingId);
        $active = array_values(array_filter(
            $context['slots'],
            static fn (array $slot): bool => $slot['status'] === 'active'
        ));
        if ($status === 'confirmed') {
            $minimumSeconds = max(0, (int) site_config('min_cancel_hours', '2')) * 3600;
            $timezone = new \DateTimeZone((string) site_config('timezone', 'Asia/Ho_Chi_Minh'));
            foreach ($active as $slot) {
                $start = new \DateTimeImmutable($slot['booking_date'] . ' ' . $slot['start_time'], $timezone);
                if ($start->getTimestamp() - $now->getTimestamp() <= $minimumSeconds) {
                    throw new \DomainException('Đã quá hạn hủy. Vui lòng liên hệ sân để được hỗ trợ.');
                }
            }
        } elseif (in_array($status, ['pending_payment', 'reserved'], true)) {
            $booking = $context['booking'];
            if (empty($booking['hold_expires_at']) || new \DateTimeImmutable($booking['hold_expires_at'], $now->getTimezone()) <= $now) {
                throw new \DomainException('Đơn đã hết hạn giữ chỗ, không thể hủy.');
            }
        }
    }

    private function lockBooking(int $bookingId): array
    {
        $booking = $this->db->query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$bookingId])->getRowArray();
        if (! $booking) {
            throw new \DomainException('Đơn không tồn tại.');
        }
        return $booking;
    }

    private function lockCustomer(int $customerId): void
    {
        $this->db->query('SELECT id FROM users WHERE id = ? FOR UPDATE', [$customerId])->getRowArray();
    }

    private function commit(): void
    {
        if (! $this->db->transStatus()) {
            throw new \RuntimeException('Không thể lưu thay đổi.');
        }
        $this->db->transCommit();
    }

    private function notifyCustomer(int $userId, string $type, string $title, string $body, string $link): void
    {
        try {
            $this->notificationService->notifyBookingCustomer($userId, $type, $title, $body, $link);
        } catch (\Throwable $exception) {
            log_message('error', 'Refund notification failed: {message}', ['message' => $exception->getMessage()]);
        }
    }

    private function notifyRole(string $type, string $title, string $body, string $link): void
    {
        foreach (['staff', 'admin'] as $role) {
            try {
                $this->notificationService->notifyRole($role, $type, $title, $body, $link);
            } catch (\Throwable $exception) {
                log_message('error', 'Refund notification failed: {message}', ['message' => $exception->getMessage()]);
            }
        }
    }
}

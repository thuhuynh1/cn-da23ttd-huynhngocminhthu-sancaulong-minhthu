<?php

namespace App\Models;

/**
 * BookingModel - đơn đặt.
 */
class BookingModel extends BaseModel
{
    protected $table      = 'bookings';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'code', 'customer_id', 'staff_id', 'source', 'status', 'total_amount', 'note',
        'hold_expires_at', 'transfer_reported_at', 'transfer_ref', 'checked_in_at', 'completed_at',
        'expired_at', 'created_at',
    ];

    /**
     * Lịch sử đơn của một khách hàng (mới nhất trước).
     */
    public function historyOf(int $customerId): array
    {
        return $this->where('customer_id', $customerId)
            ->orderBy('created_at', 'DESC')
            ->findAll();
    }

    public function findOwnedById(int $bookingId, int $customerId): ?array
    {
        return $this->where('id', $bookingId)
            ->where('customer_id', $customerId)
            ->first();
    }

    public function pendingCountFor(int $customerId): int
    {
        return $this->where('customer_id', $customerId)
            ->whereIn('status', ['pending_payment', 'reserved'])
            ->countAllResults();
    }
}

<?php

namespace App\Models;

/**
 * BookingSlotModel - chi tiết đặt sân (mỗi dòng = 1 sân + 1 ngày + 1 khung giờ).
 *
 * Cột active_guard là cột SINH (GENERATED) trong MySQL, KHÔNG được đưa vào
 * allowedFields (không insert/update trực tiếp được).
 * Chống đặt trùng nhờ UNIQUE (court_id, booking_date, time_slot_id, active_guard).
 */
class BookingSlotModel extends BaseModel
{
    protected $table      = 'booking_slots';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'booking_id', 'court_id', 'booking_date', 'time_slot_id', 'price_snapshot', 'status',
        'released_at', 'released_by', 'release_percent', 'retained_amount', 'release_reason',
        'released_due_to_venue_fault',
    ];

    /**
     * Các khung (theo time_slot_id) đã bị chiếm (còn active) cho một sân + ngày.
     */
    public function takenSlots(int $courtId, string $date): array
    {
        $rows = $this->where([
            'court_id'     => $courtId,
            'booking_date' => $date,
            'status'       => 'active',
        ])->findAll();

        return array_column($rows, 'time_slot_id');
    }
}

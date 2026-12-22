<?php

namespace App\Models;

/**
 * TimeSlotModel - khung giờ (06:00 -> 22:00).
 */
class TimeSlotModel extends BaseModel
{
    protected $table      = 'time_slots';
    protected $primaryKey = 'id';
    protected $allowedFields = ['start_time', 'end_time', 'category', 'is_active'];

    /**
     * Khung giờ đang bật, sắp xếp theo giờ bắt đầu.
     */
    public function getActive(): array
    {
        return $this->where('is_active', 1)
            ->orderBy('start_time', 'ASC')
            ->findAll();
    }
}

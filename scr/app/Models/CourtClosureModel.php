<?php

namespace App\Models;

/**
 * CourtClosureModel - Ngày đóng cửa / blackout dates cho từng sân
 * - Lưu trữ các ngày sân bị đóng (bảo trì, lễ...)
 * - Ngày đóng được check khi tạo booking (không cho phép đặt sân)
 */
class CourtClosureModel extends BaseModel
{
    protected $table      = 'court_closures';
    protected $primaryKey = 'id';
    protected $allowedFields = ['court_id', 'closure_date', 'reason'];
    protected $useTimestamps = true;

    /**
     * Kiểm tra xem một ngày có phải ngày đóng cửa không
     */
    public function isClosedOnDate(int $courtId, string $date): bool
    {
        $result = $this->builder()
                       ->groupStart()
                           ->where('court_id', $courtId)
                           ->orWhere('court_id', 0)
                       ->groupEnd()
                       ->where('closure_date', $date)
                       ->get()
                       ->getRowArray();
        return $result !== null;
    }

    public function getEffectiveBookingsOnDate(int $courtId, string $date): array
    {
        return $this->db->table('booking_slots bs')
            ->join('bookings b', 'b.id = bs.booking_id')
            ->join('users u', 'u.id = b.customer_id', 'left')
            ->where('bs.court_id', $courtId)
            ->where('bs.booking_date', $date)
            ->where('bs.status', 'active')
            ->whereIn('b.status', ['pending_payment', 'reserved', 'confirmed'])
            ->select('b.id, b.code, u.full_name, bs.booking_date')
            ->orderBy('b.code', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Lấy các ngày đóng của một sân trong khoảng thời gian
     */
    public function getClosuresByDateRange(int $courtId, string $startDate, string $endDate): array
    {
        return $this->where('court_id', $courtId)
                    ->where('closure_date >=', $startDate)
                    ->where('closure_date <=', $endDate)
                    ->orderBy('closure_date', 'ASC')
                    ->findAll();
    }

    /**
     * Lấy tất cả ngày đóng của một sân
     */
    public function getClosuresByCourt(int $courtId): array
    {
        return $this->where('court_id', $courtId)
                    ->orderBy('closure_date', 'DESC')
                    ->findAll();
    }

    /**
     * Xóa ngày đóng cửa
     */
    public function deleteClosureDate(int $id): bool
    {
        return $this->delete($id);
    }

    /**
     * Thêm nhiều ngày đóng cửa cho một sân
     */
    public function addClosureDates(int $courtId, array $dates, ?string $reason = null): int
    {
        $inserted = 0;
        foreach ($dates as $date) {
            try {
                $this->insert([
                    'court_id'     => $courtId,
                    'closure_date' => $date,
                    'reason'       => $reason,
                ]);
                $inserted++;
            } catch (\Exception $e) {
                // Skip duplicate dates (unique constraint)
                continue;
            }
        }
        return $inserted;
    }

    /**
     * Tìm kiếm ngày đóng cửa
     */
    public function search(string $term, ?int $courtId = null): array
    {
        $query = $this->builder();

        if ($courtId !== null) {
            $query = $query->where('court_id', $courtId);
        }

        return $query->like('reason', $term)
                     ->orderBy('closure_date', 'DESC')
                     ->get()
                     ->getResultArray();
    }
}

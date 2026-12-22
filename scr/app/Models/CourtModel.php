<?php

namespace App\Models;

/**
 * CourtModel - Quản lý sân cầu lông.
 * - Soft delete qua status field (active/maintenance)
 * - Mỗi sân có code duy nhất, name, image_url, description
 * - Mô tả các quy tắc giá theo court_id × slot_category × day_type
 */
class CourtModel extends BaseModel
{
    protected $table      = 'courts';
    protected $primaryKey = 'id';
    protected $allowedFields = ['code', 'name', 'court_type', 'status', 'description', 'image_url'];

    /**
     * Danh sách sân có thể đặt/chọn: chỉ sân đang hoạt động.
     */
    public function active(): array
    {
        return $this->where('status', 'active')
            ->orderBy('name', 'ASC')
            ->findAll();
    }

    /**
     * Danh sách dùng cho giao diện quản trị: không hiện sân đã xóa mềm.
     */
    public function listForAdmin(string $keyword = ''): array
    {
        $builder = $this->where('status', 'active');
        if ($keyword !== '') {
            $builder = $builder->groupStart()
                ->like('name', $keyword)
                ->orLike('code', $keyword)
                ->groupEnd();
        }
        return $builder->orderBy('id', 'ASC')->findAll();
    }

    public function hasFutureActiveBooking(int $courtId): bool
    {
        $today = date('Y-m-d');
        $rows = $this->db->table('booking_slots bs')
            ->join('bookings b', 'b.id = bs.booking_id')
            ->where('bs.court_id', $courtId)
            ->where('bs.status', 'active')
            ->where('bs.booking_date >=', $today)
            ->whereIn('b.status', ['pending_payment', 'reserved', 'confirmed'])
            ->select('b.id')
            ->limit(1)
            ->get()
            ->getResultArray();
        return $rows !== [];
    }

    public function hasBookings(int $courtId): bool
    {
        return $this->db->table('booking_slots')
            ->where('court_id', $courtId)
            ->countAllResults() > 0;
    }

    /**
     * Các sân đang hoạt động
     */
    public function getActive(): array
    {
        return $this->where('status', 'active')
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    /**
     * Tìm kiếm sân (theo tên, code, mô tả)
     */
    public function search(string $keyword = '', int $limit = 0, int $offset = 0, ?string $type = null): array
    {
        $builder = $this->where('status', 'active');
        
        if (!empty($keyword)) {
            $builder = $builder->groupStart()
                        ->like('name', $keyword)
                        ->orLike('code', $keyword)
                        ->orLike('description', $keyword)
                        ->groupEnd();
        }

        if ($type !== null) {
            $builder = $builder->where('court_type', $type);
        }

        if ($keyword === '') {
            $builder = $builder->orderBy('name', 'ASC');
        }

        if ($limit > 0) {
            $builder = $builder->limit($limit, $offset);
        }

        return $builder->findAll();
    }

    /**
     * Đếm tổng sân theo tìm kiếm
     */
    public function countSearch(string $keyword = '', ?string $type = null): int
    {
        $builder = $this->where('status', 'active');
        
        if (!empty($keyword)) {
            $builder = $builder->groupStart()
                        ->like('name', $keyword)
                        ->orLike('code', $keyword)
                        ->orLike('description', $keyword)
                        ->groupEnd();
        }

        if ($type !== null) {
            $builder = $builder->where('court_type', $type);
        }

        return $builder->countAllResults();
    }

    /**
     * Kiểm tra code sân có tồn tại không
     */
    public function codeExists(string $code, ?int $excludeId = null): bool
    {
        $builder = $this->where('code', $code);

        if ($excludeId !== null) {
            $builder = $builder->where('id !=', $excludeId);
        }

        return $builder->countAllResults() > 0;
    }
}

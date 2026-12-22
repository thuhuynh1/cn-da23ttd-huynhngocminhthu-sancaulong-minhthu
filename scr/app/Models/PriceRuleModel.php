<?php

namespace App\Models;

/**
 * PriceRuleModel - Bảng giá theo (sân × khung giờ × loại ngày).
 * - Mỗi bộ (court_id, slot_category, day_type) có đúng 1 giá
 * - Snapshot giá khi đặt sân để đơn cũ không bị đổi giá
 */
class PriceRuleModel extends BaseModel
{
    protected $table      = 'price_rules';
    protected $primaryKey = 'id';
    protected $allowedFields = ['court_id', 'slot_category', 'day_type', 'price'];

    /**
     * Lấy giá cho một bộ (sân, khung giờ, loại ngày)
     */
    public function getPrice(int $courtId, string $slotCategory, string $dayType): ?float
    {
        $row = $this->where('court_id', $courtId)
                    ->where('slot_category', $slotCategory)
                    ->where('day_type', $dayType)
                    ->first();

        return $row ? (float) $row['price'] : null;
    }

    /**
     * Lấy toàn bộ bảng giá cho một sân (dùng cho giao diện chỉnh nhanh)
     * @return array Mảng với keys = "regular_weekday", "regular_weekend", "peak_weekday", "peak_weekend"
     */
    public function getPriceTableByCourt(int $courtId): array
    {
        $rows = $this->where('court_id', $courtId)
                     ->orderBy('slot_category', 'ASC')
                     ->orderBy('day_type', 'ASC')
                     ->findAll();

        $table = [
            'regular_weekday'  => null,
            'regular_weekend'  => null,
            'peak_weekday'     => null,
            'peak_weekend'     => null,
        ];

        foreach ($rows as $row) {
            $key = $row['slot_category'] . '_' . $row['day_type'];
            $table[$key] = $row['price'];
        }

        return $table;
    }

    /**
     * Cập nhật giá (hoặc thêm nếu không tồn tại)
     */
    public function setPrice(int $courtId, string $slotCategory, string $dayType, float $price): bool
    {
        $existing = $this->where('court_id', $courtId)
                         ->where('slot_category', $slotCategory)
                         ->where('day_type', $dayType)
                         ->first();

        if ($existing) {
            return $this->update($existing['id'], ['price' => $price]);
        } else {
            return (bool) $this->insert([
                'court_id'     => $courtId,
                'slot_category' => $slotCategory,
                'day_type'     => $dayType,
                'price'        => $price,
            ]);
        }
    }

    /**
     * Kiểm tra bảng giá của sân có đầy đủ không
     * @return array Mảng các ô bị trống: ['regular_weekday', ...] hoặc []
     */
    public function getMissingPrices(int $courtId): array
    {
        $full = ['regular_weekday', 'regular_weekend', 'peak_weekday', 'peak_weekend'];
        $existing = $this->getPriceTableByCourt($courtId);
        $missing = [];

        foreach ($full as $key) {
            if (is_null($existing[$key])) {
                $missing[] = $key;
            }
        }

        return $missing;
    }

    /**
     * Lấy tất cả giá của một sân (cho hiển thị / kiểm toàn)
     */
    public function getPricesByCourtId(int $courtId): array
    {
        return $this->where('court_id', $courtId)
                    ->orderBy('slot_category', 'ASC')
                    ->orderBy('day_type', 'ASC')
                    ->findAll();
    }
}

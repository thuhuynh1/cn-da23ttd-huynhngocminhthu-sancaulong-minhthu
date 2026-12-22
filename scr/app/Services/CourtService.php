<?php

namespace App\Services;

use App\Models\CourtModel;
use App\Models\PriceRuleModel;

class CourtService
{
    protected $courtModel;
    protected $priceModel;

    public function __construct()
    {
        $this->courtModel = new CourtModel();
        $this->priceModel = new PriceRuleModel();
    }

    /**
     * Lấy danh sách sân có phân trang
     */
    public function getCourtsPaginated(int $page = 1, int $limit = 12, ?string $search = null, ?string $type = null): array
    {
        $page = max(1, $page);
        $offset = ($page - 1) * $limit;
        $type = in_array($type, ['indoor', 'outdoor'], true) ? $type : null;

        $total = $this->courtModel->countSearch($search ?? '', $type);
        $courts = $this->courtModel->search($search ?? '', $limit, $offset, $type);

        return [
            'courts'      => $courts,
            'currentPage' => $page,
            'totalPages'  => (int) ceil($total / $limit),
            'total'       => $total,
            'limit'       => $limit,
        ];
    }

    /**
     * Lấy chi tiết sân.
     */
    public function getCourtDetail(int $id): ?array
    {
        $court = $this->courtModel->find($id);

        if (!$court) {
            return null;
        }

        $court['prices'] = $this->priceModel->getPriceTableByCourt($id);
        $court['image'] = upload_url($court['image_url'] ?? null);

        return $court;
    }

    /**
     * Lấy sân nổi bật cho trang chủ
     */
    public function getFeaturedCourts(int $limit = 6): array
    {
        return array_slice($this->courtModel->active(), 0, $limit);
    }

    public function getActiveCourtCount(): int
    {
        return count($this->courtModel->active());
    }

    /**
     * Thống kê sân đang hoạt động cho trang chủ.
     */
    public function getActiveCourtStats(): array
    {
        $courts = $this->courtModel->active();
        $stats = ['total' => count($courts), 'indoor' => 0, 'outdoor' => 0];

        foreach ($courts as $court) {
            if (isset($stats[$court['court_type'] ?? ''])) {
                $stats[$court['court_type']]++;
            }
        }

        return $stats;
    }

    /**
     * Lấy danh sách sân và bảng giá (cho trang Pricing)
     */
    public function getAllCourtsWithPrices(): array
    {
        $courts = $this->courtModel->active();
        $pricesList = [];

        foreach ($courts as $court) {
            $pricesList[$court['id']] = $this->priceModel->getPriceTableByCourt($court['id']);
        }

        return [
            'courts'     => $courts,
            'pricesList' => $pricesList,
        ];
    }
}

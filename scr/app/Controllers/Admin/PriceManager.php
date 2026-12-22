<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

/**
 * Admin/PriceManager - Quản lý bảng giá
 * - Giá theo (sân × khung giờ × loại ngày)
 * - Giao diện bảng chỉnh nhanh (quick-edit)
 * - Cảnh báo ô chưa có giá
 */
class PriceManager extends BaseController
{
    protected $priceModel;
    protected $courtModel;

    public function __construct()
    {
        $this->priceModel = new \App\Models\PriceRuleModel();
        $this->courtModel = new \App\Models\CourtModel();
    }

    /**
     * Danh sách bảng giá theo từng sân
     */
    public function index()
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $courts = $this->courtModel->listForAdmin();

        // Build price matrix for each court
        $priceMatrix = [];
        $missingPrices = [];

        foreach ($courts as $court) {
            $priceMatrix[$court['id']] = $this->priceModel->getPriceTableByCourt($court['id']);
            $missingPrices[$court['id']] = $this->priceModel->getMissingPrices($court['id']);
        }

        return view('admin/prices/index', [
            'courts'        => $courts,
            'priceMatrix'   => $priceMatrix,
            'missingPrices' => $missingPrices,
            'currentUser'   => $this->currentUser,
            'configs'       => $this->siteConfig(),
        ]);
    }

    /**
     * Cập nhật giá (AJAX)
     * POST: {court_id, slot_category, day_type, price}
     */
    public function update()
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $this->response->setStatusCode(403)->setBody('Forbidden');
        }

        $courtId = (int) $this->request->getPost('court_id');
        $slotCategory = $this->request->getPost('slot_category');
        $dayType = $this->request->getPost('day_type');
        $priceRaw = trim((string) $this->request->getPost('price'));

        // Validate
        if (!in_array($slotCategory, ['regular', 'peak'], true)) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Loại khung giờ không hợp lệ']);
        }

        if (!in_array($dayType, ['weekday', 'weekend'], true)) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Loại ngày không hợp lệ']);
        }

        if (! preg_match('/^\d+$/', $priceRaw)) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Giá phải là số nguyên không âm']);
        }
        $price = (int) $priceRaw;

        // Check court exists
        $court = $this->courtModel->find($courtId);
        if (!$court) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Sân không tồn tại']);
        }

        // Update or create price
        $this->priceModel->setPrice($courtId, $slotCategory, $dayType, $price);

        $this->logAction('UPDATE_PRICE', 'price_rules', null, 
            "Cập nhật giá sân #{$courtId} - {$slotCategory} {$dayType}: " . number_format($price, 0) . " VND");

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Cập nhật giá thành công!',
            'price' => $price,
            'csrf_name' => csrf_token(),
            'csrf_hash' => csrf_hash(),
        ]);
    }
}

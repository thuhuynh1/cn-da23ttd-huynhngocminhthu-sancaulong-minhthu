<?php

namespace App\Controllers\Public;

use App\Controllers\BaseController;
use App\Services\CourtService;

/**
 * Public/Pricing - Bảng giá dịch vụ
 */
class Pricing extends BaseController
{
    protected $courtService;

    public function __construct()
    {
        $this->courtService = new CourtService();
    }

    /**
     * Trang bảng giá
     */
    public function index()
    {
        $result = $this->courtService->getAllCourtsWithPrices();

        return view('public/pricing', [
            'courts'      => $result['courts'],
            'pricesList'  => $result['pricesList'],
            'currentUser' => $this->currentUser,
            'config'      => $this->siteConfig(),
        ]);
    }
}

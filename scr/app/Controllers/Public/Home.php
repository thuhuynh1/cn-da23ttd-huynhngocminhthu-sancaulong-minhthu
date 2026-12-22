<?php

namespace App\Controllers\Public;

use App\Controllers\BaseController;
use App\Services\CourtService;
use App\Services\PublicHomeStatsService;
use App\Models\ServiceModel;

/**
 * Public/Home - Trang chủ
 */
class Home extends BaseController
{
    protected $courtService;
    protected $homeStatsService;

    public function __construct()
    {
        $this->courtService = new CourtService();
        $this->homeStatsService = new PublicHomeStatsService();
    }

    /**
     * Trang chủ
     */
    public function index()
    {
        $courts = $this->courtService->getFeaturedCourts(3);
        $config = $this->siteConfig();
        $homeData = $this->homeStatsService->getData();
        $featuredServices = (new ServiceModel())
            ->where('status', 'active')
            ->orderBy('name', 'ASC')
            ->findAll(4);

        return view('public/home', [
            'courts'         => $courts,
            'config'         => $config,
            'homeCounters'   => $homeData['counters'],
            'courtCategories' => $homeData['categories'],
            'featuredServices' => $featuredServices,
            'currentUser'    => $this->currentUser,
        ]);
    }

    /**
     * Trang lỗi 404 (tùy chỉnh)
     */
    public function notFound()
    {
        return view('public/not_found');
    }
}

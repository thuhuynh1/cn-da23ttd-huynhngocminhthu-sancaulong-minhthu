<?php

namespace App\Controllers\Public;

use App\Controllers\BaseController;
use App\Services\CourtService;

/**
 * Public/Courts - Danh sách sân và chi tiết sân
 */
class Courts extends BaseController
{
    protected $courtService;

    public function __construct()
    {
        $this->courtService = new CourtService();
    }

    /**
     * Danh sách sân (đầy đủ)
     */
    public function index()
    {
        $page = max(1, (int) $this->request->getGet('page', 1));
        $search = trim($this->request->getGet('q') ?? '');
        $type = (string) ($this->request->getGet('type') ?? '');
        $type = in_array($type, ['indoor', 'outdoor'], true) ? $type : '';

        $result = $this->courtService->getCourtsPaginated(
            $page,
            12,
            $search !== '' ? $search : null,
            $type !== '' ? $type : null
        );

        return view('public/courts', [
            'courts'      => $result['courts'],
            'currentPage' => $result['currentPage'],
            'totalPages'  => $result['totalPages'],
            'search'      => $search,
            'type'        => $type,
            'total'       => $result['total'],
            'currentUser' => $this->currentUser,
            'config'      => $this->siteConfig(),
        ]);
    }

    /**
     * Chi tiết một sân
     */
    public function detail($id)
    {
        $id = (int) $id;
        $court = $this->courtService->getCourtDetail($id);

        if (!$court) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException("Sân không tồn tại hoặc đã bị khóa.");
        }

        $config = $this->siteConfig();
        $timezone = new \DateTimeZone($config['timezone'] ?? 'Asia/Ho_Chi_Minh');

        return view('public/court_detail', [
            'court'       => $court,
            'prices'      => $court['prices'],
            'image'       => $court['image'],
            'selectedDate' => (new \DateTimeImmutable('today', $timezone))->format('Y-m-d'),
            'currentUser' => $this->currentUser,
            'config'      => $config,
        ]);
    }
}

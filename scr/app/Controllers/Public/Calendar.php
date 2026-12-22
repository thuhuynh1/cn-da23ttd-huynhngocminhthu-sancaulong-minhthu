<?php

namespace App\Controllers\Public;

use App\Controllers\BaseController;
use App\Libraries\AppClock;
use App\Services\CalendarService;

/**
 * Public/Calendar - Lịch trống (Availability Calendar)
 * - Hiển thị lưới sân × khung giờ
 * - 3 trạng thái: trống, đã đặt, giữ chỗ/bảo trì
 * - AJAX: cập nhật không tải lại trang
 * - Tự động dọn đơn hết hạn trước khi hiển thị
 * - Truy cập công khai (không yêu cầu đăng nhập)
 */
class Calendar extends BaseController
{
    protected $calendarService;
    protected $courtModel;

    public function __construct()
    {
        $this->calendarService = new CalendarService();
        $this->courtModel = new \App\Models\CourtModel();
    }

    /**
     * Hiển thị form chọn ngày
     */
    public function index()
    {
        $courts = $this->courtModel->active();
        $selectedCourtId = (int) $this->request->getGet('court_id');
        if (! in_array($selectedCourtId, array_column($courts, 'id'), false)) {
            $selectedCourtId = 0;
        }
        $today = AppClock::now()->setTime(0, 0);
        $timezone = $today->getTimezone();
        $date = (string) $this->request->getGet('date');
        $selectedDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $date, $timezone);
        if (! $selectedDate || $selectedDate->format('Y-m-d') !== $date) {
            $date = $today->format('Y-m-d');
        }

        return view('public/calendar', [
            'courts'      => $courts,
            'selectedDate' => $date,
            'selectedCourtId' => $selectedCourtId,
            'today' => $today->format('Y-m-d'),
            'maxDate' => $today->modify('+60 days')->format('Y-m-d'),
            'currentUser' => $this->currentUser,
            'config'      => $this->siteConfig(),
        ]);
    }

    /**
     * AJAX: Lấy lịch trống cho một ngày
     * GET: /calendar/availability?date=2026-11-15&courts=1,2,3
     */
    public function availability()
    {
        $date = $this->request->getGet('date');
        $courtIds = $this->request->getGet('courts');

        if (! is_string($date) || $date === '') {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Vui lòng chọn ngày hợp lệ.']);
        }

        try {
            $data = $this->calendarService->getAvailability(
                $date,
                $courtIds,
                $this->siteConfig()['timezone'] ?? 'Asia/Ho_Chi_Minh'
            );

            return $this->response->setJSON([
                'success'      => true,
                'date'         => $data['date'],
                'day_of_week'  => $data['day_of_week'],
                'is_weekend'   => $data['is_weekend'],
                'availability' => $data['availability'],
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->response->setStatusCode(400)->setJSON(['error' => $e->getMessage()]);
        }
    }

    /**
     * AJAX: Xem giá cho một ô (court_id, slot_id, date)
     */
    public function price()
    {
        $courtId = (int) $this->request->getGet('court_id');
        $slotId = (int) $this->request->getGet('slot_id');
        $date = $this->request->getGet('date');

        if ($courtId <= 0 || $slotId <= 0 || empty($date)) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Missing parameters']);
        }

        $priceData = $this->calendarService->getPrice($courtId, $slotId, $date);

        if (!$priceData) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Price not found']);
        }

        return $this->response->setJSON(['success' => true] + $priceData);
    }
}

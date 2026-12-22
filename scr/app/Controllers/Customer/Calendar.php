<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Libraries\AppClock;
use App\Services\ExpiredBookingService;

/**
 * Customer/Calendar - Lịch trống (Availability Calendar)
 * - Hiển thị lưới sân × khung giờ
 * - 3 trạng thái: trống, đã đặt, giữ chỗ/bảo trì
 * - AJAX: cập nhật không tải lại trang
 * - Tự động dọn đơn hết hạn trước khi hiển thị
 */
class Calendar extends BaseController
{
    protected $courtModel;
    protected $timeSlotModel;
    protected $bookingSlotModel;
    protected $closureModel;
    protected $expiredService;
    protected $priceModel;

    public function __construct()
    {
        $this->courtModel = new \App\Models\CourtModel();
        $this->timeSlotModel = new \App\Models\TimeSlotModel();
        $this->bookingSlotModel = new \App\Models\BookingSlotModel();
        $this->closureModel = new \App\Models\CourtClosureModel();
        $this->expiredService = new ExpiredBookingService();
        $this->priceModel = new \App\Models\PriceRuleModel();
    }

    /**
     * Hiển thị form chọn ngày
     */
    public function index()
    {
        // Khách chưa đăng nhập: chỉ xem được, không đặt
        // Lấy danh sách sân
        $courts = $this->courtModel->active();

        return view('public/calendar', [
            'courts'      => $courts,
            'currentUser' => $this->currentUser,
            'config'      => $this->siteConfig(),
        ]);
    }

    /**
     * AJAX: Lấy lịch trống cho một ngày
     * GET: /calendar/availability?date=2026-11-15&courts=1,2,3 (tùy chọn: lọc sân)
     */
    public function availability()
    {
        // Note: This endpoint can be called via AJAX or regular request
        // Don't strictly require X-Requested-With header
        
        $date = $this->request->getGet('date');
        $courtIds = $this->request->getGet('courts'); // "1,2,3" hoặc null (tất cả)

        // Validate ngày
        if (empty($date) || !$this->isValidDate($date)) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Invalid date']);
        }

        // Validate ngày không quá xa (max 60 ngày tới)
        $bookingDate = new \DateTime($date);
        $today = \DateTime::createFromImmutable(AppClock::now());
        // Set time to start of day for comparison
        $today->setTime(0, 0, 0);
        $bookingDate->setTime(0, 0, 0);
        
        $maxDate = clone $today;
        $maxDate->modify('+60 days');

        if ($bookingDate < $today || $bookingDate > $maxDate) {
            return $this->response->setStatusCode(400)->setJSON([
                'error' => "Date out of range (today: {$today->format('Y-m-d')}, booking: {$bookingDate->format('Y-m-d')}, max: {$maxDate->format('Y-m-d')})"
            ]);
        }

        // Dọn các đơn hết hạn trước khi kiểm tra lịch trống
        $this->expiredService->cleanExpiredBookings();

        // Lấy danh sách sân (lọc nếu có)
        $courts = [];
        if (!empty($courtIds)) {
            $ids = array_map('intval', explode(',', $courtIds));
            $allowed = array_fill_keys($ids, true);
            $courts = array_values(array_filter(
                $this->courtModel->active(),
                static fn (array $court): bool => isset($allowed[(int) $court['id']])
            ));
        } else {
            $courts = $this->courtModel->active();
        }

        // Lấy danh sách khung giờ (chỉ active)
        $timeSlots = $this->timeSlotModel->where('is_active', 1)
                                         ->orderBy('start_time', 'ASC')
                                         ->findAll();

        // Xây dựng ma trận availability
        $availability = [];

        foreach ($courts as $court) {
            // Kiểm tra sân có đóng cửa ngày này không
            $isClosed = $this->closureModel->isClosedOnDate($court['id'], $date);

            if ($isClosed) {
                $availability[$court['id']] = [
                    'court_id'   => $court['id'],
                    'court_name' => $court['name'],
                    'status'     => 'closed', // Sân đóng cửa
                    'slots'      => [],
                ];
                continue;
            }

            // Lấy các khung giờ đã bị chiếm (active)
            $takenSlots = $this->bookingSlotModel->takenSlots($court['id'], $date);
            $takenSlotIds = array_column($takenSlots, 'time_slot_id');

            // Xây dựng danh sách khung giờ với trạng thái
            $slots = [];
            foreach ($timeSlots as $slot) {
                $isTaken = in_array($slot['id'], $takenSlotIds);
                $dayType = in_array((new \DateTimeImmutable($date))->format('l'), ['Saturday', 'Sunday']) ? 'weekend' : 'weekday';
                $basePrice = $this->priceModel->getPrice((int) $court['id'], $slot['category'], $dayType);
                $slots[] = [
                    'slot_id'     => $slot['id'],
                    'start_time'  => $slot['start_time'],
                    'end_time'    => $slot['end_time'],
                    'category'    => $slot['category'],
                    'status'      => $isTaken ? 'booked' : 'available', // available, booked
                    'price'       => $basePrice,
                ];
            }

            $availability[$court['id']] = [
                'court_id'   => $court['id'],
                'court_name' => $court['name'],
                'status'     => 'open', // Sân mở
                'slots'      => $slots,
            ];
        }

        // Ngày trong tuần (để hiển thị trên UI)
        $dayOfWeek = date('l', strtotime($date)); // Monday, Tuesday, ...
        $isDayWeekend = in_array($dayOfWeek, ['Saturday', 'Sunday']);

        return $this->response->setJSON([
            'success'      => true,
            'date'         => $date,
            'day_of_week'  => $dayOfWeek,
            'is_weekend'   => $isDayWeekend,
            'availability' => array_values($availability), // Chuyển thành mảng (không assoc)
        ]);
    }

    /**
     * Helper: Kiểm tra ngày hợp lệ (YYYY-MM-DD)
     */
    private function isValidDate(string $date): bool
    {
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }

    /**
     * AJAX: Xem giá cho một ô (court_id, time_slot_id, date)
     */
    public function price()
    {
        // Note: This endpoint can be called via AJAX or regular request
        // Don't strictly require X-Requested-With header

        $courtId = (int) $this->request->getGet('court_id');
        $slotId = (int) $this->request->getGet('slot_id');
        $date = $this->request->getGet('date');

        // Validate
        if ($courtId <= 0 || $slotId <= 0 || empty($date)) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Missing parameters']);
        }

        // Lấy khung giờ
        $slot = $this->timeSlotModel->find($slotId);
        if (!$slot) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Slot not found']);
        }

        // Lấy giá (dựa vào loại ngày và loại khung giờ)
        $dayOfWeek = date('l', strtotime($date)); // Monday, Tuesday, ...
        $dayType = in_array($dayOfWeek, ['Saturday', 'Sunday']) ? 'weekend' : 'weekday';

        $priceModel = new \App\Models\PriceRuleModel();
        $price = $priceModel->getPrice($courtId, $slot['category'], $dayType);

        if ($price === null) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Price not set']);
        }
        return $this->response->setJSON([
            'success'       => true,
            'court_id'      => $courtId,
            'slot_id'       => $slotId,
            'date'          => $date,
            'price'         => (float) $price,
            'slot_category' => $slot['category'],
            'day_type'      => $dayType,
        ]);
    }
}

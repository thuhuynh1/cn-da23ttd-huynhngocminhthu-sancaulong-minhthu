<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

/**
 * Admin/TodayManager - Lịch hôm nay / ngày chọn
 * - Lưới sân × khung giờ
 * - Nhận sân, kết thúc đơn
 */
class TodayManager extends BaseController
{
    protected $courtModel;
    protected $timeSlotModel;
    protected $bookingSlotModel;
    protected $bookingModel;
    protected $closureModel;
    protected $bookingService;

    public function __construct()
    {
        $this->courtModel = new \App\Models\CourtModel();
        $this->timeSlotModel = new \App\Models\TimeSlotModel();
        $this->bookingSlotModel = new \App\Models\BookingSlotModel();
        $this->bookingModel = new \App\Models\BookingModel();
        $this->closureModel = new \App\Models\CourtClosureModel();
        $this->bookingService = new \App\Services\BookingService();
    }

    /**
     * Hiển thị lịch hôm nay (mặc định) hoặc ngày chọn
     */
    public function index()
    {
        $timezone = new \DateTimeZone(site_config('timezone', 'Asia/Ho_Chi_Minh'));
        $today = new \DateTimeImmutable('today', $timezone);
        $date = $this->request->getGet('date') ?? $today->format('Y-m-d');
        
        // Validate date
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date, $timezone);
        if (! $parsed || $parsed->format('Y-m-d') !== $date) {
            $date = $today->format('Y-m-d');
        }

        (new \App\Services\ExpiredBookingService())->cleanExpiredBookings();
        $schedule = (new \App\Services\ScheduleService())->getDaySchedule($date);

        return view('admin/today', [
            'date'        => $date,
            'schedule'    => $schedule,
            'currentUser' => $this->currentUser,
            'config'      => $this->siteConfig(),
        ]);
    }

    /**
     * Nhận sân (check-in)
     */
    public function checkIn($bookingId)
    {
        try {
            $this->bookingService->checkIn((int) $bookingId);
            $this->logAction('CHECK_IN', 'bookings', (int) $bookingId, 'Nhận sân');
            return redirect()->back()->with('success', 'Đã nhận sân');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Kết thúc đơn (complete)
     */
    public function complete($bookingId)
    {
        try {
            $this->bookingService->completeBooking((int) $bookingId);
            $this->logAction('COMPLETE_BOOKING', 'bookings', (int) $bookingId, 'Kết thúc đơn');
            return redirect()->back()->with('success', 'Kết thúc đơn thành công');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}

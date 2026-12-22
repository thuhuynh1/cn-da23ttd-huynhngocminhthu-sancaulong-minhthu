<?php

namespace App\Services;

use App\Libraries\AppClock;

use App\Models\TimeSlotModel;
use App\Models\BookingSlotModel;
use App\Models\CourtClosureModel;
use App\Models\PriceRuleModel;
use App\Services\ExpiredBookingService;

class CalendarService
{
    protected $timeSlotModel;
    protected $bookingSlotModel;
    protected $closureModel;
    protected $priceModel;
    protected $expiredService;
    protected $scheduleService;

    public function __construct()
    {
        $this->timeSlotModel = new TimeSlotModel();
        $this->bookingSlotModel = new BookingSlotModel();
        $this->closureModel = new CourtClosureModel();
        $this->priceModel = new PriceRuleModel();
        $this->expiredService = new ExpiredBookingService();
        $this->scheduleService = new ScheduleService();
    }

    /**
     * Kiểm tra ngày hợp lệ (YYYY-MM-DD)
     */
    public function isValidDate(string $date): bool
    {
        $d = \DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }

    /**
     * Lấy lịch trống cho một ngày
     */
    public function getAvailability(string $date, ?string $courtIds = null, string $timezone = 'Asia/Ho_Chi_Minh'): array
    {
        // Dọn các đơn hết hạn
        $this->expiredService->cleanExpiredBookings();

        // Validate ngày
        if (!$this->isValidDate($date)) {
            throw new \InvalidArgumentException('Invalid date format');
        }

        // Validate ngày không quá xa
        $dateTimezone = new \DateTimeZone($timezone);
        $bookingDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $date, $dateTimezone);
        $today = AppClock::now()->setTimezone($dateTimezone)->setTime(0, 0);
        $maxDate = $today->modify('+60 days');

        if ($bookingDate === false || $bookingDate < $today || $bookingDate > $maxDate) {
            throw new \InvalidArgumentException('Date out of range');
        }

        $courtIdList = null;
        if ($courtIds !== null && $courtIds !== '') {
            $ids = array_values(array_filter(array_map('intval', explode(',', $courtIds))));
            $courtIdList = array_fill_keys($ids, true);
        }
        $schedule = $this->scheduleService->getDaySchedule($date);
        $availability = [];
        foreach ($schedule as $court) {
            if ($courtIdList !== null && ! isset($courtIdList[(int) $court['court_id']])) {
                continue;
            }
            $slots = [];
            $availableCount = 0;
            foreach ($court['slots'] as $slot) {
                $bookingStatus = $slot['booking']['b_status'] ?? null;
                $status = match (true) {
                    $slot['status'] === 'closed' => 'closed',
                    $bookingStatus !== null && in_array($bookingStatus, ['pending_payment', 'reserved'], true) => 'held',
                    $bookingStatus !== null => 'booked',
                    $slot['status'] === 'past' => 'past',
                    default => 'available',
                };
                if ($status === 'available') {
                    $availableCount++;
                }
                $slot['status'] = $status;
                $slots[] = $slot;
            }
            $availability[] = [
                'court_id' => $court['court_id'],
                'court_name' => $court['court_name'],
                'status' => count(array_filter($slots, static fn (array $slot): bool => $slot['status'] === 'closed')) === count($slots) ? 'closed' : 'open',
                'available_count' => $availableCount,
                'slots' => $slots,
            ];
        }

        $dayOfWeek = (new \DateTimeImmutable($date, new \DateTimeZone($timezone)))->format('l');
        $isDayWeekend = in_array($dayOfWeek, ['Saturday', 'Sunday'], true);

        return [
            'date'         => $date,
            'day_of_week'  => $dayOfWeek,
            'is_weekend'   => $isDayWeekend,
            'availability' => $availability,
        ];
    }

    /**
     * Lấy giá cho một ô booking
     */
    public function getPrice(int $courtId, int $slotId, string $date): ?array
    {
        $slot = $this->timeSlotModel->find($slotId);
        if (!$slot) {
            return null;
        }

        $dayOfWeek = date('l', strtotime($date));
        $dayType = in_array($dayOfWeek, ['Saturday', 'Sunday']) ? 'weekend' : 'weekday';

        $price = $this->priceModel->getPrice($courtId, $slot['category'], $dayType);

        if ($price === null) {
            return null;
        }
        return [
            'court_id'      => $courtId,
            'slot_id'       => $slotId,
            'date'          => $date,
            'price'         => (float) $price,
            'slot_category' => $slot['category'],
            'day_type'      => $dayType,
        ];
    }
}

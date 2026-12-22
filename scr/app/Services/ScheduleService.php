<?php

namespace App\Services;

use App\Libraries\AppClock;

class ScheduleService
{
    protected $db;
    protected $courtModel;
    protected $timeSlotModel;
    protected $closureModel;
    protected $priceModel;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
        $this->courtModel = new \App\Models\CourtModel();
        $this->timeSlotModel = new \App\Models\TimeSlotModel();
        $this->closureModel = new \App\Models\CourtClosureModel();
        $this->priceModel = new \App\Models\PriceRuleModel();
    }

    /**
     * Lấy lịch cho một ngày
     */
    public function getDaySchedule(string $date, ?int $courtId = null): array
    {
        $courts = array_values(array_filter(
            $this->courtModel->active(),
            static fn (array $court): bool => $courtId === null || (int) $court['id'] === $courtId
        ));
        $timeSlots = $this->timeSlotModel->where('is_active', 1)
                                         ->orderBy('start_time', 'ASC')
                                         ->findAll();

        $timezone = new \DateTimeZone(site_config('timezone', 'Asia/Ho_Chi_Minh'));
        $now = AppClock::now()->setTimezone($timezone);
        $today = $now->format('Y-m-d');
        $dayType = (new \DateTimeImmutable($date, $timezone))->format('N') >= 6 ? 'weekend' : 'weekday';

        $bookings = $this->db->table('booking_slots bs')
            ->join('bookings b', 'b.id = bs.booking_id')
            ->join('users u', 'u.id = b.customer_id', 'left')
            ->where('bs.booking_date', $date)
            ->where('bs.status', 'active')
            ->whereIn('b.status', ['pending_payment', 'reserved', 'confirmed', 'completed'])
            ->select('bs.court_id, bs.time_slot_id, b.id as booking_id, b.code, b.status, b.checked_in_at, bs.price_snapshot, u.full_name, u.phone')
            ->get()
            ->getResultArray();

        $bookingMap = [];
        foreach ($bookings as $b) {
            $key = $b['court_id'] . ':' . $b['time_slot_id'];
            $bookingMap[$key] = $b;
        }

        $schedule = [];
        foreach ($courts as $court) {
            $courtRow = [
                'court_id'   => $court['id'],
                'court_name' => $court['name'],
                'slots'      => [],
            ];

            $isClosed = $this->closureModel->isClosedOnDate((int) $court['id'], $date);

            foreach ($timeSlots as $slot) {
                $key = $court['id'] . ':' . $slot['id'];
                $booking = $bookingMap[$key] ?? null;
                $price = $this->priceModel->getPrice((int) $court['id'], $slot['category'], $dayType);
                $isPast = is_slot_past($date, $slot['end_time'], $now);
                $slotStart = new \DateTimeImmutable($date . ' ' . $slot['start_time'], $timezone);
                $slotEnd = new \DateTimeImmutable($date . ' ' . $slot['end_time'], $timezone);
                $isOngoing = $date === $today && $slotStart <= $now && $now < $slotEnd;
                $status = $isClosed ? 'closed' : ($booking ? 'booked' : ($isPast ? 'past' : 'available'));

                $courtRow['slots'][] = [
                    'slot_id'    => $slot['id'],
                    'start_time' => $slot['start_time'],
                    'end_time'   => $slot['end_time'],
                    'category'   => $slot['category'],
                    'price'      => $price === null ? null : (float) $price,
                    'status'     => $status,
                    'is_ongoing' => $status === 'available' && $isOngoing,
                    'booking'    => $booking ? [
                        'booking_id' => $booking['booking_id'],
                        'code'       => $booking['code'],
                        'customer'   => $booking['full_name'],
                        'phone'      => $booking['phone'],
                        'price'      => $booking['price_snapshot'],
                        'b_status'   => $booking['status'],
                        'checked_in' => (bool) $booking['checked_in_at'],
                    ] : null,
                ];
            }

            $schedule[] = $courtRow;
        }

        return $schedule;
    }
}

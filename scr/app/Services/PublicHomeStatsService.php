<?php

namespace App\Services;

use Config\Database;

class PublicHomeStatsService
{
    public function getData(): array
    {
        $db = Database::connect();
        $activeCourts = (int) $db->table('courts')
            ->where('status', 'active')
            ->countAllResults();
        $completedBookings = (int) $db->table('bookings')
            ->where('status', 'completed')
            ->countAllResults();
        $customers = (int) $db->table('users')
            ->where('role', 'customer')
            ->where('is_guest', 0)
            ->countAllResults();
        $activeSlots = (int) $db->table('time_slots')
            ->where('is_active', 1)
            ->countAllResults();

        $courtTypes = ['indoor' => 0, 'outdoor' => 0];
        foreach ($db->table('courts')
            ->select('court_type, COUNT(*) AS total')
            ->where('status', 'active')
            ->groupBy('court_type')
            ->get()
            ->getResultArray() as $row) {
            if (isset($courtTypes[$row['court_type']])) {
                $courtTypes[$row['court_type']] = (int) $row['total'];
            }
        }

        return [
            'counters' => [
                'active_courts' => $activeCourts,
                'completed_bookings' => $completedBookings,
                'customers' => $customers,
                'active_slots' => $activeSlots,
            ],
            'categories' => [
                'indoor' => $courtTypes['indoor'],
                'outdoor' => $courtTypes['outdoor'],
                'peak' => $activeCourts,
            ],
        ];
    }
}

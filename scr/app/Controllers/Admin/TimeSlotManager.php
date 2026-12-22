<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

/**
 * Admin/TimeSlotManager - Quản lý khung giờ
 * - Danh sách khung giờ (06:00 -> 22:00)
 * - Bật/tắt từng khung (is_active toggle)
 * - Hiển thị danh mục (regular/peak)
 */
class TimeSlotManager extends BaseController
{
    protected $slotModel;

    public function __construct()
    {
        $this->slotModel = new \App\Models\TimeSlotModel();
    }

    /**
     * Danh sách khung giờ
     */
    public function index()
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $slots = $this->slotModel->orderBy('start_time', 'ASC')->findAll();

        // Group by category
        $grouped = [
            'regular' => [],
            'peak' => [],
        ];

        foreach ($slots as $slot) {
            $grouped[$slot['category']][] = $slot;
        }

        return view('admin/time_slots/index', [
            'slots'        => $slots,
            'grouped'      => $grouped,
            'currentUser'  => $this->currentUser,
            'configs'      => $this->siteConfig(),
        ]);
    }

    /**
     * Bật/tắt khung giờ
     */
    public function toggle($id)
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $slot = $this->slotModel->find((int) $id);
        if (!$slot) {
            return redirect()->back()->with('error', 'Khung giờ không tồn tại.');
        }

        $newStatus = $slot['is_active'] ? 0 : 1;
        $this->slotModel->update($id, ['is_active' => $newStatus]);

        $action = $newStatus ? 'Bật' : 'Tắt';
        $slotTime = $slot['start_time'] . ' - ' . $slot['end_time'];
        $this->logAction('TOGGLE_TIMESLOT', 'time_slots', (int) $id, "$action khung giờ $slotTime");

        $message = $newStatus ? 'Bật khung giờ thành công!' : 'Tắt khung giờ thành công!';
        return redirect()->back()->with('success', $message);
    }
}

<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\Database\Exceptions\DatabaseException;

/**
 * Admin/ClosureManager - Quản lý ngày đóng cửa / blackout dates
 * - Danh sách ngày đóng cửa theo từng sân
 * - Thêm ngày đóng cửa (khoảng ngày hoặc ngày lẻ)
 * - Xóa ngày đóng cửa
 * - Tìm kiếm theo lý do
 */
class ClosureManager extends BaseController
{
    protected $closureModel;
    protected $courtModel;

    public function __construct()
    {
        $this->closureModel = new \App\Models\CourtClosureModel();
        $this->courtModel = new \App\Models\CourtModel();
    }

    /**
     * Danh sách ngày đóng cửa theo từng sân
     */
    public function index()
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        // Lấy dữ liệu
        $courts = $this->courtModel->listForAdmin();
        $closures = [];

        foreach ($courts as $court) {
            $closures[$court['id']] = $this->closureModel->getClosuresByCourt($court['id']);
        }

        return view('admin/closures/index', [
            'courts'       => $courts,
            'closures'     => $closures,
            'currentUser'  => $this->currentUser,
            'configs'      => $this->siteConfig(),
        ]);
    }

    /**
     * Form thêm ngày đóng cửa
     */
    public function create()
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $courts = $this->courtModel->listForAdmin();

        return view('admin/closures/form', [
            'courts'       => $courts,
            'currentUser'  => $this->currentUser,
            'configs'      => $this->siteConfig(),
        ]);
    }

    /**
     * Lưu ngày đóng cửa
     * POST: {court_id, closure_date_single (or closure_date_start/closure_date_end), reason}
     */
    public function store()
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $courtId = (int) $this->request->getPost('court_id');
        $closureDateSingle = $this->request->getPost('closure_date_single');
        $closureDateStart = $this->request->getPost('closure_date_start');
        $closureDateEnd = $this->request->getPost('closure_date_end');
        $reason = $this->request->getPost('reason');

        // Validate court exists
        $court = $this->courtModel->find($courtId);
        if (! $court || $court['status'] !== 'active') {
            return redirect()->back()->withInput()
                ->with('errors', ['court_id' => 'Vui lòng chọn sân hợp lệ.']);
        }

        $datesToAdd = [];
        $errors = [];

        // Trường hợp 1: Ngày lẻ
        if (!empty($closureDateSingle)) {
            if (! $this->isValidDate($closureDateSingle)) {
                $errors['closure_date_single'] = 'Ngày đóng cửa không hợp lệ.';
            } else {
                $datesToAdd[] = $closureDateSingle;
            }
        }
        // Trường hợp 2: Khoảng ngày
        else if (!empty($closureDateStart) && !empty($closureDateEnd)) {
            if (! $this->isValidDate($closureDateStart)) {
                $errors['closure_date_start'] = 'Ngày bắt đầu không hợp lệ.';
            }
            if (! $this->isValidDate($closureDateEnd)) {
                $errors['closure_date_end'] = 'Ngày kết thúc không hợp lệ.';
            }
            if ($errors === [] && strtotime($closureDateStart) > strtotime($closureDateEnd)) {
                $errors['closure_date_end'] = 'Ngày kết thúc phải bằng hoặc sau ngày bắt đầu.';
            }

            if ($errors === []) {
                $current = new \DateTime($closureDateStart);
                $end = new \DateTime($closureDateEnd);
                while ($current <= $end) {
                    $datesToAdd[] = $current->format('Y-m-d');
                    $current->modify('+1 day');
                }
            }
        } else {
            $errors['closure_date_single'] = 'Vui lòng chọn ngày đóng cửa hoặc nhập đủ khoảng ngày.';
        }

        if (mb_strlen((string) $reason) > 500) {
            $errors['reason'] = 'Lý do không được vượt quá 500 ký tự.';
        }
        if ($errors !== []) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $affectedBookings = [];
        foreach ($datesToAdd as $closureDate) {
            foreach ($this->closureModel->getEffectiveBookingsOnDate($courtId, $closureDate) as $booking) {
                $affectedBookings[$booking['id']] = $booking;
            }
        }

        // Thêm các ngày đóng cửa
        $inserted = $this->closureModel->addClosureDates($courtId, $datesToAdd, $reason ?: null);

        // Log
        $this->logAction('CREATE_CLOSURE', 'court_closures', null,
            "Thêm {$inserted} ngày đóng cửa cho sân #{$courtId}" . ($reason ? " - {$reason}" : ''));

        $message = "Thêm {$inserted} ngày đóng cửa thành công!";
        if ($affectedBookings !== []) {
            $details = array_map(
                static fn (array $booking): string => ($booking['code'] ?? '') . ' - ' . ($booking['full_name'] ?? 'Khách'),
                array_values($affectedBookings)
            );
            $message .= ' Cảnh báo: đã có đơn hiệu lực trong ngày đóng cửa: ' . implode('; ', $details) . '. Không tự hủy đơn.';
        }
        return redirect()->to('admin/closures')->with('success', $message);
    }

    private function isValidDate(string $date): bool
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    /**
     * Xóa một ngày đóng cửa
     */
    public function delete($id)
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $closure = $this->closureModel->find((int) $id);
        if (!$closure) {
            return redirect()->back()->with('error', 'Ngày đóng cửa không tồn tại.');
        }

        try {
            $this->closureModel->delete($id);
        } catch (DatabaseException $exception) {
            return $this->deleteDatabaseFailure(
                $exception,
                'court_closures',
                (int) $id,
                "Lỗi khi xóa ngày đóng cửa {$closure['closure_date']}"
            );
        }

        $this->logAction('DELETE_CLOSURE', 'court_closures', (int) $id,
            "Xóa ngày đóng cửa: {$closure['closure_date']}");

        return redirect()->back()->with('success', 'Xóa ngày đóng cửa thành công!');
    }

    /**
     * Xóa tất cả ngày đóng cửa của một sân
     */
    public function deleteAll($courtId)
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $court = $this->courtModel->find((int) $courtId);
        if (!$court) {
            return redirect()->back()->with('error', 'Sân không tồn tại.');
        }

        $closures = $this->closureModel->getClosuresByCourt((int) $courtId);
        $count = count($closures);

        if ($count > 0) {
            try {
                $this->closureModel->where('court_id', (int) $courtId)->delete();
            } catch (DatabaseException $exception) {
                return $this->deleteDatabaseFailure(
                    $exception,
                    'court_closures',
                    null,
                    "Lỗi khi xóa ngày đóng cửa của sân #{$courtId}"
                );
            }
            $this->logAction('DELETE_CLOSURE_BULK', 'court_closures', null,
                "Xóa tất cả ({$count}) ngày đóng cửa của sân #{$courtId}");
        }

        return redirect()->back()->with('success', "Xóa {$count} ngày đóng cửa thành công!");
    }
}

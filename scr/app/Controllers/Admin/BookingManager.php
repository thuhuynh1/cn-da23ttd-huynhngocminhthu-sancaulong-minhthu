<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

/**
 * Admin/BookingManager - Quản lý đơn đặt sân
 * - Danh sách đơn với tìm kiếm, lọc, phân trang
 * - Chi tiết đơn
 * - Chuyển trạng thái (dùng Service)
 * - Hủy đơn
 */
class BookingManager extends BaseController
{
    protected $bookingModel;
    protected $bookingSlotModel;
    protected $bookingService;

    public function __construct()
    {
        $this->bookingModel = new \App\Models\BookingModel();
        $this->bookingSlotModel = new \App\Models\BookingSlotModel();
        $this->bookingService = new \App\Services\BookingService();
    }

    /**
     * Danh sách đơn
     */
    public function index()
    {
        $search = trim($this->request->getGet('q') ?? '');
        $status = $this->request->getGet('status') ?? '';
        $paymentStatus = $this->request->getGet('payment_status') ?? '';
        $dateFrom = $this->request->getGet('date_from') ?? '';
        $dateTo = $this->request->getGet('date_to') ?? '';
        $transferReported = $this->request->getGet('transfer_reported') === '1' ? '1' : '';
        $page = max(1, (int) ($this->request->getGet('page') ?? 1));
        $result = $this->bookingService->search([
            'q'              => $search,
            'status'         => $status,
            'payment_status' => $paymentStatus,
            'date_from'      => $dateFrom,
            'date_to'        => $dateTo,
            'transfer_reported' => $transferReported,
            'page'           => $page,
        ]);

        return view('admin/bookings/index', [
            'bookings'      => $result['bookings'],
            'total'         => $result['total'],
            'search'        => $search,
            'status'        => $status,
            'paymentStatus' => $paymentStatus,
            'dateFrom'      => $dateFrom,
            'dateTo'        => $dateTo,
            'transferReported' => $transferReported,
            'page'          => $result['page'],
            'totalPages'    => $result['totalPages'],
            'currentUser'   => $this->currentUser,
            'config'        => $this->siteConfig(),
        ]);
    }

    /**
     * Chi tiết đơn
     */
    public function detail($bookingId)
    {
        $booking = $this->bookingModel->find($bookingId);
        if (!$booking) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Đơn không tồn tại');
        }

        $details = $this->bookingService->getBookingDetails($booking);
        $paymentSummary = $this->bookingService->getPaymentSummary($booking);
        $paymentService = new \App\Services\PaymentService();
        $qrAmount = $paymentService->getDefaultQrAmount($booking);
        $config = $this->siteConfig();
        $bankConfigured = $paymentService->isBankConfigured($config);
        $qrPayload = $qrAmount === null || ! $bankConfigured ? null : (new \App\Services\VietQrService())->buildPayload(
            (string) ($config['bank_id'] ?? ''),
            (string) ($config['bank_account_no'] ?? ''),
            $qrAmount,
            (string) $booking['code']
        );
        $canManageServices = in_array($booking['status'], ['confirmed'], true)
            || ! empty($booking['checked_in_at']);
        $canCancel = in_array($booking['status'], ['pending_payment', 'reserved', 'confirmed'], true);
        $refundService = new \App\Services\RefundService();
        $refundPreview = $canCancel ? $refundService->previewCancellation((int) $bookingId) : null;
        $releasePreviewBySlot = [];
        if ($canCancel && count(array_filter($details['slots'], static fn (array $slot): bool => $slot['status'] === 'active')) > 1) {
            foreach ($details['slots'] as $slot) {
                if ($slot['status'] !== 'active') {
                    continue;
                }
                try {
                    $preview = $refundService->previewRelease((int) $bookingId, (int) $slot['id']);
                    $releasePreviewBySlot[(int) $slot['id']] = $preview['slot_lines'][0] + $preview;
                } catch (\DomainException $exception) {
                    log_message('debug', 'Slot release preview unavailable: {reason}', ['reason' => $exception->getMessage()]);
                }
            }
        }

        return view('admin/bookings/detail', [
            'booking'       => $booking,
            'bookingNotice' => \App\Libraries\BookingNoticeHelper::notice($booking, null, $details['slots'], $paymentSummary),
            'customer'      => $details['customer'],
            'slots'         => $details['slots'],
            'services'      => $details['services'],
            'payments'      => $details['payments'],
            'refunds'       => $details['refunds'],
            'cancellations' => $details['cancellations'],
            'actionLogs'    => $details['actionLogs'],
            'availableServices' => $details['availableServices'],
            'paymentSummary' => $paymentSummary,
            'qrPayload'     => $qrPayload,
            'qrAmount'      => $qrAmount,
            'bankConfigured' => $bankConfigured,
            'canManageServices' => $canManageServices && ! in_array($booking['status'], ['completed', 'cancelled', 'expired'], true),
            'canCancel'     => $canCancel,
            'refundPreview' => $refundPreview,
            'releasePreviewBySlot' => $releasePreviewBySlot,
            'depositRequired' => $this->bookingService->getDepositRequired($booking),
            'currentUser'   => $this->currentUser,
            'config'        => $config,
        ]);
    }

    public function confirm($bookingId)
    {
        try {
            $this->bookingService->confirmBooking((int) $bookingId);
            $this->logAction('CONFIRM_BOOKING', 'bookings', (int) $bookingId, 'Xác nhận đơn');
            return redirect()->back()->with('success', 'Xác nhận đơn thành công');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function checkIn($bookingId)
    {
        try {
            $this->bookingService->checkIn((int) $bookingId);
            $this->logAction('CHECK_IN_BOOKING', 'bookings', (int) $bookingId, 'Nhận sân');
            return redirect()->back()->with('success', 'Đã nhận sân');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function complete($bookingId)
    {
        try {
            $this->bookingService->completeBooking((int) $bookingId);
            $this->logAction('COMPLETE_BOOKING', 'bookings', (int) $bookingId, 'Kết thúc đơn');
            return redirect()->back()->with('success', 'Đã kết thúc đơn');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Form đặt hộ
     */
    public function createForm()
    {
        $courts = (new \App\Models\CourtModel())->active();
        $timeSlots = (new \App\Models\TimeSlotModel())
            ->where('is_active', 1)
            ->orderBy('start_time', 'ASC')
            ->findAll();

        return view('admin/bookings/create', [
            'courts'      => $courts,
            'timeSlots'   => $timeSlots,
            'selectedCourt' => (int) $this->request->getGet('court_id'),
            'selectedSlot' => (int) $this->request->getGet('slot_id'),
            'selectedDate' => (string) $this->request->getGet('date'),
            'currentUser' => $this->currentUser,
            'config'      => $this->siteConfig(),
        ]);
    }

    public function availability()
    {
        $courtId = (int) $this->request->getGet('court_id');
        $date = (string) $this->request->getGet('date');
        if ($courtId <= 0 || ! $this->isValidDate($date)) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Vui lòng chọn sân và ngày hợp lệ.']);
        }

        $schedule = (new \App\Services\ScheduleService())->getDaySchedule($date, $courtId);
        return $this->response->setJSON([
            'success' => true,
            'court' => $schedule[0] ?? null,
        ]);
    }

    public function searchCustomers()
    {
        return $this->response->setJSON([
            'customers' => $this->bookingService->searchCustomers((string) $this->request->getGet('q')),
        ]);
    }

    /**
     * Lưu đơn đặt hộ (dùng lại logic đặt sân khách hàng)
     */
    public function store()
    {
        $customerId = (int) $this->request->getPost('customer_id');
        $fullName = trim((string) $this->request->getPost('full_name'));
        $phone = trim((string) $this->request->getPost('phone'));
        $slotsJson = (string) $this->request->getPost('slots');
        $source = $this->request->getPost('source') ?? 'counter';
        $note = trim($this->request->getPost('note') ?? '');

        $slots = json_decode($slotsJson, true);
        $errors = [];
        if (! is_array($slots) || $slots === []) {
            $errors['slots'] = 'Vui lòng chọn ít nhất một khung giờ còn trống.';
        }
        if ($customerId <= 0) {
            if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 150) {
                $errors['full_name'] = 'Họ và tên phải từ 2 đến 150 ký tự.';
            }
            if (! preg_match('/^0\d{9}$/', $phone)) {
                $errors['phone'] = 'Số điện thoại phải bắt đầu bằng 0 và gồm 10 chữ số.';
            }
        }
        if (! in_array($source, ['counter', 'phone'], true)) {
            $errors['source'] = 'Vui lòng chọn nguồn đặt hợp lệ.';
        }
        if (mb_strlen($note) > 500) {
            $errors['note'] = 'Ghi chú không được vượt quá 500 ký tự.';
        }
        if ($errors !== []) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        try {
            $options = [
                'source'   => $source,
                'staff_id' => $this->currentUser['id'],
                'note'     => $note,
            ];
            if ($customerId > 0) {
                $bookingId = $this->bookingService->createBooking($customerId, $slots, $options);
            } else {
                $bookingId = $this->bookingService->createGuestBooking($fullName, $phone, $slots, $options);
            }

            $this->logAction('CREATE_BOOKING', 'bookings', $bookingId, 'Nhân viên tạo đơn đặt hộ');
            return redirect()->to(site_url("admin/bookings/$bookingId"))->with('success', 'Đặt sân thành công');
        } catch (\App\Exceptions\BookingConflictException $e) {
            return redirect()->back()->withInput()->with('error', 'Khung giờ vừa có người đặt, vui lòng chọn lại');
        } catch (\DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            log_message('error', 'Staff booking creation failed: ' . $e->getMessage());
            return redirect()->back()->withInput()->with('error', 'Không thể tạo đơn lúc này. Vui lòng kiểm tra dữ liệu và thử lại.');
        }
    }

    private function isValidDate(string $date): bool
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    public function cancel($bookingId)
    {
        $booking = $this->bookingModel->find($bookingId);
        if (!$booking) {
            return redirect()->back()->with('error', 'Đơn không tồn tại');
        }

        $reason = trim($this->request->getPost('reason') ?? '');
        if (empty($reason)) {
            return redirect()->back()->with('error', 'Vui lòng nhập lý do hủy');
        }

        try {
            $refund = $this->bookingService->cancelBooking(
                (int) $bookingId,
                $reason,
                (int) $this->currentUser['id'],
                'staff',
                []
            );
            $this->logAction(
                'CANCEL_BOOKING',
                'bookings',
                (int) $bookingId,
                'Hủy đơn, hoàn ' . $refund . ' VND'
            );
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Hủy đơn thành công. Số tiền hoàn: ' . number_format($refund, 0, ',', '.') . ' đ');
    }

    public function releaseSlots($bookingId)
    {
        $slotIds = $this->request->getPost('slot_ids');
        $percents = $this->request->getPost('release_percent');
        $reasons = $this->request->getPost('override_reason');
        if (! is_array($slotIds) || ! is_array($percents ?? []) || ! is_array($reasons ?? [])) {
            return redirect()->back()->withInput()->with('error', 'Dữ liệu trả ô không hợp lệ.');
        }
        $percents = is_array($percents) ? $percents : [];
        $reasons = is_array($reasons) ? $reasons : [];

        $venueFault = $this->request->getPost('venue_fault') === '1';
        $defaultZero = $this->request->getPost('default_zero') === '1';
        try {
            $result = (new \App\Services\RefundService())->releaseSlots(
                (int) $bookingId,
                $slotIds,
                (int) $this->currentUser['id'],
                [
                    'reason' => trim((string) $this->request->getPost('reason')),
                    'overrides' => $percents + ['reasons' => $reasons],
                    'venue_fault' => $venueFault,
                    'venue_fault_reason' => (string) $this->request->getPost('venue_fault_reason'),
                    'refund_method' => $this->request->getPost('refund_method'),
                    'default_zero' => $defaultZero,
                ]
            );
            $released = array_map(
                static fn (array $line): string => '#' . $line['id'] . ' ' . $line['percent'] . '%',
                $result['slot_lines']
            );
            $this->logAction(
                'RELEASE_BOOKING_SLOT',
                'bookings',
                (int) $bookingId,
                'Trả ô ' . implode(', ', $released)
                    . '; lý do: ' . mb_substr(trim((string) $this->request->getPost('reason')), 0, 200)
                    . '; hoàn ' . (int) $result['cash_refund'] . ' VND'
            );
            return redirect()->back()->with(
                'success',
                'Đã trả ô. Hoàn tiền mặt: ' . number_format((float) $result['cash_refund'], 0, ',', '.')
                    . ' đ; tổng đơn mới: ' . number_format((float) $result['new_total'], 0, ',', '.') . ' đ.'
            );
        } catch (\DomainException $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        } catch (\Throwable $exception) {
            log_message('error', 'Slot release failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'Không thể trả ô lúc này.');
        }
    }

    public function restore($bookingId)
    {
        $reason = trim((string) $this->request->getPost('reason'));
        if ($reason === '') {
            return redirect()->back()->with('error', 'Vui lòng nhập lý do khôi phục đơn.');
        }

        try {
            $restored = $this->bookingService->restoreExpiredBooking((int) $bookingId);
            $this->logAction(
                'RESTORE_EXPIRED_BOOKING',
                'bookings',
                (int) $bookingId,
                'Khôi phục đơn ' . $restored['code'] . '. Lý do: ' . mb_substr($reason, 0, 500)
            );
            try {
                (new \App\Services\NotificationService())->create(
                    (int) $restored['customer_id'],
                    'booking_restored',
                    'Đơn đặt sân đã được khôi phục',
                    'Đơn của bạn đã được khôi phục, vui lòng hoàn tất thanh toán.',
                    '/booking/detail/' . rawurlencode($restored['code'])
                );
            } catch (\Throwable $notificationError) {
                log_message('error', 'Restore booking notification failed: {message}', [
                    'message' => $notificationError->getMessage(),
                ]);
                return redirect()->back()->with(
                    'warning',
                    'Đơn đã được khôi phục nhưng chưa gửi được thông báo cho khách.'
                );
            }
            return redirect()->back()->with('success', 'Đã khôi phục đơn; hạn giữ chỗ đến ' . format_datetime_vi($restored['hold_expires_at']) . '.');
        } catch (\Throwable $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }
    }
}

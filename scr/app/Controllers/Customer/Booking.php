<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Services\ExpiredBookingService;
use App\Services\BookingService;

/**
 * Customer/Booking - Quản lý đặt sân của khách hàng
 * - Xác nhận đặt sân (trong giao dịch, chống trùng)
 * - Xem lịch sử đơn
 * - Hủy đơn (khi còn trước hạn tối thiểu)
 * - Kiểm tra quyền sở hữu ở server-side
 */
class Booking extends BaseController
{
    protected $bookingModel;
    protected $bookingSlotModel;
    protected $courtModel;
    protected $timeSlotModel;
    protected $priceModel;
    protected $expiredService;
    protected $bookingService;

    public function __construct()
    {
        $this->bookingModel = new \App\Models\BookingModel();
        $this->bookingSlotModel = new \App\Models\BookingSlotModel();
        $this->courtModel = new \App\Models\CourtModel();
        $this->timeSlotModel = new \App\Models\TimeSlotModel();
        $this->priceModel = new \App\Models\PriceRuleModel();
        $this->expiredService = new ExpiredBookingService();
        $this->bookingService = new BookingService();
    }

    /**
     * Xác nhận đặt sân
     * POST: {slots: [{court_id, slot_id, date}, ...], note: "..."}
     * 
     * Tạo đơn trong MỘT giao dịch. Dùng UNIQUE constraint để chống trùng.
     */
    public function create()
    {
        $redirect = $this->requireLogin();
        if ($redirect !== null) {
            return $redirect;
        }

        $slotsJson = $this->request->getPost('slots');
        $note = trim($this->request->getPost('note') ?? '');

        if (empty($slotsJson)) {
            return $this->bookingJsonError(422, 'invalid', 'Không có khung giờ được chọn.');
        }

        $slots = json_decode($slotsJson, true);
        if (! is_array($slots) || $slots === []) {
            return $this->bookingJsonError(422, 'invalid', 'Dữ liệu khung giờ không hợp lệ.');
        }

        $this->expiredService->cleanExpiredBookings();

        try {
            $bookingId = $this->bookingService->createBooking(
                (int) $this->currentUser['id'],
                $slots,
                ['source' => 'online', 'note' => $note]
            );
            $booking = $this->bookingModel->find($bookingId);
            $this->logAction('CREATE_BOOKING', 'bookings', $bookingId, "Đặt sân: {$booking['code']}");

            return $this->response->setJSON([
                'success'     => true,
                'message'     => 'Đặt sân thành công!',
                'booking_id'  => $bookingId,
                'booking_code' => $booking['code'],
                'redirect_url' => site_url("booking/history"),
            ]);
        } catch (\App\Exceptions\BookingConflictException $e) {
            return $this->bookingJsonError(409, 'slot_taken', $e->getMessage());
        } catch (\DomainException $e) {
            $message = $e->getMessage();
            if (str_contains($message, 'Tài khoản tạm thời bị khóa đặt sân')) {
                return $this->bookingJsonError(423, 'blocked', $message);
            }
            return $this->bookingJsonError(422, 'limit', $message);
        } catch (\Throwable $e) {
            log_message('error', 'Booking creation failed: ' . $e->getMessage());
            return $this->bookingJsonError(422, 'invalid', 'Không thể tạo đơn lúc này.');
        }
    }

    private function bookingJsonError(int $status, string $code, string $message)
    {
        return $this->response->setStatusCode($status)->setJSON([
            'success' => false,
            'code' => $code,
            'message' => $message,
            'csrf_token' => csrf_hash(),
        ]);
    }

    public function holdPreview()
    {
        $redirect = $this->requireLogin();
        if ($redirect !== null) {
            return $redirect;
        }

        $slots = json_decode((string) $this->request->getPost('slots'), true);
        if (! is_array($slots) || $slots === []) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Dữ liệu khung giờ không hợp lệ']);
        }

        $customer = (new \App\Models\UserModel())->find((int) $this->currentUser['id']);
        $policySlots = [];
        $timeSlotModel = new \App\Models\TimeSlotModel();
        foreach ($slots as $slot) {
            $timeSlot = $timeSlotModel->find((int) ($slot['slot_id'] ?? 0));
            if (! $timeSlot) {
                continue;
            }
            $timezone = new \DateTimeZone((string) site_config('timezone', 'Asia/Ho_Chi_Minh'));
            $date = (string) ($slot['date'] ?? '');
            $policySlots[] = [
                'court_id' => (int) ($slot['court_id'] ?? 0),
                'start_at' => new \DateTimeImmutable($date . ' ' . $timeSlot['start_time'], $timezone),
                'end_at' => new \DateTimeImmutable($date . ' ' . $timeSlot['end_time'], $timezone),
            ];
        }

        try {
            $holdUntil = \App\Libraries\HoldPolicy::holdUntil($customer, $policySlots, \App\Libraries\AppClock::now());
            return $this->response->setJSON(['success' => true, 'hold_until' => $holdUntil->format('Y-m-d H:i:s')]);
        } catch (\DomainException $exception) {
            return $this->response->setStatusCode(400)->setJSON(['error' => $exception->getMessage()]);
        }
    }

    /**
     * Xem lịch sử đặt sân
     */
    public function history()
    {
        // Yêu cầu đăng nhập
        $redirect = $this->requireLogin();
        if ($redirect !== null) {
            return $redirect;
        }

        // Dọn các đơn hết hạn
        $this->expiredService->cleanExpiredBookings();

        // Lấy tất cả đơn của khách (mới nhất trước)
        $bookings = $this->bookingModel->historyOf($this->currentUser['id']);

        return view('customer/booking_history', [
            'bookings'    => $bookings,
            'currentUser' => $this->currentUser,
            'config'      => $this->siteConfig(),
        ]);
    }

    /**
     * Xem chi tiết đơn
     */
    public function detail($code)
    {
        // Yêu cầu đăng nhập
        $redirect = $this->requireLogin();
        if ($redirect !== null) {
            return $redirect;
        }

        // Lấy đơn
        $booking = $this->bookingModel->where('code', $code)->first();

        if (!$booking) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Đơn không tồn tại');
        }

        // Kiểm tra quyền sở hữu (SERVER-SIDE)
        if ((int) $booking['customer_id'] !== (int) $this->currentUser['id']) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Bạn không có quyền xem đơn này');
        }

        // Lấy chi tiết khung giờ
        $slots = $this->bookingSlotModel->where('booking_id', $booking['id'])
                                         ->findAll();

        // Lấy thông tin sân + khung giờ
        $slotDetails = [];
        foreach ($slots as $slot) {
            $court = $this->courtModel->find($slot['court_id']);
            $timeSlot = $this->timeSlotModel->find($slot['time_slot_id']);

            $slotDetails[] = [
                'id'            => $slot['id'],
                'court_name'    => $court['name'] ?? 'N/A',
                'date'          => $slot['booking_date'],
                'start_time'    => $timeSlot['start_time'] ?? 'N/A',
                'end_time'      => $timeSlot['end_time'] ?? 'N/A',
                'price'         => $slot['price_snapshot'],
                'status'        => $slot['status'],
                'retained_amount' => $slot['retained_amount'] ?? 0,
            ];
        }

        $paymentSummary = $this->bookingService->getPaymentSummary($booking);
        $notice = \App\Libraries\BookingNoticeHelper::notice($booking, null, $slotDetails, $paymentSummary);
        $refundPreview = in_array($booking['status'], ['pending_payment', 'reserved', 'confirmed'], true)
            ? (new \App\Services\RefundService())->previewCancellation((int) $booking['id'])
            : null;
        $canCancel = in_array($booking['status'], ['pending_payment', 'reserved'], true)
            ? $notice !== null && ! empty($notice['hold_expires_at'])
                && $notice['hold_expires_at'] > \App\Libraries\AppClock::now()->getTimestamp()
            : ($booking['status'] === 'confirmed' && ! empty($notice['can_cancel']));
        $paymentService = new \App\Services\PaymentService();
        $config = $this->siteConfig();
        $bankConfigured = $paymentService->isBankConfigured($config);
        $qrCards = [];
        if ($bankConfigured && $paymentSummary['remaining'] > 0 && ! in_array($booking['status'], ['cancelled', 'expired'], true)) {
            $qrService = new \App\Services\VietQrService();
            $content = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', (string) $booking['code']));
            if ($paymentSummary['paid'] <= 0) {
                $depositAmount = $paymentService->getDefaultQrAmount($booking);
                if ($depositAmount === null) {
                    throw new \LogicException('Không xác định được số tiền đặt cọc cho mã QR.');
                }
                $qrCards[] = [
                    'title' => 'Đặt cọc',
                    'amount' => $depositAmount,
                    'payload' => $qrService->buildPayload(
                        (string) ($config['bank_id'] ?? ''),
                        (string) ($config['bank_account_no'] ?? ''),
                        $depositAmount,
                        $content
                    ),
                ];
                $qrCards[] = [
                    'title' => 'Thanh toán đủ',
                    'amount' => (int) round($paymentSummary['remaining']),
                    'payload' => $qrService->buildPayload(
                        (string) ($config['bank_id'] ?? ''),
                        (string) ($config['bank_account_no'] ?? ''),
                        (int) round($paymentSummary['remaining']),
                        $content
                    ),
                ];
            } else {
                $remainingAmount = (int) round($paymentSummary['remaining']);
                $qrCards[] = [
                    'title' => 'Phần còn lại',
                    'amount' => $remainingAmount,
                    'payload' => $qrService->buildPayload(
                        (string) ($config['bank_id'] ?? ''),
                        (string) ($config['bank_account_no'] ?? ''),
                        $remainingAmount,
                        $content
                    ),
                ];
            }
        }
        return view('customer/booking_detail', [
            'booking'      => $booking,
            'slots'        => $slotDetails,
            'canCancel'    => $canCancel,
            'bookingNotice' => $notice,
            'refundPreview' => $refundPreview,
            'paymentSummary' => $paymentSummary,
            'qrCards'      => $qrCards,
            'bankConfigured' => $bankConfigured,
            'currentUser'  => $this->currentUser,
            'config'       => $config,
        ]);
    }

    public function detailById($bookingId)
    {
        $redirect = $this->requireLogin();
        if ($redirect !== null) {
            return $redirect;
        }

        $booking = $this->bookingModel->findOwnedById((int) $bookingId, (int) $this->currentUser['id']);
        if (! $booking) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Đơn không tồn tại');
        }

        return $this->detail($booking['code']);
    }

    public function reportTransfer($bookingId)
    {
        $redirect = $this->requireLogin();
        if ($redirect !== null) {
            return $redirect;
        }

        try {
            $reference = $this->request->getPost('transfer_ref');
            if ($reference !== null && ! is_string($reference)) {
                return redirect()->back()->with('error', 'Mã giao dịch không hợp lệ.');
            }
            $result = $this->bookingService->reportTransfer(
                (int) $bookingId,
                (int) $this->currentUser['id'],
                $reference ?? ''
            );
            $this->logAction('REPORT_TRANSFER', 'bookings', (int) $bookingId, 'Khách báo đã chuyển khoản: ' . $result['code']);

            return redirect()->to(site_url('booking/detail/' . rawurlencode($result['code'])))
                ->with('success', 'Đã ghi nhận thông tin báo chuyển khoản.');
        } catch (\DomainException $exception) {
            if ($exception->getMessage() === 'Đơn không tồn tại.') {
                return $this->response->setStatusCode(404)->setBody('Đơn không tồn tại.');
            }

            return redirect()->back()->with('error', $exception->getMessage());
        } catch (\Throwable $exception) {
            log_message('error', 'Transfer report failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->back()->with('error', 'Không thể gửi thông tin chuyển khoản lúc này.');
        }
    }

    /**
     * Hủy đơn
     */
    public function cancel($code)
    {
        // Yêu cầu đăng nhập
        $redirect = $this->requireLogin();
        if ($redirect !== null) {
            return $redirect;
        }

        // Lấy đơn
        $booking = $this->bookingModel->where('code', $code)->first();

        if (!$booking) {
            return redirect()->back()->with('error', 'Đơn không tồn tại');
        }

        // Kiểm tra quyền sở hữu (SERVER-SIDE)
        if ((int) $booking['customer_id'] !== (int) $this->currentUser['id']) {
            return redirect()->back()->with('error', 'Bạn không có quyền hủy đơn này');
        }

        if (! in_array($booking['status'], ['pending_payment', 'reserved', 'confirmed'], true)) {
            return redirect()->back()->with('error', 'Không thể hủy đơn ở trạng thái này');
        }

        if ($booking['status'] === 'confirmed') {
            $slots = \Config\Database::connect()->table('booking_slots')
                ->select('booking_slots.booking_date, booking_slots.status, time_slots.start_time')
                ->join('time_slots', 'time_slots.id = booking_slots.time_slot_id')
                ->where('booking_slots.booking_id', (int) $booking['id'])
                ->get()
                ->getResultArray();
            $cancelBefore = \App\Libraries\BookingNoticeHelper::cancellationDeadline($slots);
            if ($cancelBefore === null || $cancelBefore <= \App\Libraries\AppClock::now()) {
                return redirect()->back()->with('error', 'Đã quá hạn hủy. Vui lòng liên hệ sân để được hỗ trợ.');
            }
        }

        $cancellationReason = trim($this->request->getPost('reason') ?? '');

        try {
            $refundAmount = $this->bookingService->cancelBooking(
                (int) $booking['id'],
                $cancellationReason,
                (int) $this->currentUser['id'],
                'customer'
            );
            $this->logAction('CANCEL_BOOKING', 'bookings', $booking['id'], "Hủy đơn: {$code}");

            return redirect()->to('booking/history')->with(
                'success',
                'Hủy đơn thành công. Số tiền hoàn: ' . number_format($refundAmount, 0, ',', '.') . ' đ'
            );

        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Lỗi: ' . $e->getMessage());
        }
    }

}

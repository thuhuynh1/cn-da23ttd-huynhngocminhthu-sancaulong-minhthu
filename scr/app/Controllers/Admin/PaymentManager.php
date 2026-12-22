<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

/**
 * Admin/PaymentManager - Xử lý thanh toán
 */
class PaymentManager extends BaseController
{
    protected $paymentService;
    protected $bookingService;

    public function __construct()
    {
        $this->paymentService = new \App\Services\PaymentService();
        $this->bookingService = new \App\Services\BookingService();
    }

    /**
     * Danh sách đơn và tình trạng thu tiền.
     */
    public function index()
    {
        $search = trim((string) $this->request->getGet('q'));
        $paymentStatus = (string) $this->request->getGet('payment_status');
        $transferReported = $this->request->getGet('transfer_reported') === '1' ? '1' : '';
        $page = max(1, (int) ($this->request->getGet('page') ?? 1));
        $result = $this->bookingService->search([
            'q'              => $search,
            'payment_status' => $paymentStatus,
            'transfer_reported' => $transferReported,
            'page'           => $page,
        ]);

        return view('admin/payments/index', [
            'bookings'      => $result['bookings'],
            'total'         => $result['total'],
            'search'        => $search,
            'paymentStatus' => $paymentStatus,
            'transferReported' => $transferReported,
            'page'          => $result['page'],
            'totalPages'    => $result['totalPages'],
            'currentUser'   => $this->currentUser,
            'config'        => $this->siteConfig(),
        ]);
    }

    /**
     * Form thanh toán
     */
    public function payment($bookingId)
    {
        $booking = $this->bookingService->findById((int) $bookingId);
        if (!$booking) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Đơn không tồn tại');
        }

        $summary = $this->bookingService->getPaymentSummary($booking);
        $paid = $summary['paid'];
        $remaining = $summary['remaining'];
        $depositRequired = $this->paymentService->calculateDepositAmount((float) $booking['total_amount'], $booking);
        $qrAmount = $this->paymentService->getDefaultQrAmount($booking);
        $config = $this->siteConfig();
        $bankConfigured = $this->paymentService->isBankConfigured($config);
        $qrPayload = null;
        if ($qrAmount !== null && $bankConfigured) {
            $qrPayload = (new \App\Services\VietQrService())->buildPayload(
                (string) ($config['bank_id'] ?? ''),
                (string) ($config['bank_account_no'] ?? ''),
                $qrAmount,
                (string) $booking['code']
            );
        }
        $bookingDetails = $this->bookingService->getBookingDetails($booking);

        return view('admin/payments/payment', [
            'booking'          => $booking,
            'customer'         => $bookingDetails['customer'],
            'paid'             => $paid,
            'remaining'        => $remaining,
            'paymentSummary'   => $summary,
            'qrPayload'        => $qrPayload,
            'qrAmount'         => $qrAmount,
            'depositRequired'  => $depositRequired,
            'currentUser'      => $this->currentUser,
            'config'           => $config,
            'bankConfigured'   => $bankConfigured,
            'transferReport'   => [
                'reported_at' => $booking['transfer_reported_at'] ?? null,
                'reference' => $booking['transfer_ref'] ?? null,
            ],
        ]);
    }

    public function qr($bookingId)
    {
        $booking = $this->bookingService->findById((int) $bookingId);
        if (! $booking) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Đơn không tồn tại.']);
        }

        $config = $this->siteConfig();
        if (! $this->paymentService->isBankConfigured($config)) {
            return $this->response->setStatusCode(409)->setJSON(['error' => 'Chưa cấu hình tài khoản nhận tiền']);
        }

        $remaining = (int) round($this->bookingService->getPaymentSummary($booking)['remaining']);
        $rawAmount = $this->request->getGet('amount');
        if (! is_string($rawAmount) || ! preg_match('/^\d+$/', $rawAmount)) {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'Số tiền phải là số nguyên dương hợp lệ.']);
        }

        $amount = filter_var($rawAmount, FILTER_VALIDATE_INT);
        if ($amount === false || $amount < 1 || $amount > $remaining || $amount > 9999999999) {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'Số tiền phải từ 1 đến số còn phải thu của đơn.']);
        }

        $content = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', (string) $booking['code']));
        $payload = (new \App\Services\VietQrService())->buildPayload(
            (string) ($config['bank_id'] ?? ''),
            (string) ($config['bank_account_no'] ?? ''),
            $amount,
            $content
        );

        return $this->response->setJSON([
            'payload' => $payload,
            'amount' => $amount,
            'content' => $content,
        ]);
    }

    /**
     * Lưu thanh toán
     */
    public function save()
    {
        $bookingId = (int) $this->request->getPost('booking_id');
        $method = $this->request->getPost('method'); // cash, transfer
        $amount = (float) $this->request->getPost('amount');
        $referenceCode = trim($this->request->getPost('reference_code') ?? '');
        $paymentType = $this->request->getPost('payment_type') ?? 'payment';

        if ($bookingId <= 0 || empty($method) || $amount <= 0) {
            return redirect()->back()->with('error', 'Dữ liệu không hợp lệ');
        }

        try {
            $this->paymentService->recordPayment(
                $bookingId,
                $method,
                $amount,
                (int) $this->currentUser['id'],
                $referenceCode,
                $paymentType
            );
            $this->logAction('RECORD_PAYMENT', 'bookings', $bookingId, "Ghi nhận thanh toán $method: $amount VND");
            return redirect()->to(site_url("admin/bookings/$bookingId"))->with('success', 'Ghi nhận thanh toán thành công');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Hoàn tiền
     */
    public function refund()
    {
        $bookingId = (int) $this->request->getPost('booking_id');
        $refundAmount = (float) $this->request->getPost('refund_amount');

        if ($bookingId <= 0 || $refundAmount <= 0) {
            return redirect()->back()->with('error', 'Dữ liệu không hợp lệ');
        }

        // Chỉ admin được hoàn ngoài chính sách
        if ($this->currentUser['role'] !== 'admin') {
            return $this->response->setStatusCode(403)->setBody(view('errors/html/error_403', [
                'configs' => $this->siteConfig(),
            ]));
        }

        try {
            $this->paymentService->processRefund($bookingId, $refundAmount, $this->currentUser['id']);
            $this->logAction('REFUND_PAYMENT', 'bookings', $bookingId, "Hoàn tiền: $refundAmount VND");
            return redirect()->to(site_url("admin/bookings/$bookingId"))->with('success', 'Hoàn tiền thành công');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}

<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

/**
 * Admin/InvoiceController - Xuất hóa đơn
 */
class InvoiceController extends BaseController
{
    protected $bookingModel;
    protected $paymentService;

    public function __construct()
    {
        $this->bookingModel = new \App\Models\BookingModel();
        $this->paymentService = new \App\Services\PaymentService();
    }

    /**
     * Xem hóa đơn
     */
    public function view($bookingId)
    {
        $booking = $this->bookingModel->find($bookingId);
        if (! $booking) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Đơn không tồn tại');
        }

        return $this->renderInvoice($booking);
    }

    public function customerView($bookingId)
    {
        $booking = $this->bookingModel->find($bookingId);
        if (! $booking || (int) $booking['customer_id'] !== (int) $this->currentUser['id']) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Hóa đơn không tồn tại');
        }

        return $this->renderInvoice($booking);
    }

    private function renderInvoice(array $booking)
    {
        $details = (new \App\Services\BookingService())->getBookingDetails($booking);
        $payments = array_values(array_filter(
            $details['payments'],
            static fn (array $payment): bool => $payment['payment_type'] !== 'refund'
        ));
        $summary = (new \App\Services\BookingService())->getPaymentSummary($booking);
        $config = $this->siteConfig();
        $qrAmount = $summary['remaining'] > 0 ? (int) round($summary['remaining']) : null;
        $content = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', (string) $booking['code']));
        $bankConfigured = $this->paymentService->isBankConfigured($config);
        $qrPayload = $qrAmount === null || ! $bankConfigured ? null : (new \App\Services\VietQrService())->buildPayload(
            (string) ($config['bank_id'] ?? ''),
            (string) ($config['bank_account_no'] ?? ''),
            $qrAmount,
            $content
        );

        return view('admin/invoice', [
            'booking'     => $booking,
            'customer'    => $details['customer'],
            'slots'       => $details['slots'],
            'services'    => $details['services'],
            'payments'    => $payments,
            'refunds'     => $details['refunds'],
            'paid'        => $summary['paid'],
            'remaining'   => $summary['remaining'],
            'paymentSummary' => $summary,
            'qrPayload'   => $qrPayload,
            'qrAmount'    => $qrAmount,
            'qrContent'   => $content,
            'bankConfigured' => $bankConfigured,
            'currentUser' => $this->currentUser,
            'config'      => $config,
        ]);
    }
}

<?= $this->extend('layouts/layout_print') ?>

<?= $this->section('content') ?>

<div class="container mt-5 invoice-container">
    <!-- Nút in -->
    <div class="text-end mb-3 no-print">
        <button class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer"></i> In hóa đơn</button>
    </div>

    <!-- Hóa đơn -->
    <div class="card" id="invoice">
        <div class="card-body">
            <!-- Header -->
            <div class="invoice-header mb-4">
                <div class="invoice-header__main text-center">
                    <h2 class="fw-bold"><?= esc($config['business_name']) ?></h2>
                    <p class="text-muted">Hóa đơn dịch vụ</p>
                    <p class="fw-bold">Mã: <?= esc($booking['code']) ?></p>
                </div>
            </div>

            <!-- Thông tin cơ sở -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <h6 class="fw-bold">THÔNG TIN CƠ SỞ</h6>
                    <p class="mb-1"><strong>Địa chỉ:</strong> <?= esc($config['business_address'] ?? '123 Đường Thể Thao') ?></p>
                    <p class="mb-1"><strong>ĐT:</strong> <?= esc($config['business_phone'] ?? '0900.000.000') ?></p>
                </div>
                <div class="col-md-6">
                    <h6 class="fw-bold">THÔNG TIN KHÁCH</h6>
                    <p class="mb-1"><strong>Họ tên:</strong> <?= esc($customer['full_name'] ?? '') ?></p>
                    <p class="mb-1"><strong>ĐT:</strong> <?= esc($customer['phone'] ?? '') ?></p>
                    <?php if (! str_ends_with((string) ($customer['email'] ?? ''), '@guest.local')): ?>
                        <p class="mb-1"><strong>Email:</strong> <?= esc($customer['email'] ?? '') ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Chi tiết ô giờ -->
            <h6 class="fw-bold mb-3">CHI TIẾT ĐẶT SÂN</h6>
            <div class="table-responsive">
            <table class="table table-sm table-bordered">
                <thead class="table-light">
                    <tr>
                        <th>Sân</th>
                        <th>Ngày</th>
                        <th>Giờ</th>
                        <th class="text-end">Giá</th>
                        <th>Trạng thái</th>
                        <th class="text-end">Giữ lại</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $slotTotal = 0; ?>
                    <?php foreach ($slots as $slot): ?>
                        <?php if ($slot['status'] === 'active') { $slotTotal += $slot['price_snapshot']; } ?>
                        <tr>
                            <td><span class="admin-cell-truncate" title="<?= esc($slot['court_name'], 'attr') ?>"><?= esc($slot['court_name']) ?></span></td>
                            <td class="text-nowrap"><?= esc(format_date_vi($slot['booking_date'])) ?></td>
                            <td class="text-nowrap"><?= esc(format_time_range($slot['start_time'], $slot['end_time'])) ?></td>
                            <td class="text-end text-nowrap"><?= esc(number_format($slot['price_snapshot'], 0, '.', ',')) ?></td>
                            <td class="text-nowrap"><?= esc(label_booking_slot_status($slot['status'])) ?></td>
                            <td class="text-end text-nowrap"><?= $slot['status'] === 'released' ? esc(number_format($slot['retained_amount'], 0, '.', ',') . ' VND') : '—' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($slots === []): ?><tr><td colspan="6" class="text-muted">Không có khung giờ.</td></tr><?php endif; ?>
                </tbody>
            </table>
            </div>

            <!-- Dịch vụ -->
            <?php if (!empty($services)): ?>
                <h6 class="fw-bold mb-3 mt-4">DỊCH VỤ</h6>
                <div class="table-responsive">
                <table class="table table-sm table-bordered">
                    <thead class="table-light">
                        <tr>
                            <th>Tên</th>
                            <th>SL</th>
                            <th class="text-end">Đơn giá</th>
                            <th class="text-end">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $serviceTotal = 0; ?>
                        <?php foreach ($services as $svc): ?>
                            <?php $svcTotal = $svc['quantity'] * $svc['price_snapshot'];
                            $serviceTotal += $svcTotal; ?>
                            <tr>
                                <td><span class="admin-cell-truncate" title="<?= esc($svc['service_name'], 'attr') ?>"><?= esc($svc['service_name']) ?></span></td>
                                <td class="text-center text-nowrap"><?= esc($svc['quantity']) ?></td>
                                <td class="text-end text-nowrap"><?= esc(number_format($svc['price_snapshot'], 0, '.', ',')) ?></td>
                                <td class="text-end text-nowrap"><?= esc(number_format($svcTotal, 0, '.', ',')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            <?php endif; ?>

            <!-- Tổng cộng -->
            <div class="row mt-4 align-items-start invoice-summary">
                <div class="col-md-8">
                    <div class="table-responsive">
                    <table class="table table-borderless">
                        <tr class="fw-bold border-top border-bottom">
                            <td>TỔNG CỘNG</td>
                            <td class="text-end"><?= esc(number_format($booking['total_amount'], 0, '.', ',')) ?> VND</td>
                        </tr>
                        <tr>
                            <td>Trạng thái thanh toán</td>
                            <td class="text-end"><?= esc(label_thanhtoan($paymentSummary['status'], $paymentSummary['paid'])) ?></td>
                        </tr>
                        <tr>
                            <td>Đã thu</td>
                            <td class="text-end text-success"><?= number_format($paid, 0, '.', ',') ?> VND</td>
                        </tr>
                        <?php if ($paymentSummary['amount_refunded'] > 0): ?>
                            <tr>
                                <td>Đã hoàn tiền (đã tính trong đã thu)</td>
                                <td class="text-end">
                                    <?= esc(number_format($paymentSummary['amount_refunded'], 0, '.', ',') . ' VND') ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                        <tr class="fw-bold fs-5 border-top">
                            <td>CÒN PHẢI THU</td>
                            <td class="text-end"><?= $remaining > 0 ? esc(number_format($remaining, 0, '.', ',') . ' VND') : '—' ?></td>
                        </tr>
                    </table>
                    </div>
                </div>
                <div class="col-md-4 invoice-summary__qr">
                    <?php if ($qrPayload !== null): ?>
                        <?= view('components/order_qr', [
                            'bookingId' => $booking['id'],
                            'bookingCode' => $booking['code'],
                            'amount' => $qrAmount,
                            'content' => $qrContent,
                            'payload' => $qrPayload,
                            'config' => $config,
                            'compact' => true,
                        ]) ?>
                    <?php elseif ($remaining > 0 && ! $bankConfigured): ?>
                        <?= view('components/payment_not_configured', [
                            'isStaff' => ($currentUser['role'] ?? '') !== 'customer',
                            'config' => $config,
                        ]) ?>
                    <?php else: ?>
                        <p class="small mb-0">Đơn không còn khoản phải thu.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Ghi chú -->
            <?php if ($booking['note']): ?>
                <div class="mt-4">
                    <p><strong>Ghi chú:</strong> <?= esc($booking['note']) ?></p>
                </div>
            <?php endif; ?>

            <!-- Footer -->
            <div class="text-center mt-5 text-muted small">
                <p>Cảm ơn quý khách đã sử dụng dịch vụ của chúng tôi!</p>
                <p><?= date('d/m/Y H:i') ?></p>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

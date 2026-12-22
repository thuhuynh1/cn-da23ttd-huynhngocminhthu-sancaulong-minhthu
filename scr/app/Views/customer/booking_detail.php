<?= $this->extend('layouts/layout_customer') ?>

<?= $this->section('title') ?>
Chi Tiết Đơn <?= esc($booking['code']) ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="container py-5">
    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="bi bi-bookmark"></i> Đơn <?= esc($booking['code']) ?>
                    </h5>
                </div>
                <div class="card-body">
                    <?php if ($qrCards !== []): ?>
                        <?php $qrTabId = 'bookingQr' . (int) $booking['id']; ?>
                        <ul class="nav nav-tabs order-qr-tabs" role="tablist">
                            <?php foreach ($qrCards as $index => $qrCard): ?>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link <?= $index === 0 ? 'active' : '' ?>" id="<?= esc($qrTabId . 'Tab' . $index, 'attr') ?>" data-bs-toggle="tab" data-bs-target="#<?= esc($qrTabId . 'Pane' . $index, 'attr') ?>" type="button" role="tab" aria-controls="<?= esc($qrTabId . 'Pane' . $index, 'attr') ?>" aria-selected="<?= $index === 0 ? 'true' : 'false' ?>"><?= esc($qrCard['title']) ?></button>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <div class="tab-content order-qr-tab-content">
                            <?php foreach ($qrCards as $index => $qrCard): ?>
                                <div class="tab-pane fade <?= $index === 0 ? 'show active' : '' ?>" id="<?= esc($qrTabId . 'Pane' . $index, 'attr') ?>" role="tabpanel" aria-labelledby="<?= esc($qrTabId . 'Tab' . $index, 'attr') ?>" tabindex="0">
                                    <?= view('components/order_qr', [
                                        'bookingId' => $booking['id'],
                                        'bookingCode' => $booking['code'],
                                        'title' => $qrCard['title'],
                                        'amount' => $qrCard['amount'],
                                        'payload' => $qrCard['payload'],
                                        'config' => $config,
                                    ]) ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php elseif ($paymentSummary['remaining'] > 0 && ! $bankConfigured): ?>
                        <?= view('components/payment_not_configured', ['isStaff' => false, 'config' => $config]) ?>
                    <?php else: ?>
                        <div class="alert alert-info mb-0">Đơn không còn khoản phải thu.</div>
                    <?php endif; ?>
                    <hr class="my-4">
                    <section id="bookingStatusNotice" aria-label="Thông báo trạng thái đơn">
                        <?= view('components/booking_notice', ['notice' => $bookingNotice ?? null]) ?>
                    </section>
                    <!-- Booking Status -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <label><strong>Trạng Thái:</strong></label>
                            <p>
                                <?php
                                $statusBadge = [
                                    'pending_payment' => 'warning',
                                    'reserved' => 'info',
                                    'confirmed' => 'success',
                                    'completed' => 'secondary',
                                    'cancelled' => 'danger',
                                    'expired' => 'secondary',
                                ];
                                ?>
                                <span class="badge bg-<?= $statusBadge[$booking['status']] ?? 'secondary' ?> status-<?= esc($booking['status'], 'attr') ?>">
                                    <?= esc(label_trangthai($booking['status'])) ?>
                                </span>
                            </p>
                        </div>
                        <div class="col-md-6">
                            <label><strong>Tạo Lúc:</strong></label>
                            <p><?= esc(format_datetime_vi($booking['created_at'])) ?></p>
                        </div>
                    </div>

                    <!-- Booking Slots -->
                    <h6 class="mb-3"><i class="bi bi-list"></i> <strong>Chi Tiết Khung Giờ</strong></h6>
                    <div class="table-responsive mb-4">
                        <table class="table table-hover table-sm">
                            <thead class="table-light">
                                <tr>
                                    <th>Sân</th>
                                    <th>Ngày</th>
                                    <th>Khung Giờ</th>
                                    <th>Giá</th>
                                    <th>Trạng Thái</th>
                                    <th>Giữ lại</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($slots as $slot): ?>
                                    <tr>
                                        <td><strong><?= esc($slot['court_name']) ?></strong></td>
                                        <td><?= esc(format_date_vi($slot['date'])) ?></td>
                                        <td><?= esc(format_time_range($slot['start_time'], $slot['end_time'])) ?></td>
                                        <td><?= esc(format_vnd($slot['price'])) ?></td>
                                        <td>
                                            <small class="badge bg-<?= $slot['status'] === 'active' ? 'success' : 'secondary' ?> status-<?= esc($slot['status'], 'attr') ?>">
                                                <?= esc(label_booking_slot_status($slot['status'])) ?>
                                            </small>
                                        </td>
                                        <td><?= $slot['status'] === 'released' ? esc(format_vnd($slot['retained_amount'])) : '—' ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Total -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <label><strong>Tổng Tiền:</strong></label>
                            <h4 class="text-success">
                                <?= esc(format_vnd($booking['total_amount'])) ?>
                            </h4>
                        </div>
                        <div class="col-md-6">
                            <label><strong>Thanh toán:</strong></label>
                            <p>Trạng thái: <span class="badge status-<?= esc($paymentSummary['status'], 'attr') ?>"><?= esc(label_thanhtoan($paymentSummary['status'], $paymentSummary['paid'])) ?></span></p>
                            <p>Đã thu: <?= esc(format_vnd($paymentSummary['paid'])) ?></p>
                            <p>Còn phải thu: <?= $paymentSummary['remaining'] > 0 ? esc(format_vnd($paymentSummary['remaining'])) : '—' ?></p>
                            <label><strong>Ghi Chú:</strong></label>
                            <p class="text-muted"><?= ! empty($booking['note']) ? esc($booking['note']) : '<em>Không có</em>' ?></p>
                        </div>
                    </div>

                    <?php if (($bookingNotice['can_report_transfer'] ?? false) === true): ?>
                        <form method="post" action="<?= site_url('booking/report-transfer/' . (int) $booking['id']) ?>" class="card card-body mb-4">
                            <?= csrf_field() ?>
                            <label class="form-label fw-semibold" for="transfer_ref">Mã giao dịch hoặc 4 số cuối tài khoản gửi (không bắt buộc)</label>
                            <input class="form-control mb-3" type="text" id="transfer_ref" name="transfer_ref" maxlength="40" pattern="[A-Za-z0-9 ]{0,40}" title="Chỉ nhập chữ cái, chữ số và khoảng trắng">
                            <button class="btn btn-success align-self-start" type="submit">Tôi đã chuyển khoản</button>
                        </form>
                    <?php endif; ?>

                    <!-- Cancellation Form -->
                    <?php if ($canCancel): ?>
                        <form method="POST" action="<?= site_url("booking/cancel/{$booking['code']}") ?>">
                            <?= csrf_field() ?>
                            <?php if ($refundPreview !== null): ?>
                                <div class="table-responsive mb-3">
                                    <table class="table table-sm table-bordered">
                                        <thead><tr><th>Ô giờ</th><th>Hoàn</th><th class="text-end">Hoàn lại</th><th class="text-end">Giữ lại</th></tr></thead>
                                        <tbody>
                                            <?php foreach ($refundPreview['slot_lines'] as $line): ?>
                                                <tr>
                                                    <td><?= esc(format_date_vi($line['booking_date'])) ?> <?= esc(substr($line['start_time'], 0, 5)) ?> — <?= esc($line['court_name']) ?></td>
                                                    <td><?= esc($line['percent']) ?>%</td>
                                                    <td class="text-end"><?= esc(format_vnd($line['refund'])) ?></td>
                                                    <td class="text-end"><?= esc(format_vnd($line['penalty'])) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                            <?php if (($refundPreview['service_paid'] ?? 0) > 0): ?>
                                                <tr>
                                                    <td>Dịch vụ đã thu</td>
                                                    <td><?= esc($refundPreview['service_percent']) ?>% (cách tính hiện có)</td>
                                                    <td class="text-end"><?= esc(format_vnd($refundPreview['service_refund'])) ?></td>
                                                    <td class="text-end"><?= esc(format_vnd($refundPreview['service_paid'] - $refundPreview['service_refund'])) ?></td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                        <tfoot>
                                            <tr class="fw-semibold"><td colspan="2">Tổng dự kiến</td><td class="text-end"><?= esc(format_vnd($refundPreview['refund_total'])) ?></td><td class="text-end"><?= esc(format_vnd($refundPreview['retained_total'])) ?></td></tr>
                                        </tfoot>
                                    </table>
                                </div>
                            <?php endif; ?>
                            
                            <div class="mb-3">
                                <label for="reason" class="form-label"><strong>Lý do hủy (bắt buộc):</strong></label>
                                <textarea name="reason" id="reason" class="form-control" rows="3" maxlength="500" required placeholder="Cho chúng tôi biết lý do..."></textarea>
                            </div>

                            <button type="submit" class="btn btn-danger" onclick="return confirm('Bạn chắc chắn muốn hủy đơn này?')">
                                <i class="bi bi-trash"></i> Hủy Đơn
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-light">
                    <strong><i class="bi bi-info-circle"></i> Thông Tin</strong>
                </div>
                <div class="card-body">
                    <p>
                        <strong>Loại Đơn:</strong> Đặt Sân<br>
                        <strong>Số Khung Giờ:</strong> <?= count($slots) ?> khung<br>
                        <strong>Ngày Sớm Nhất:</strong> 
                        <?php
                        $dates = array_column($slots, 'date');
                        echo $dates === [] ? '—' : esc(format_date_vi(min($dates)));
                        ?>
                    </p>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header bg-light">
                    <strong><i class="bi bi-phone"></i> Hỗ Trợ</strong>
                </div>
                <div class="card-body">
                    <p class="text-muted small">
                        Nếu bạn có thắc mắc, vui lòng liên hệ:
                    </p>
                    <p>
                        <i class="bi bi-telephone"></i> 
                        <a href="tel:<?= esc($config['business_phone'] ?? site_config('business_phone')) ?>">
                            <?= esc($config['business_phone'] ?? site_config('business_phone')) ?>
                        </a>
                    </p>
                    <p>
                        <i class="bi bi-envelope"></i>
                        <a href="mailto:<?= esc($config['business_email'] ?? site_config('business_email')) ?>">
                            <?= esc($config['business_email'] ?? site_config('business_email')) ?>
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Back Button -->
    <div class="mt-4">
        <a href="<?= site_url('customer/bookings/' . $booking['id'] . '/invoice') ?>" class="btn btn-outline-primary">
            <i class="bi bi-receipt"></i> Xem hóa đơn
        </a>
        <a href="<?= site_url('booking/history') ?>" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Quay Lại Lịch Sử
        </a>
    </div>
</div>

<script>
(() => {
    const countdown = document.getElementById('bookingHoldCountdown');
    if (!countdown) return;
    const expiresAt = Number(countdown.dataset.expires) * 1000;
    const updateCountdown = () => {
        const remaining = Math.max(0, Math.floor((expiresAt - Date.now()) / 1000));
        const hours = Math.floor(remaining / 3600);
        const minutes = Math.floor((remaining % 3600) / 60);
        const seconds = remaining % 60;
        countdown.textContent = remaining > 0
            ? `Thời gian còn lại: ${hours} giờ ${minutes} phút ${seconds} giây`
            : 'Thời hạn giữ chỗ đã kết thúc.';
    };
    updateCountdown();
    window.setInterval(updateCountdown, 1000);
})();
</script>
<?= $this->endSection() ?>

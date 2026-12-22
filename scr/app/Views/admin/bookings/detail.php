<?= $this->extend('layouts/layout_admin') ?>

<?= $this->section('content') ?>
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h3 mb-1">Chi tiết đơn <?= esc($booking['code']) ?></h1>
            <span class="badge status-<?= esc($booking['status'], 'attr') ?>"><?= esc(label_trangthai($booking['status'])) ?></span>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-secondary" href="<?= site_url('admin/bookings') ?>">Quay lại</a>
            <a class="btn btn-outline-primary" href="<?= site_url('admin/invoices/' . $booking['id']) ?>">Hóa đơn</a>
            <?php if ($paymentSummary['remaining'] > 0 && ! in_array($booking['status'], ['cancelled', 'expired'], true)): ?>
                <a class="btn btn-success" href="<?= site_url('admin/payments/' . $booking['id']) ?>">Ghi nhận thanh toán</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2 mb-3">
        <?php if ($booking['status'] === 'expired'): ?>
            <form method="post" action="<?= site_url('admin/bookings/' . $booking['id'] . '/restore') ?>" class="d-flex flex-wrap gap-2 align-items-end">
                <?= csrf_field() ?>
                <div>
                    <label class="form-label mb-1" for="restore_reason">Lý do khôi phục (bắt buộc)</label>
                    <input class="form-control" id="restore_reason" name="reason" maxlength="500" required>
                </div>
                <button class="btn btn-warning">Khôi phục đơn</button>
            </form>
        <?php endif; ?>
        <?php if (in_array($booking['status'], ['pending_payment', 'reserved'], true) && $paymentSummary['paid'] >= $depositRequired): ?>
            <form method="post" action="<?= site_url('admin/bookings/' . $booking['id'] . '/confirm') ?>"><?= csrf_field() ?><button class="btn btn-primary">Xác nhận đơn</button></form>
        <?php endif; ?>
        <?php if ($booking['status'] === 'confirmed' && empty($booking['checked_in_at']) && count(array_filter($slots, static fn ($slot) => $slot['booking_date'] === date('Y-m-d') && $slot['status'] === 'active')) > 0): ?>
            <form method="post" action="<?= site_url('admin/bookings/' . $booking['id'] . '/check-in') ?>"><?= csrf_field() ?><button class="btn btn-info">Nhận sân</button></form>
        <?php endif; ?>
        <?php if ($booking['status'] === 'confirmed' && ! empty($booking['checked_in_at'])): ?>
            <form method="post" action="<?= site_url('admin/bookings/' . $booking['id'] . '/complete') ?>"><?= csrf_field() ?><button class="btn btn-dark">Kết thúc</button></form>
        <?php endif; ?>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card h-100"><div class="card-body">
                <h2 class="h5">Thông tin khách hàng</h2>
                <div><?= esc($customer['full_name'] ?? '') ?></div>
                <div><?= esc($customer['phone'] ?? '') ?></div>
                <?php if (! str_ends_with((string) ($customer['email'] ?? ''), '@guest.local')): ?>
                    <div><?= esc($customer['email'] ?? '') ?></div>
                <?php endif; ?>
            </div></div>
        </div>
        <div class="col-md-6">
            <div class="card h-100"><div class="card-body">
                <h2 class="h5">Thanh toán</h2>
                <div>Tổng tiền: <strong><?= esc(format_vnd($booking['total_amount'])) ?></strong></div>
                <div>Đã thu: <strong class="text-success"><?= esc(format_vnd($paymentSummary['paid'])) ?></strong></div>
                <div>Còn phải thu: <strong><?= $paymentSummary['remaining'] > 0 ? esc(format_vnd($paymentSummary['remaining'])) : '—' ?></strong></div>
                <div>Trạng thái thanh toán: <strong class="badge status-<?= esc($paymentSummary['status'], 'attr') ?>"><?= esc(label_thanhtoan($paymentSummary['status'], $paymentSummary['paid'])) ?></strong></div>
            </div></div>
        </div>
    </div>
    <section id="bookingStatusNotice" aria-label="Thông báo trạng thái đơn">
        <?= view('components/booking_notice', ['notice' => $bookingNotice ?? null]) ?>
    </section>
    <?php if (! empty($booking['transfer_reported_at'])): ?>
        <div class="border rounded p-3 mb-3 bg-light">
            <strong>Khách báo chuyển khoản lúc <?= esc(format_datetime_vi($booking['transfer_reported_at'])) ?></strong>
            <div>Mã/4 số cuối: <?= ! empty($booking['transfer_ref']) ? esc($booking['transfer_ref']) : 'Không cung cấp' ?></div>
            <div>Hạn giữ chỗ: <?= esc(format_datetime_vi($booking['hold_expires_at'] ?? null)) ?></div>
        </div>
    <?php endif; ?>

    <?php if ($qrPayload !== null): ?>
        <?= view('components/order_qr', [
            'bookingId' => $booking['id'],
            'bookingCode' => $booking['code'],
            'payload' => $qrPayload,
            'amount' => $qrAmount,
            'config' => $config,
        ]) ?>
    <?php elseif ($paymentSummary['remaining'] > 0 && ! $bankConfigured): ?>
        <?= view('components/payment_not_configured', ['isStaff' => true, 'config' => $config]) ?>
    <?php else: ?>
        <div class="alert alert-info">Đơn không còn khoản phải thu.</div>
    <?php endif; ?>

    <section class="card mb-4">
        <div class="card-body">
            <h2 class="h5">Khung giờ đặt sân</h2>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>Sân</th><th>Ngày</th><th>Giờ</th><th>Trạng thái ô giờ</th><th class="text-end">Giá</th><th class="text-end">Giữ lại</th><th>Thao tác</th></tr></thead>
                    <tbody>
                        <?php foreach ($slots as $slot): ?>
                            <tr class="text-nowrap">
                                <td><span class="admin-cell-truncate" title="<?= esc($slot['court_name'], 'attr') ?>"><?= esc($slot['court_name']) ?></span></td>
                                <td class="text-nowrap"><?= esc(format_date_vi($slot['booking_date'])) ?></td>
                                <td class="text-nowrap"><?= esc(format_time_range($slot['start_time'], $slot['end_time'])) ?></td>
                                <td><?= esc(label_booking_slot_status($slot['status'])) ?></td>
                                <td class="text-end text-nowrap"><?= esc(format_vnd($slot['price_snapshot'])) ?></td>
                                <td class="text-end text-nowrap"><?= $slot['status'] === 'released' ? esc(format_vnd($slot['retained_amount'])) : '—' ?></td>
                                <td class="text-nowrap">
                                    <?php if (isset($releasePreviewBySlot[(int) $slot['id']])): ?>
                                        <button class="btn btn-sm btn-outline-warning" type="button" data-bs-toggle="modal" data-bs-target="#releaseSlot<?= (int) $slot['id'] ?>">Trả ô</button>
                                    <?php else: ?>—<?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($slots === []): ?><tr><td colspan="7" class="text-muted">Không có khung giờ.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php foreach ($slots as $slot): ?>
                <?php if (! isset($releasePreviewBySlot[(int) $slot['id']])) { continue; } ?>
                <?php
                    $preview = $releasePreviewBySlot[(int) $slot['id']];
                    $line = $preview;
                    $startAt = new DateTimeImmutable($slot['booking_date'] . ' ' . $slot['start_time'], new DateTimeZone(site_config('timezone', 'Asia/Ho_Chi_Minh')));
                    $seconds = max(0, $startAt->getTimestamp() - \App\Libraries\AppClock::now()->getTimestamp());
                    $hoursLeft = intdiv($seconds, 3600);
                    $minutesLeft = intdiv($seconds % 3600, 60);
                ?>
                <div class="modal fade" id="releaseSlot<?= (int) $slot['id'] ?>" tabindex="-1" aria-labelledby="releaseSlotLabel<?= (int) $slot['id'] ?>" aria-hidden="true">
                    <div class="modal-dialog modal-lg"><div class="modal-content">
                        <form method="post" action="<?= site_url('admin/bookings/' . $booking['id'] . '/release-slots') ?>" data-release-preview>
                            <?= csrf_field() ?>
                            <input type="hidden" name="slot_ids[]" value="<?= (int) $slot['id'] ?>">
                            <div class="modal-header"><h2 class="modal-title fs-5" id="releaseSlotLabel<?= (int) $slot['id'] ?>">Trả ô giờ</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
                            <div class="modal-body">
                                <p><?= esc($slot['court_name']) ?> — <?= esc(format_date_vi($slot['booking_date'])) ?> <?= esc(format_time_range($slot['start_time'], $slot['end_time'])) ?></p>
                                <p>Thời gian đến giờ bắt đầu: <?= esc($hoursLeft) ?> giờ <?= esc($minutesLeft) ?> phút. Phần trăm đề xuất: <?= esc($line['suggested_percent']) ?>%.</p>
                                <label class="form-label" for="releasePercent<?= (int) $slot['id'] ?>">Phần trăm hoàn (0–100)</label>
                                <input class="form-control mb-2" id="releasePercent<?= (int) $slot['id'] ?>" name="release_percent[<?= (int) $slot['id'] ?>]" type="number" min="0" max="100" step="1" value="<?= esc($line['percent']) ?>" data-release-percent data-share="<?= esc($line['share'], 'attr') ?>" data-price="<?= esc($line['price'], 'attr') ?>" required>
                                <label class="form-label" for="releaseOverrideReason<?= (int) $slot['id'] ?>">Lý do nếu ghi đè phần trăm</label>
                                <input class="form-control mb-3" id="releaseOverrideReason<?= (int) $slot['id'] ?>" name="override_reason[<?= (int) $slot['id'] ?>]" maxlength="255">
                                <div class="form-check mb-3">
                                    <input type="hidden" name="venue_fault" value="0">
                                    <input class="form-check-input" type="checkbox" id="venueFault<?= (int) $slot['id'] ?>" name="venue_fault" value="1" data-venue-fault>
                                    <label class="form-check-label" for="venueFault<?= (int) $slot['id'] ?>">Lỗi từ phía sân (hoàn 100%, không tính hạn mức)</label>
                                </div>
                                <label class="form-label" for="venueFaultReason<?= (int) $slot['id'] ?>">Lý do lỗi từ phía sân</label>
                                <input class="form-control mb-3" id="venueFaultReason<?= (int) $slot['id'] ?>" name="venue_fault_reason" maxlength="255">
                                <label class="form-label" for="releaseReason<?= (int) $slot['id'] ?>">Lý do trả ô (bắt buộc)</label>
                                <input class="form-control mb-3" id="releaseReason<?= (int) $slot['id'] ?>" name="reason" maxlength="255" required>
                                <label class="form-label" for="releaseMethod<?= (int) $slot['id'] ?>">Phương thức hoàn tiền</label>
                                <select class="form-select mb-3" id="releaseMethod<?= (int) $slot['id'] ?>" name="refund_method" required><option value="cash">Tiền mặt</option><option value="transfer">Chuyển khoản</option></select>
                                <div class="table-responsive"><table class="table table-sm table-bordered mb-0">
                                    <tbody>
                                        <tr><th>Hoàn lại</th><td class="text-end" data-release-refund><?= esc(format_vnd($line['refund'])) ?></td></tr>
                                        <tr><th>Giữ lại</th><td class="text-end" data-release-penalty><?= esc(format_vnd($line['penalty'])) ?></td></tr>
                                        <tr><th>Tổng đơn mới</th><td class="text-end" data-release-total><?= esc(format_vnd($preview['new_total'])) ?></td></tr>
                                        <tr><th>Đã thu</th><td class="text-end"><?= esc(format_vnd($preview['paid_net'])) ?></td></tr>
                                        <tr><th data-release-balance-label><?= $preview['remaining'] > 0 ? 'Còn phải thu' : 'Sẽ hoàn khách' ?></th><td class="text-end" data-release-balance><?= esc(format_vnd($preview['remaining'] > 0 ? $preview['remaining'] : $preview['cash_refund'])) ?></td></tr>
                                    </tbody>
                                </table></div>
                            </div>
                            <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Đóng</button><button class="btn btn-warning">Xác nhận trả ô</button></div>
                            <input type="hidden" data-current-total value="<?= esc($preview['current_total'], 'attr') ?>">
                            <input type="hidden" data-paid-net value="<?= esc($preview['paid_net'], 'attr') ?>">
                        </form>
                    </div></div>
                </div>
            <?php endforeach; ?>
            <?php
                $activeSlots = array_values(array_filter($slots, static fn (array $slot): bool => $slot['status'] === 'active'));
                $unplayedSlots = array_values(array_filter($activeSlots, static function (array $slot): bool {
                    $start = new DateTimeImmutable($slot['booking_date'] . ' ' . $slot['start_time'], new DateTimeZone(site_config('timezone', 'Asia/Ho_Chi_Minh')));
                    return $start >= \App\Libraries\AppClock::now();
                }));
            ?>
            <?php if ($canCancel && ! empty($booking['checked_in_at']) && count($unplayedSlots) > 0 && count($unplayedSlots) < count($activeSlots)): ?>
                <?php $batchPreview = (new \App\Services\RefundService())->previewReleaseSlots((int) $booking['id'], array_column($unplayedSlots, 'id'), null, [], false, true); ?>
                <form method="post" action="<?= site_url('admin/bookings/' . $booking['id'] . '/release-slots') ?>" class="border rounded p-3 mt-3" data-release-preview>
                    <?= csrf_field() ?>
                    <input type="hidden" name="default_zero" value="1">
                    <h3 class="h6">Trả các ô chưa chơi</h3>
                    <?php foreach ($batchPreview['slot_lines'] as $line): ?>
                        <input type="hidden" name="slot_ids[]" value="<?= (int) $line['id'] ?>">
                        <div class="row g-2 align-items-end mb-2">
                            <div class="col-md-3"><?= esc(format_date_vi($line['booking_date'])) ?> <?= esc(substr($line['start_time'], 0, 5)) ?></div>
                            <div class="col-md-2"><label class="form-label">Hoàn (%)</label><input class="form-control" type="number" min="0" max="100" step="1" name="release_percent[<?= (int) $line['id'] ?>]" value="0" data-release-percent data-share="<?= esc($line['share'], 'attr') ?>" data-price="<?= esc($line['price'], 'attr') ?>" required></div>
                            <div class="col-md-7"><label class="form-label">Lý do nếu ghi đè phần trăm</label><input class="form-control" name="override_reason[<?= (int) $line['id'] ?>]" maxlength="255"></div>
                        </div>
                    <?php endforeach; ?>
                    <div class="form-check mb-2"><input type="hidden" name="venue_fault" value="0"><input class="form-check-input" type="checkbox" id="batchVenueFault" name="venue_fault" value="1" data-venue-fault><label class="form-check-label" for="batchVenueFault">Lỗi từ phía sân (hoàn 100%, không tính hạn mức)</label></div>
                    <input class="form-control mb-2" name="venue_fault_reason" maxlength="255" placeholder="Lý do lỗi từ phía sân">
                    <input class="form-control mb-2" name="reason" maxlength="255" placeholder="Lý do trả ô (bắt buộc)" required>
                    <select class="form-select mb-2" name="refund_method" required><option value="cash">Tiền mặt</option><option value="transfer">Chuyển khoản</option></select>
                    <div class="small mb-2">Hoàn theo tỷ lệ: <strong data-release-refund><?= esc(format_vnd($batchPreview['refund_total'])) ?></strong>; giữ lại: <strong data-release-penalty><?= esc(format_vnd($batchPreview['retained_penalty'])) ?></strong>; tổng đơn mới: <strong data-release-total><?= esc(format_vnd($batchPreview['new_total'])) ?></strong>; đã thu: <?= esc(format_vnd($batchPreview['paid_net'])) ?>; <span data-release-balance-label><?= $batchPreview['remaining'] > 0 ? 'Còn phải thu' : 'Sẽ hoàn khách' ?></span>: <strong data-release-balance><?= esc(format_vnd($batchPreview['remaining'] > 0 ? $batchPreview['remaining'] : $batchPreview['cash_refund'])) ?></strong>.</div>
                    <input type="hidden" data-current-total value="<?= esc($batchPreview['current_total'], 'attr') ?>"><input type="hidden" data-paid-net value="<?= esc($batchPreview['paid_net'], 'attr') ?>">
                    <button class="btn btn-outline-warning">Trả các ô chưa chơi</button>
                </form>
            <?php endif; ?>
        </div>
    </section>

    <section class="card mb-4">
        <div class="card-body">
            <h2 class="h5">Dịch vụ</h2>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>Dịch vụ</th><th>Số lượng</th><th class="text-end">Đơn giá</th><th class="text-end">Thành tiền</th></tr></thead>
                    <tbody>
                        <?php foreach ($services as $service): ?>
                            <tr>
                                <td><span class="admin-cell-truncate" title="<?= esc($service['service_name'], 'attr') ?>"><?= esc($service['service_name']) ?></span></td>
                                <td>
                                    <?= esc($service['quantity']) ?>
                                    <?php if ($canManageServices): ?>
                                        <form method="post" action="<?= site_url('admin/booking-services/update') ?>" class="d-inline-flex gap-1 ms-2">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="booking_service_id" value="<?= esc($service['id']) ?>">
                                            <input class="form-control form-control-sm" type="number" min="1" name="quantity" value="<?= esc($service['quantity']) ?>" style="width: 85px" required>
                                            <button class="btn btn-sm btn-outline-primary">Sửa</button>
                                        </form>
                                        <form method="post" action="<?= site_url('admin/booking-services/remove') ?>" class="d-inline" onsubmit="return confirm('Xóa dịch vụ này khỏi đơn?')">
                                            <?= csrf_field() ?><input type="hidden" name="booking_service_id" value="<?= esc($service['id']) ?>">
                                            <button class="btn btn-sm btn-outline-danger">Xóa</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap"><?= esc(format_vnd($service['price_snapshot'])) ?></td>
                                <td class="text-end text-nowrap"><?= esc(format_vnd($service['quantity'] * $service['price_snapshot'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($services === []): ?><tr><td colspan="4" class="text-muted">Không có dịch vụ đi kèm.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($canManageServices): ?>
                <form method="post" action="<?= site_url('admin/booking-services/add') ?>" class="row g-2 align-items-end mt-2">
                    <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= esc($booking['id']) ?>">
                    <div class="col-md-6">
                        <label class="form-label" for="service_id">Thêm dịch vụ</label>
                        <select class="form-select" id="service_id" name="service_id" required>
                            <option value="">Chọn dịch vụ</option>
                            <?php foreach ($availableServices as $service): ?>
                                <option value="<?= esc($service['id']) ?>"><?= esc($service['name']) ?> — <?= esc(format_vnd($service['unit_price'])) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3"><label class="form-label" for="quantity">Số lượng</label><input class="form-control" id="quantity" name="quantity" type="number" min="1" value="1" required></div>
                    <div class="col-md-3"><button class="btn btn-primary">Thêm</button></div>
                </form>
            <?php endif; ?>
        </div>
    </section>

    <section class="card">
        <div class="card-body">
            <h2 class="h5">Lịch sử thanh toán</h2>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>Ngày</th><th>Loại</th><th>Phương thức</th><th>Trạng thái</th><th class="text-end">Số tiền</th></tr></thead>
                    <tbody>
                        <?php foreach ($payments as $payment): ?>
                            <tr>
                                <td><?= esc(format_datetime_vi($payment['paid_at'] ?? $payment['created_at'])) ?></td>
                                <td><?= esc(label_payment_type($payment['payment_type'])) ?></td>
                                <td><?= esc(label_payment_method($payment['method'])) ?></td>
                                <td><?= esc(label_payment_record_status($payment['status'])) ?></td>
                                <td class="text-end"><?= esc(format_vnd($payment['amount'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($payments === []): ?><tr><td colspan="5" class="text-muted">Chưa có thanh toán.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <?php if ($canCancel): ?>
        <section class="card my-4 border-danger">
            <div class="card-body">
                <h2 class="h5 text-danger">Hủy đơn</h2>
                <form method="post" action="<?= site_url('admin/bookings/' . $booking['id'] . '/cancel') ?>" onsubmit="return confirm('Xác nhận hủy đơn?')">
                    <?= csrf_field() ?>
                    <label class="form-label" for="cancel_reason">Lý do hủy (bắt buộc)</label>
                    <textarea class="form-control mb-2" id="cancel_reason" name="reason" maxlength="500" required></textarea>
                    <button class="btn btn-danger">Hủy đơn</button>
                </form>
            </div>
        </section>
    <?php endif; ?>

    <section class="card my-4"><div class="card-body">
        <h2 class="h5">Lịch sử hủy</h2>
        <?php if ($cancellations === []): ?><p class="text-muted mb-0">Chưa có lịch sử hủy.</p><?php else: ?>
            <ul class="mb-0"><?php foreach ($cancellations as $cancellation): ?>
                <li><?= esc(format_datetime_vi($cancellation['cancelled_at'] ?? $cancellation['created_at'] ?? null)) ?> — <?= esc($cancellation['reason']) ?> (<?= esc($cancellation['cancelled_by_name'] ?? '') ?>)</li>
            <?php endforeach; ?></ul>
        <?php endif; ?>
    </div></section>

    <section class="card my-4"><div class="card-body">
        <h2 class="h5">Nhật ký thao tác</h2>
        <?php if ($actionLogs === []): ?><p class="text-muted mb-0">Chưa có nhật ký thao tác.</p><?php else: ?>
            <ul class="mb-0"><?php foreach ($actionLogs as $log): ?>
                <li><?= esc(format_datetime_vi($log['created_at'] ?? null)) ?> — <?= esc(label_action($log['action'] ?? '')) ?>: <?= esc(label_action_description($log['description'] ?? '')) ?></li>
            <?php endforeach; ?></ul>
        <?php endif; ?>
    </div></section>
</div>
<script>
(() => {
    const money = value => new Intl.NumberFormat('vi-VN').format(Math.max(0, Math.floor(value))) + ' đ';
    document.querySelectorAll('[data-release-preview]').forEach(form => {
        const update = () => {
            const venueFault = form.querySelector('[data-venue-fault]:checked') !== null;
            let releasedPrice = 0;
            let penalty = 0;
            let totalRefund = 0;
            form.querySelectorAll('[data-release-percent]').forEach(input => {
                const share = Number(input.dataset.share || 0);
                const price = Number(input.dataset.price || 0);
                const percent = venueFault ? 100 : Math.min(100, Math.max(0, Number(input.value || 0)));
                const refund = Math.floor(share * percent / 100);
                releasedPrice += price;
                totalRefund += refund;
                penalty += share - refund;
            });
            const currentTotal = Number(form.querySelector('[data-current-total]').value || 0);
            const paid = Number(form.querySelector('[data-paid-net]').value || 0);
            const newTotal = Math.max(0, currentTotal - releasedPrice + penalty);
            const cashRefund = Math.max(0, paid - newTotal);
            const receivable = Math.max(0, newTotal - (paid - cashRefund));
            const refundCell = form.querySelector('[data-release-refund]');
            const penaltyCell = form.querySelector('[data-release-penalty]');
            const totalCell = form.querySelector('[data-release-total]');
            const balanceCell = form.querySelector('[data-release-balance]');
            if (refundCell) refundCell.textContent = money(totalRefund);
            if (penaltyCell) penaltyCell.textContent = money(penalty);
            if (totalCell) totalCell.textContent = money(newTotal);
            if (balanceCell) balanceCell.textContent = money(receivable > 0 ? receivable : cashRefund);
            const balanceLabel = form.querySelector('[data-release-balance-label]');
            if (balanceLabel) balanceLabel.textContent = receivable > 0 ? 'Còn phải thu' : 'Sẽ hoàn khách';
        };
        form.addEventListener('input', update);
        form.addEventListener('change', update);
        update();
    });
})();
</script>
<?= $this->endSection() ?>

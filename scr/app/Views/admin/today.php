<?= $this->extend('layouts/layout_admin') ?>

<?= $this->section('content') ?>

<?php
$labels = [
    'pending_payment' => 'Chờ thanh toán',
    'reserved' => 'Đang giữ chỗ',
    'confirmed' => 'Đã xác nhận',
    'completed' => 'Hoàn thành',
];
?>
<div class="container mt-4">
    <div class="row mb-3">
        <div class="col-md-6">
            <h3><i class="bi bi-calendar-check"></i> Lịch hôm nay</h3>
        </div>
        <div class="col-md-6 text-end">
            <form method="GET" class="d-inline">
                <input type="date" name="date" value="<?= esc($date) ?>" class="form-control d-inline" style="width: auto;">
                <button type="submit" class="btn btn-primary btn-sm">Xem</button>
                <a href="<?= site_url('admin/today') ?>" class="btn btn-secondary btn-sm">Hôm nay</a>
            </form>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-3 mb-3 small" aria-label="Chú thích trạng thái đơn">
        <span><span class="badge today-status-pending">Chờ thanh toán / Giữ chỗ</span></span>
        <span><span class="badge today-status-confirmed">Đã xác nhận</span></span>
        <span><span class="badge today-status-checked-in">Đã nhận sân</span></span>
        <span><span class="badge today-status-completed">Hoàn thành</span></span>
    </div>
    <!-- Lưới sân × khung giờ -->
    <div class="table-responsive today-grid-scroll" aria-label="Lịch sân, cuộn ngang để xem các khung giờ">
        <table class="table table-bordered table-sm">
            <thead class="table-light">
                <tr>
                    <th class="today-court-cell" style="width: 120px; min-width: 120px;">Sân</th>
                    <?php foreach ($schedule[0]['slots'] ?? [] as $slot): ?>
                        <th style="min-width: 96px;" class="text-center text-nowrap"><?= esc(format_time_range($slot['start_time'], $slot['end_time'])) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($schedule as $court): ?>
                    <tr>
                        <td class="today-court-cell fw-bold" title="<?= esc($court['court_name'], 'attr') ?>"><?= esc($court['court_name']) ?></td>
                        <?php foreach ($court['slots'] as $slot): ?>
                            <td class="p-2 text-center" style="font-size: 0.85rem;">
                                <?php if ($slot['status'] === 'closed' && empty($slot['booking'])): ?>
                                    <span class="badge bg-secondary">Đóng</span>
                                <?php elseif ($slot['status'] === 'available'): ?>
                                    <a class="badge bg-success text-decoration-none" href="<?= site_url('admin/bookings/create?court_id=' . $court['court_id'] . '&slot_id=' . $slot['slot_id'] . '&date=' . urlencode($date)) ?>">
                                        Trống · Đặt hộ
                                        <?php if (! empty($slot['is_ongoing'])): ?><small class="d-block">Đang diễn ra</small><?php endif; ?>
                                    </a>
                                <?php elseif ($slot['booking']): ?>
                                    <?php
                                    $statusClass = match (true) {
                                        $slot['booking']['b_status'] === 'completed' => 'today-status-completed',
                                        $slot['booking']['checked_in'] => 'today-status-checked-in',
                                        in_array($slot['booking']['b_status'], ['pending_payment', 'reserved'], true) => 'today-status-pending',
                                        default => 'today-status-confirmed',
                                    };
                                    ?>
                                    <a class="d-block text-decoration-none today-booked-cell <?= esc($statusClass) ?> status-<?= esc($slot['booking']['b_status'], 'attr') ?>" href="<?= site_url('admin/bookings/' . $slot['booking']['booking_id']) ?>">
                                        <strong class="admin-cell-truncate" title="<?= esc($slot['booking']['customer'] ?? 'Khách', 'attr') ?>"><?= esc($slot['booking']['customer'] ?? 'Khách') ?></strong><br>
                                        <small><?= esc(substr($slot['booking']['code'], 0, 10)) ?></small><br>
                                        <small><?= esc($labels[$slot['booking']['b_status']] ?? label_trangthai($slot['booking']['b_status'])) ?></small>
                                    </a>
                                <?php elseif ($slot['status'] === 'past'): ?>
                                    <span class="badge bg-light text-secondary">Đã qua giờ</span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>

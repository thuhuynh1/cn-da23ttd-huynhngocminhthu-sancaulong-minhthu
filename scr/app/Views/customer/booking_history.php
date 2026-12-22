<?= $this->extend('layouts/layout_customer') ?>

<?= $this->section('title') ?>
Lịch Sử Đặt Sân
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="container py-5">
    <h2 class="mb-4"><i class="bi bi-list"></i> Lịch Sử Đặt Sân Của Bạn</h2>

    <?php if (empty($bookings)): ?>
        <div class="alert alert-info">
            <i class="bi bi-info-circle"></i> Bạn chưa có đơn nào. <a href="<?= site_url('calendar') ?>">Đặt sân ngay →</a>
        </div>
    <?php else: ?>
        <div class="table-responsive responsive-cards-container">
            <table class="table table-hover responsive-cards">
                <thead class="table-light">
                    <tr>
                        <th>Mã Đơn</th>
                        <th>Ngày Đặt</th>
                        <th>Ngày Sân</th>
                        <th>Số Khung</th>
                        <th>Tổng Tiền</th>
                        <th>Trạng Thái</th>
                        <th>Thao Tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $booking): ?>
                        <?php
                        // Lấy ngày sân sớm nhất
                        $slotModel = new \App\Models\BookingSlotModel();
                        $slots = $slotModel->where('booking_id', $booking['id'])->findAll();
                        $dates = array_column($slots, 'booking_date');
                        $earliestDate = !empty($dates) ? min($dates) : null;
                        ?>
                        <tr>
                            <td data-label="Mã đơn">
                                <strong>
                                    <a href="<?= site_url("booking/detail/{$booking['code']}") ?>">
                                        <?= esc($booking['code']) ?>
                                    </a>
                                </strong>
                            </td>
                            <td data-label="Ngày đặt"><?= date('d/m/Y H:i', strtotime($booking['created_at'])) ?></td>
                            <td data-label="Ngày sân">
                                <?php if ($earliestDate): ?>
                                    <?= date('d/m/Y', strtotime($earliestDate)) ?>
                                <?php else: ?>
                                    <em class="text-muted">N/A</em>
                                <?php endif; ?>
                            </td>
                            <td data-label="Số khung"><?= count($slots) ?></td>
                            <td data-label="Tổng tiền"><?= number_format($booking['total_amount'], 0, ',', '.') ?> VND</td>
                            <td data-label="Trạng thái">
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
                            </td>
                            <td data-label="Thao tác">
                                <a href="<?= site_url('customer/bookings/' . $booking['id']) ?>" class="btn btn-sm btn-info">
                                    <i class="bi bi-eye"></i> Xem
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <div class="mt-4">
        <a href="<?= site_url('calendar') ?>" class="btn btn-primary">
            <i class="bi bi-calendar-check"></i> Đặt Sân Mới
        </a>
    </div>
</div>

<?= $this->endSection() ?>

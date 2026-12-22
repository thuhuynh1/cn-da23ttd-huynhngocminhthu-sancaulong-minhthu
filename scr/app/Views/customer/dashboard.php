<?= $this->extend('layouts/layout_customer') ?>

<?= $this->section('content') ?>
<div class="container py-4">
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="mb-0"><i class="bi bi-person-circle text-success"></i> Tài khoản của tôi</h2>
</div>
<p>Xin chào, <strong><?= esc(session('name')) ?></strong>.</p>

<h5 class="mt-4 mb-2">Lịch sử đặt sân</h5>
<?php if (empty($history)): ?>
    <div class="alert alert-info">Bạn chưa có đơn đặt sân nào.</div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead class="table-success">
                <tr>
                    <th>Mã đơn</th>
                    <th>Trạng thái</th>
                    <th class="text-end">Tổng tiền</th>
                    <th>Ngày đặt</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($history as $b): ?>
                    <tr>
                        <td><?= esc($b['code']) ?></td>
                        <td><span class="badge bg-secondary status-<?= esc($b['status'], 'attr') ?>"><?= esc(label_trangthai($b['status'])) ?></span></td>
                        <td class="text-end"><?= esc(format_vnd($b['total_amount'])) ?></td>
                        <td><?= esc(format_datetime_vi($b['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
</div>
<?= $this->endSection() ?>

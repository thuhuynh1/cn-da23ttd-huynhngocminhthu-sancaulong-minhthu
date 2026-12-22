<?= $this->extend('layouts/layout_admin') ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item active">Khung Giờ</li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<h2 class="mb-4"><i class="bi bi-clock"></i> Quản Lý Khung Giờ</h2>

<div class="alert alert-info mb-4">
    <i class="bi bi-info-circle"></i>
    <strong>Lưu ý:</strong> Nhấn nút bên cạnh để bật/tắt khung giờ. Khung giờ bị tắt sẽ không cho phép đặt sân.
</div>

<!-- Khung Giờ Thường -->
<div class="card mb-4">
    <div class="card-header bg-info text-white">
        <strong><i class="bi bi-sun"></i> Khung Giờ Thường (Regular)</strong>
        <small class="float-end">06:00 - 17:00</small>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover table-sm">
                <thead class="table-light">
                    <tr>
                        <th>Khung Giờ</th>
                        <th>Bắt Đầu</th>
                        <th>Kết Thúc</th>
                        <th>Trạng Thái</th>
                        <th>Thao Tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($grouped['regular'] as $slot): ?>
                        <tr>
                            <td>
                                <strong>
                                    <?= esc(format_time_range($slot['start_time'], $slot['end_time'])) ?>
                                </strong>
                            </td>
                            <td><?= esc(format_time($slot['start_time'])) ?></td>
                            <td><?= esc(format_time($slot['end_time'])) ?></td>
                            <td>
                                <?php if ($slot['is_active']): ?>
                                    <span class="badge bg-success"><i class="bi bi-check-circle"></i> Bật</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary"><i class="bi bi-x-circle"></i> Tắt</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="POST" action="<?= site_url("admin/time-slots/toggle/{$slot['id']}") ?>" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-<?= $slot['is_active'] ? 'warning' : 'success' ?>">
                                        <i class="bi bi-<?= $slot['is_active'] ? 'toggle-on' : 'toggle-off' ?>"></i>
                                        <?= $slot['is_active'] ? 'Tắt' : 'Bật' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Khung Giờ Cao Điểm -->
<div class="card">
    <div class="card-header bg-warning text-dark">
        <strong><i class="bi bi-moon"></i> Khung Giờ Cao Điểm (Peak)</strong>
        <small class="float-end">17:00 - 22:00</small>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover table-sm">
                <thead class="table-light">
                    <tr>
                        <th>Khung Giờ</th>
                        <th>Bắt Đầu</th>
                        <th>Kết Thúc</th>
                        <th>Trạng Thái</th>
                        <th>Thao Tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($grouped['peak'] as $slot): ?>
                        <tr>
                            <td>
                                <strong>
                                    <?= esc(format_time_range($slot['start_time'], $slot['end_time'])) ?>
                                </strong>
                            </td>
                            <td><?= esc(format_time($slot['start_time'])) ?></td>
                            <td><?= esc(format_time($slot['end_time'])) ?></td>
                            <td>
                                <?php if ($slot['is_active']): ?>
                                    <span class="badge bg-success"><i class="bi bi-check-circle"></i> Bật</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary"><i class="bi bi-x-circle"></i> Tắt</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="POST" action="<?= site_url("admin/time-slots/toggle/{$slot['id']}") ?>" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-<?= $slot['is_active'] ? 'warning' : 'success' ?>">
                                        <i class="bi bi-<?= $slot['is_active'] ? 'toggle-on' : 'toggle-off' ?>"></i>
                                        <?= $slot['is_active'] ? 'Tắt' : 'Bật' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Summary -->
<div class="row mt-4">
    <div class="col-md-6">
        <div class="alert alert-primary mb-0">
            <strong>Khung Giờ Thường:</strong> <?= count(array_filter($grouped['regular'], fn($s) => $s['is_active'])) ?> / <?= count($grouped['regular']) ?> bật
        </div>
    </div>
    <div class="col-md-6">
        <div class="alert alert-warning mb-0">
            <strong>Khung Giờ Cao Điểm:</strong> <?= count(array_filter($grouped['peak'], fn($s) => $s['is_active'])) ?> / <?= count($grouped['peak']) ?> bật
        </div>
    </div>
</div>
<?= $this->endSection() ?>

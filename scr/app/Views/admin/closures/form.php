<?= $this->extend('layouts/layout_admin') ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item"><a href="<?= site_url('admin/closures') ?>">Ngày Đóng Cửa</a></li>
    <li class="breadcrumb-item active">Thêm Mới</li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php $formErrors = session()->getFlashdata('errors') ?? []; ?>
<h2 class="mb-4"><i class="bi bi-calendar-plus"></i> Thêm Ngày Đóng Cửa</h2>
<?= view('components/form_errors', ['errors' => $formErrors]) ?>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <strong><i class="bi bi-form-control"></i> Thêm Ngày Đóng Cửa</strong>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= site_url('admin/closures') ?>" id="closureForm">
                    <?= csrf_field() ?>

                    <!-- Chọn Sân -->
                    <div class="mb-3">
                        <label for="court_id" class="form-label"><strong>Sân *</strong></label>
                        <select name="court_id" id="court_id" class="form-select <?= form_error_class('court_id', $formErrors) ?>" required>
                            <option value="">-- Chọn Sân --</option>
                            <?php foreach ($courts as $court): ?>
                                <option value="<?= $court['id'] ?>" <?= old('court_id') == $court['id'] ? 'selected' : '' ?>>
                                    <?= esc($court['name']) ?> (<?= esc($court['code']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?= form_error_feedback('court_id', $formErrors) ?>
                    </div>

                    <!-- Ngày Lẻ hoặc Khoảng Ngày -->
                    <div class="mb-3">
                        <label class="form-label"><strong>Loại Đóng Cửa *</strong></label>
                        <div class="btn-group w-100" role="group">
                            <input type="radio" class="btn-check" name="closure_type" id="type_single" value="single" checked>
                            <label class="btn btn-outline-primary" for="type_single">
                                <i class="bi bi-calendar-day"></i> Ngày Lẻ
                            </label>

                            <input type="radio" class="btn-check" name="closure_type" id="type_range" value="range">
                            <label class="btn btn-outline-primary" for="type_range">
                                <i class="bi bi-calendar-range"></i> Khoảng Ngày
                            </label>
                        </div>
                    </div>

                    <!-- Ngày Lẻ -->
                    <div id="single-date-section" class="mb-3">
                        <label for="closure_date_single" class="form-label"><strong>Ngày Đóng Cửa *</strong></label>
                        <input type="date" name="closure_date_single" id="closure_date_single" class="form-control <?= form_error_class('closure_date_single', $formErrors) ?>" value="<?= esc(old('closure_date_single')) ?>">
                        <?= form_error_feedback('closure_date_single', $formErrors) ?>
                        <small class="text-muted d-block mt-2">Chọn một ngày cụ thể sẽ đóng cửa.</small>
                    </div>

                    <!-- Khoảng Ngày -->
                    <div id="range-date-section" class="mb-3" style="display: none;">
                        <div class="row">
                            <div class="col-md-6">
                                <label for="closure_date_start" class="form-label"><strong>Từ Ngày *</strong></label>
                                <input type="date" name="closure_date_start" id="closure_date_start" class="form-control <?= form_error_class('closure_date_start', $formErrors) ?>" value="<?= esc(old('closure_date_start')) ?>">
                                <?= form_error_feedback('closure_date_start', $formErrors) ?>
                            </div>
                            <div class="col-md-6">
                                <label for="closure_date_end" class="form-label"><strong>Đến Ngày *</strong></label>
                                <input type="date" name="closure_date_end" id="closure_date_end" class="form-control <?= form_error_class('closure_date_end', $formErrors) ?>" value="<?= esc(old('closure_date_end')) ?>">
                                <?= form_error_feedback('closure_date_end', $formErrors) ?>
                            </div>
                        </div>
                        <small class="text-muted d-block mt-2">Tất cả các ngày trong khoảng sẽ được đóng cửa.</small>
                    </div>

                    <!-- Lý Do -->
                    <div class="mb-3">
                        <label for="reason" class="form-label">Lý Do (Tùy Chọn)</label>
                        <input type="text" name="reason" id="reason" class="form-control <?= form_error_class('reason', $formErrors) ?>" 
                               placeholder="Ví dụ: Bảo trì, Lễ Tết, Sự kiện..." 
                               value="<?= esc(old('reason')) ?>">
                        <?= form_error_feedback('reason', $formErrors) ?>
                        <small class="text-muted d-block mt-2">Ghi chú nguyên nhân đóng cửa để nhân viên dễ theo dõi.</small>
                    </div>

                    <!-- Buttons -->
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-check-circle"></i> Thêm Ngày Đóng Cửa
                        </button>
                        <a href="<?= site_url('admin/closures') ?>" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Quay Lại
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Info Panel -->
    <div class="col-md-4">
        <div class="card bg-light">
            <div class="card-header bg-info text-white">
                <strong><i class="bi bi-info-circle"></i> Hướng Dẫn</strong>
            </div>
            <div class="card-body">
                <h6><i class="bi bi-calendar-day"></i> Ngày Lẻ</h6>
                <p class="small">Sử dụng khi chỉ một ngày không hoạt động (ví dụ: lễ, bảo trì tổng thể).</p>

                <hr>

                <h6><i class="bi bi-calendar-range"></i> Khoảng Ngày</h6>
                <p class="small">Sử dụng khi nhiều ngày liên tiếp không hoạt động (ví dụ: đóng cửa từ 1-3 Tết).</p>

                <hr>

                <h6><i class="bi bi-exclamation-circle"></i> Lưu Ý</h6>
                <ul class="small">
                    <li>Các ngày đã được chọn sẽ không cho phép đặt sân.</li>
                    <li>Khách không thể xem giờ trống vào ngày đóng cửa.</li>
                    <li>Bạn có thể xóa ngày đóng cửa bất cứ lúc nào.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('input[name="closure_type"]').forEach(radio => {
    radio.addEventListener('change', function() {
        const singleSection = document.getElementById('single-date-section');
        const rangeSection = document.getElementById('range-date-section');

        if (this.value === 'single') {
            singleSection.style.display = 'block';
            rangeSection.style.display = 'none';
            document.getElementById('closure_date_single').required = true;
            document.getElementById('closure_date_start').required = false;
            document.getElementById('closure_date_end').required = false;
        } else {
            singleSection.style.display = 'none';
            rangeSection.style.display = 'block';
            document.getElementById('closure_date_single').required = false;
            document.getElementById('closure_date_start').required = true;
            document.getElementById('closure_date_end').required = true;
        }
    });
});
</script>

<?= $this->endSection() ?>

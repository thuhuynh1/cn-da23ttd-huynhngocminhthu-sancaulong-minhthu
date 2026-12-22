<?= $this->extend('layouts/layout_admin') ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item">
        <a href="<?= site_url('admin/courts') ?>" class="text-decoration-none">Sân Cầu Lông</a>
    </li>
    <li class="breadcrumb-item active">
        <?= $court ? 'Sửa sân' : 'Thêm sân mới' ?>
    </li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php $formErrors = session()->getFlashdata('errors') ?? []; ?>
<div class="row">
    <div class="col-md-8 offset-md-2">
        <h2 class="mb-4">
            <?= $court ? '<i class="bi bi-pencil"></i> Sửa sân' : '<i class="bi bi-plus-circle"></i> Thêm sân mới' ?>
        </h2>

        <form method="POST" action="<?= site_url($court ? "admin/courts/update/{$court['id']}" : 'admin/courts') ?>" enctype="multipart/form-data" class="card">
            <?= csrf_field() ?>
            
            <div class="card-body">
                <?= view('components/form_errors', ['errors' => $formErrors]) ?>
                <!-- Mã sân -->
                <div class="mb-3">
                    <label for="code" class="form-label">Mã sân <span class="text-danger">*</span></label>
                    <input type="text" class="form-control <?= form_error_class('code', $formErrors) ?>" 
                           id="code" name="code" placeholder="VD: SAN01" 
                           value="<?= esc(old('code', $court['code'] ?? '')) ?>" required>
                    <?= form_error_feedback('code', $formErrors) ?>
                    <small class="text-muted">Chỉ chữ hoa và số, tối đa 20 ký tự</small>
                </div>

                <!-- Tên sân -->
                <div class="mb-3">
                    <label for="name" class="form-label">Tên sân <span class="text-danger">*</span></label>
                    <input type="text" class="form-control <?= form_error_class('name', $formErrors) ?>" 
                           id="name" name="name" placeholder="VD: Sân 1 - Trong nhà" 
                           value="<?= esc(old('name', $court['name'] ?? '')) ?>" required>
                    <?= form_error_feedback('name', $formErrors) ?>
                </div>

                <!-- Loại sân -->
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="court_type" class="form-label">Loại sân <span class="text-danger">*</span></label>
                        <select class="form-select <?= form_error_class('court_type', $formErrors) ?>" 
                                id="court_type" name="court_type" required>
                            <option value="">-- Chọn loại sân --</option>
                            <option value="indoor" <?= (old('court_type') ?? $court['court_type'] ?? '') === 'indoor' ? 'selected' : '' ?>>Trong nhà</option>
                            <option value="outdoor" <?= (old('court_type') ?? $court['court_type'] ?? '') === 'outdoor' ? 'selected' : '' ?>>Ngoài trời</option>
                        </select>
                        <?= form_error_feedback('court_type', $formErrors) ?>
                    </div>

                    <!-- Trạng thái -->
                    <div class="col-md-6 mb-3">
                        <label for="status" class="form-label">Trạng thái <span class="text-danger">*</span></label>
                        <select class="form-select <?= form_error_class('status', $formErrors) ?>" 
                                id="status" name="status" required>
                            <option value="">-- Chọn trạng thái --</option>
                            <option value="active" <?= (old('status') ?? $court['status'] ?? '') === 'active' ? 'selected' : '' ?>>Hoạt động</option>
                            <option value="maintenance" <?= (old('status') ?? $court['status'] ?? '') === 'maintenance' ? 'selected' : '' ?>>Bảo trì</option>
                        </select>
                        <?= form_error_feedback('status', $formErrors) ?>
                    </div>
                </div>

                <!-- Mô tả -->
                <div class="mb-3">
                    <label for="description" class="form-label">Mô tả</label>
                    <textarea class="form-control <?= form_error_class('description', $formErrors) ?>" 
                              id="description" name="description" rows="3" placeholder="Mô tả chi tiết về sân (loại sàn, độ cao, ánh sáng...)"
                              ><?= esc(old('description', $court['description'] ?? '')) ?></textarea>
                    <?= form_error_feedback('description', $formErrors) ?>
                </div>

                <!-- Ảnh sân -->
                <div class="mb-3">
                    <label for="image" class="form-label">Ảnh sân</label>
                    <input type="file" class="form-control <?= isset($errors['image']) ? 'is-invalid' : '' ?>" 
                           id="image" name="image" accept=".jpg,.jpeg,.png,.webp">
                    <small class="text-muted d-block mt-2">
                        Định dạng: JPG, PNG, WebP | Kích thước tối đa: 2 MB
                    </small>
                    <?php if (isset($errors['image'])): ?>
                        <div class="invalid-feedback d-block"><?= $errors['image'] ?></div>
                    <?php endif; ?>
                    
                    <!-- Hiển thị ảnh hiện tại nếu sửa -->
                    <?php if ($court): ?>
                        <div class="mt-3">
                            <p class="text-muted mb-2">Ảnh hiện tại:</p>
                            <img id="courtImagePreview" src="<?= esc(upload_url($court['image_url'])) ?>" alt="<?= esc($court['name']) ?>"
                                 class="img-thumbnail" style="max-width: 200px;">
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card-footer bg-light">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-circle"></i> 
                    <?= $court ? 'Cập nhật' : 'Thêm sân' ?>
                </button>
                <a href="<?= site_url('admin/courts') ?>" class="btn btn-secondary ms-2">
                    <i class="bi bi-arrow-left"></i> Quay lại
                </a>
            </div>
        </form>
    </div>
</div>
<script>
document.getElementById('image')?.addEventListener('change', function () {
    const preview = document.getElementById('courtImagePreview');
    if (!preview || !this.files?.[0]) return;
    preview.src = URL.createObjectURL(this.files[0]);
});
</script>
<?= $this->endSection() ?>

<?= $this->extend('layouts/layout_admin') ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item">
        <a href="<?= site_url('admin/services') ?>" class="text-decoration-none">Dịch Vụ</a>
    </li>
    <li class="breadcrumb-item active">
        <?= $service ? 'Sửa dịch vụ' : 'Thêm dịch vụ' ?>
    </li>
<script>
document.getElementById('image')?.addEventListener('change', function () {
    const preview = document.getElementById('serviceImagePreview');
    if (!preview || !this.files?.[0]) return;
    preview.src = URL.createObjectURL(this.files[0]);
});
</script>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php $formErrors = session()->getFlashdata('errors') ?? []; ?>
<div class="row">
    <div class="col-md-8 offset-md-2">
        <h2 class="mb-4">
            <?= $service ? '<i class="bi bi-pencil"></i> Sửa dịch vụ' : '<i class="bi bi-plus-circle"></i> Thêm dịch vụ' ?>
        </h2>

        <form method="POST" action="<?= site_url($service ? "admin/services/update/{$service['id']}" : 'admin/services') ?>" enctype="multipart/form-data" class="card">
            <?= csrf_field() ?>
            
            <div class="card-body">
                <?= view('components/form_errors', ['errors' => $formErrors]) ?>
                <!-- Tên dịch vụ -->
                <div class="mb-3">
                    <label for="name" class="form-label">Tên dịch vụ <span class="text-danger">*</span></label>
                    <input type="text" class="form-control <?= form_error_class('name', $formErrors) ?>" 
                           id="name" name="name" placeholder="VD: Nước suối Lavie 500ml" 
                           value="<?= esc(old('name', $service['name'] ?? '')) ?>" required>
                    <?= form_error_feedback('name', $formErrors) ?>
                </div>

                <!-- Mô tả -->
                <div class="mb-3">
                    <label for="description" class="form-label">Mô tả</label>
                    <textarea class="form-control <?= form_error_class('description', $formErrors) ?>" id="description" name="description" rows="2"
                              placeholder="Mô tả chi tiết về dịch vụ"><?= esc(old('description', $service['description'] ?? '')) ?></textarea>
                    <?= form_error_feedback('description', $formErrors) ?>
                </div>

                <!-- Đơn giá -->
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="unit_price" class="form-label">Đơn giá (VND) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control <?= form_error_class('unit_price', $formErrors) ?>" 
                               id="unit_price" name="unit_price" placeholder="10000" min="0" step="1000"
                               value="<?= esc(old('unit_price', $service['unit_price'] ?? '')) ?>" required>
                        <?= form_error_feedback('unit_price', $formErrors) ?>
                    </div>

                    <!-- Loại dịch vụ -->
                    <div class="col-md-6 mb-3">
                        <label for="is_inventory" class="form-label">Loại <span class="text-danger">*</span></label>
                        <select class="form-select <?= form_error_class('is_inventory', $formErrors) ?>" 
                                id="is_inventory" name="is_inventory" required onchange="toggleStockField()">
                            <option value="">-- Chọn loại --</option>
                            <option value="1" <?= (old('is_inventory') ?? $service['is_inventory'] ?? '') == 1 ? 'selected' : '' ?>>Hàng hóa (có tồn kho)</option>
                            <option value="0" <?= (old('is_inventory') ?? $service['is_inventory'] ?? '') == 0 ? 'selected' : '' ?>>Dịch vụ thuê</option>
                        </select>
                        <?= form_error_feedback('is_inventory', $formErrors) ?>
                    </div>
                </div>

                <!-- Tồn kho -->
                <div class="mb-3" id="stockField" style="display: <?= (old('is_inventory') ?? $service['is_inventory'] ?? 0) == 1 ? 'block' : 'none' ?>;">
                    <label for="stock_quantity" class="form-label">Tồn kho (cái)</label>
                    <input type="number" class="form-control <?= form_error_class('stock_quantity', $formErrors) ?>" id="stock_quantity" name="stock_quantity" 
                           placeholder="100" min="0" value="<?= esc(old('stock_quantity', $service['stock_quantity'] ?? '')) ?>">
                    <?= form_error_feedback('stock_quantity', $formErrors) ?>
                    <small class="text-muted">Số lượng hiện có trong kho</small>
                </div>

                <!-- Trạng thái -->
                <div class="mb-3">
                    <label for="status" class="form-label">Trạng thái kinh doanh <span class="text-danger">*</span></label>
                    <select class="form-select <?= form_error_class('status', $formErrors) ?>" 
                            id="status" name="status" required>
                        <option value="">-- Chọn trạng thái --</option>
                        <option value="active" <?= (old('status') ?? $service['status'] ?? '') === 'active' ? 'selected' : '' ?>>Kinh doanh</option>
                        <option value="inactive" <?= (old('status') ?? $service['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Ngừng kinh doanh</option>
                    </select>
                    <?= form_error_feedback('status', $formErrors) ?>
                </div>

                <!-- Ảnh dịch vụ -->
                <div class="mb-3">
                    <label for="image" class="form-label">Ảnh dịch vụ</label>
                    <input type="file" class="form-control" id="image" name="image" accept=".jpg,.jpeg,.png,.webp">
                    <small class="text-muted d-block mt-2">
                        Định dạng: JPG, PNG, WebP | Kích thước tối đa: 2 MB
                    </small>
                    
                    <?php if ($service): ?>
                        <div class="mt-3">
                            <p class="text-muted mb-2">Ảnh hiện tại:</p>
                            <img id="serviceImagePreview" src="<?= esc(upload_url($service['image_url'])) ?>" alt="<?= esc($service['name']) ?>"
                                 class="img-thumbnail" style="max-width: 200px;">
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card-footer bg-light">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-circle"></i> 
                    <?= $service ? 'Cập nhật' : 'Thêm dịch vụ' ?>
                </button>
                <a href="<?= site_url('admin/services') ?>" class="btn btn-secondary ms-2">
                    <i class="bi bi-arrow-left"></i> Quay lại
                </a>
            </div>
        </form>
    </div>
</div>

<script>
function toggleStockField() {
    const select = document.getElementById('is_inventory');
    const field = document.getElementById('stockField');
    field.style.display = select.value == 1 ? 'block' : 'none';
}
</script>
<?= $this->endSection() ?>

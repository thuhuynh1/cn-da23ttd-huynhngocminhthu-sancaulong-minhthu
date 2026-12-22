<?= $this->extend('layouts/layout_admin') ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item active">Bảng Giá</li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<h2 class="mb-4"><i class="bi bi-cash-coin"></i> Quản Lý Bảng Giá</h2>
<meta name="csrf-hash" content="<?= csrf_hash() ?>">
<meta name="csrf-name" content="<?= csrf_token() ?>">
<div id="priceMessage" class="alert d-none" role="alert"></div>

<div class="alert alert-info mb-4">
    <i class="bi bi-info-circle"></i>
    <strong>Hướng dẫn:</strong> Click vào ô giá để sửa. Giá được áp dụng cho đơn mới, đơn cũ giữ giá snapshot.
</div>

<?php foreach ($courts as $court): ?>
    <div class="card mb-4">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <strong>
                    <i class="bi bi-building"></i>
                    <?= esc($court['name']) ?> (<?= esc($court['code']) ?>)
                </strong>
                <?php if (!empty($missingPrices[$court['id']])): ?>
                    <span class="badge bg-danger">
                        <i class="bi bi-exclamation-circle"></i>
                        Thiếu <?= count($missingPrices[$court['id']]) ?> ô
                    </span>
                <?php else: ?>
                    <span class="badge bg-light text-success">
                        <i class="bi bi-check-circle"></i>
                        Đầy đủ
                    </span>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered price-table">
                    <thead class="table-light">
                        <tr>
                            <th colspan="2" class="text-center">Loại Khung</th>
                            <th class="text-center bg-primary text-white">Ngày Thường</th>
                            <th class="text-center bg-warning">Cuối Tuần</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Regular -->
                        <tr>
                            <td colspan="2">
                                <strong><i class="bi bi-sun"></i> Khung Giờ Thường (06:00-17:00)</strong>
                            </td>
                            <td class="text-center">
                                <input type="number" class="form-control form-control-sm price-input" 
                                       data-court="<?= $court['id'] ?>" data-category="regular" data-type="weekday"
                                       value="<?= $priceMatrix[$court['id']]['regular_weekday'] ?? '' ?>" 
                                       placeholder="0" min="0" step="1000">
                            </td>
                            <td class="text-center">
                                <input type="number" class="form-control form-control-sm price-input" 
                                       data-court="<?= $court['id'] ?>" data-category="regular" data-type="weekend"
                                       value="<?= $priceMatrix[$court['id']]['regular_weekend'] ?? '' ?>" 
                                       placeholder="0" min="0" step="1000">
                            </td>
                        </tr>

                        <!-- Peak -->
                        <tr>
                            <td colspan="2">
                                <strong><i class="bi bi-moon"></i> Khung Giờ Cao Điểm (17:00-22:00)</strong>
                            </td>
                            <td class="text-center">
                                <input type="number" class="form-control form-control-sm price-input" 
                                       data-court="<?= $court['id'] ?>" data-category="peak" data-type="weekday"
                                       value="<?= $priceMatrix[$court['id']]['peak_weekday'] ?? '' ?>" 
                                       placeholder="0" min="0" step="1000">
                            </td>
                            <td class="text-center">
                                <input type="number" class="form-control form-control-sm price-input" 
                                       data-court="<?= $court['id'] ?>" data-category="peak" data-type="weekend"
                                       value="<?= $priceMatrix[$court['id']]['peak_weekend'] ?? '' ?>" 
                                       placeholder="0" min="0" step="1000">
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <small class="text-muted d-block mt-2">
                Đơn vị: VND (Việt Nam Đồng)
            </small>
        </div>
    </div>
<?php endforeach; ?>

<style>
.price-input {
    text-align: center;
    font-weight: bold;
}

.price-input:focus {
    background-color: #fff3cd;
}

.price-table {
    margin-bottom: 0;
}

.price-table th {
    vertical-align: middle;
    padding: 1rem;
}

.price-table td {
    vertical-align: middle;
    padding: 0.75rem;
}
</style>

<script>
document.querySelectorAll('.price-input').forEach(input => {
    input.addEventListener('change', async function() {
        const courtId = this.dataset.court;
        const category = this.dataset.category;
        const type = this.dataset.type;
        const price = this.value;
        const form = new URLSearchParams({
            court_id: courtId,
            slot_category: category,
            day_type: type,
            price: price,
        });
        form.set(document.querySelector('meta[name="csrf-name"]').content,
            document.querySelector('meta[name="csrf-hash"]').content);
        const message = document.getElementById('priceMessage');
        try {
            const response = await fetch('<?= site_url('admin/prices/update') ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: form.toString(),
            });
            const data = await response.json();
            if (data.success) {
                this.style.backgroundColor = '#d4edda';
                message.className = 'alert alert-success';
                message.textContent = data.message || 'Cập nhật giá thành công!';
                if (data.csrf_name && data.csrf_hash) {
                    document.querySelector('meta[name="csrf-name"]').content = data.csrf_name;
                    document.querySelector('meta[name="csrf-hash"]').content = data.csrf_hash;
                }
                setTimeout(() => {
                    this.style.backgroundColor = '';
                    message.className = 'alert d-none';
                }, 1500);
            } else {
                message.className = 'alert alert-danger';
                message.textContent = data.error || 'Không thể cập nhật giá';
            }
        } catch (error) {
            message.className = 'alert alert-danger';
            message.textContent = 'Lỗi kết nối: ' + error.message;
        }
    });
});
</script>
<?= $this->endSection() ?>

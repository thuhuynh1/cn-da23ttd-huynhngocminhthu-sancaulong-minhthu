<?= $this->extend('layouts/layout_admin') ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item active">Cấu hình cơ sở</li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$formErrors = session()->getFlashdata('errors') ?? [];
$oldValues = old('config') ?? [];
$selectedBank = (string) ($oldValues['bank_id'] ?? $configs['bank_id'] ?? '');
$bankIsKnown = array_key_exists($selectedBank, $bankOptions);
$bankIsCustom = $selectedBank !== '' && ! $bankIsKnown;
$customBank = $oldValues['bank_id_custom'] ?? ($bankIsCustom ? $selectedBank : '');
$field = static function (string $key, string $label, string $type = 'text', string $extra = '') use ($configs, $formErrors, $oldValues): string {
    $value = $oldValues[$key] ?? $configs[$key] ?? '';
    if ($key === 'bank_account_name') {
        $value = normalize_bank_account_name((string) $value);
    } elseif ($key === 'bank_account_no') {
        $value = '';
    }
    $id = $key;
    return '<div class="mb-3"><label class="form-label fw-semibold" for="' . esc($id) . '">' . esc($label) . '</label>'
        . '<input class="form-control ' . form_error_class($key, $formErrors) . '" type="' . esc($type) . '" id="' . esc($id)
        . '" name="config[' . esc($key) . ']" value="' . esc($value) . '" ' . $extra . '>'
        . form_error_feedback($key, $formErrors) . '</div>';
};
$savedAccount = trim((string) ($configs['bank_account_no'] ?? ''));
$maskedAccount = $savedAccount === '' ? 'Chưa cấu hình' : '****' . substr($savedAccount, -4);
?>
<h1 class="h3 mb-3">Cấu hình cơ sở</h1>
<?= view('components/form_errors', ['errors' => $formErrors]) ?>

<form method="post" action="<?= site_url('admin/config/update') ?>" id="adminConfigForm" data-saved-bank-id="<?= esc($configs['bank_id'] ?? '', 'attr') ?>">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-6">
            <section class="card h-100">
                <h2 class="card-header h5 mb-0">Thông tin cơ sở</h2>
                <div class="card-body">
                    <?= $field('business_name', 'Tên cơ sở', 'text', 'maxlength="255" required') ?>
                    <?= $field('business_address', 'Địa chỉ', 'text', 'maxlength="255" required') ?>
                    <?= $field('business_phone', 'Số điện thoại', 'tel', 'maxlength="25" required') ?>
                    <?= $field('business_email', 'Email', 'email', 'maxlength="255" required') ?>
                    <?= $field('open_time', 'Giờ mở cửa', 'time', 'required') ?>
                    <?= $field('close_time', 'Giờ đóng cửa', 'time', 'required') ?>
                </div>
            </section>
        </div>
        <div class="col-lg-6">
            <section class="card h-100">
                <h2 class="card-header h5 mb-0">Giữ chỗ</h2>
                <div class="card-body">
                    <?= $field('hold_minutes', 'Thời gian giữ chỗ (phút)', 'number', 'min="1" step="1" required') ?>
                    <?= $field('hold_minutes_advance', 'Thời gian giữ chỗ cho đơn đặt trước (phút)', 'number', 'min="5" max="4320" step="1" required') ?>
                    <?= $field('advance_hours', 'Đặt trước từ (giờ)', 'number', 'min="5" max="4320" step="1" required') ?>
                    <?= $field('transfer_report_extend_minutes', 'Gia hạn khi khách báo đã chuyển khoản (phút)', 'number', 'min="5" max="4320" step="1" required') ?>
                </div>
            </section>
        </div>
        <div class="col-lg-6">
            <section class="card h-100">
                <h2 class="card-header h5 mb-0">Chống đặt giữ chỗ ảo</h2>
                <div class="card-body">
                    <?= $field('burst_slots_threshold', 'Số ô trong 10 phút để cảnh báo bất thường', 'number', 'min="1" max="100" step="1" required') ?>
                    <?= $field('max_future_slots_per_customer', 'Số khung giờ tương lai tối đa mỗi khách', 'number', 'min="1" max="100" step="1" required') ?>
                    <?= $field('cancel_block_threshold', 'Số lần hủy trước khi khóa đặt sân', 'number', 'min="1" max="100" step="1" required') ?>
                    <?= $field('cancel_block_days', 'Số ngày khóa sau nhiều lần hủy', 'number', 'min="1" max="365" step="1" required') ?>
                </div>
            </section>
        </div>
        <div class="col-lg-6">
            <section class="card h-100">
                <h2 class="card-header h5 mb-0">Chính sách hủy và thanh toán</h2>
                <div class="card-body">
                    <?= $field('min_cancel_hours', 'Thời gian hủy tối thiểu (giờ)', 'number', 'min="0" step="1" required') ?>
                    <?= $field('deposit_percent', 'Phần trăm đặt cọc', 'number', 'min="0" max="100" step="1" required') ?>
                    <?= $field('cancel_refund_full_hours', 'Thời gian hoàn đủ (giờ)', 'number', 'min="0" step="1" required') ?>
                    <?= $field('cancel_refund_partial_percent', 'Phần trăm hoàn khi hủy gần giờ', 'number', 'min="0" max="100" step="1" required') ?>
                    <?= $field('free_cancel_quota', 'Số lần hủy hoặc trả ô miễn giảm trong 30 ngày', 'number', 'min="0" max="100" step="1" required') ?>
                    <?= $field('low_stock_threshold', 'Ngưỡng cảnh báo tồn kho', 'number', 'min="0" step="1" required') ?>
                </div>
            </section>
        </div>
        <div class="col-12">
            <section class="card">
                <h2 class="card-header h5 mb-0">Thanh toán</h2>
                <div class="card-body row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-semibold" for="bank_id">Ngân hàng</label>
                        <select class="form-select <?= form_error_class('bank_id', $formErrors) ?>" id="bank_id" name="config[bank_id]">
                            <option value="" <?= $selectedBank === '' ? 'selected' : '' ?>>Chưa cấu hình</option>
                            <?php foreach ($bankOptions as $bin => $name): ?>
                                <option value="<?= esc($bin) ?>" <?= $selectedBank === (string) $bin ? 'selected' : '' ?>><?= esc($name) ?></option>
                            <?php endforeach; ?>
                            <option value="other" <?= $bankIsCustom ? 'selected' : '' ?>>Khác (nhập mã 6 số)</option>
                        </select>
                        <?= form_error_feedback('bank_id', $formErrors) ?>
                        <input class="form-control mt-2 <?= form_error_class('bank_id', $formErrors) ?>" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" id="bank_id_custom" name="config[bank_id_custom]" value="<?= esc($customBank) ?>" placeholder="Chưa cấu hình" aria-label="Mã BIN ngân hàng khác" <?= ! $bankIsCustom ? 'hidden' : '' ?>>
                    </div>
                    <div class="col-md-4">
                        <?= $field('bank_account_no', 'Số tài khoản', 'text', 'inputmode="numeric" pattern="[0-9]{6,19}" minlength="6" maxlength="19" placeholder="Chưa cấu hình" autocomplete="off"') ?>
                        <small class="form-text text-muted">Đang lưu: <span id="savedBankAccount"><?= esc($maskedAccount) ?></span></small>
                    </div>
                    <div class="col-md-4"><?= $field('bank_account_name', 'Tên chủ tài khoản', 'text', 'maxlength="255" placeholder="Chưa cấu hình"') ?></div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" value="1" id="clear_bank_account" name="clear_bank_account">
                            <label class="form-check-label" for="clear_bank_account">Xóa thông tin tài khoản nhận tiền</label>
                        </div>
                        <div class="form-check mt-2">
                            <input class="form-check-input <?= form_error_class('confirm_bank_account', $formErrors) ?>" type="checkbox" value="1" id="confirm_bank_account" name="confirm_bank_account">
                            <label class="form-check-label" for="confirm_bank_account">Tôi xác nhận đây là tài khoản của cơ sở</label>
                            <?php if (isset($formErrors['confirm_bank_account'])): ?>
                                <div class="invalid-feedback" id="confirm_bank_account-error"><?= esc($formErrors['confirm_bank_account']) ?></div>
                            <?php else: ?>
                                <div class="invalid-feedback" id="confirm_bank_account-error" hidden></div>
                            <?php endif; ?>
                        </div>
                        
                    </div>
                </div>
            </section>
        </div>
        <div class="col-12">
            <section class="card">
                <h2 class="card-header h5 mb-0">Thông báo qua email</h2>
                <div class="card-body row align-items-end">
                    <div class="col-md-6 mb-3">
                        <input type="hidden" name="config[notify_email_enabled]" value="0">
                        <div class="form-check form-switch">
                            <input class="form-check-input <?= form_error_class('notify_email_enabled', $formErrors) ?>"
                                   type="checkbox" role="switch" id="notify_email_enabled" name="config[notify_email_enabled]"
                                   value="1" <?= (string) ($oldValues['notify_email_enabled'] ?? $configs['notify_email_enabled'] ?? '0') === '1' ? 'checked' : '' ?>>
                            <label class="form-check-label fw-semibold" for="notify_email_enabled">Gửi email cho nhân viên và quản trị viên</label>
                        </div>
                        <?= form_error_feedback('notify_email_enabled', $formErrors) ?>
                        <small class="form-text text-muted">Không gửi email cho khách hàng. Cấu hình người gửi và SMTP trong tệp .env.</small>
                    </div>
                    <div class="col-md-6">
                        <?= $field('notify_email_max_per_hour', 'Số thư tối đa mỗi người nhận trong một giờ', 'number', 'min="0" max="500" step="1" required') ?>
                        <small class="form-text text-muted">Đặt 0 để tạm ngừng gửi email thông báo.</small>
                    </div>
                </div>
            </section>
        </div>
    </div>
    <div class="mt-3">
        <button type="submit" class="btn btn-success"><i class="bi bi-save"></i> Lưu tất cả</button>
    </div>
</form>
<script>
const bankSelect = document.getElementById('bank_id');
const customBankInput = document.getElementById('bank_id_custom');
const accountInput = document.getElementById('bank_account_no');
const clearBankAccount = document.getElementById('clear_bank_account');
const confirmBankAccount = document.getElementById('confirm_bank_account');
const configForm = document.getElementById('adminConfigForm');
const confirmationError = document.getElementById('confirm_bank_account-error');
bankSelect?.addEventListener('change', () => {
    const isCustom = bankSelect.value === 'other';
    customBankInput.hidden = !isCustom;
    customBankInput.required = isCustom;
});
customBankInput.required = bankSelect?.value === 'other';
configForm?.addEventListener('submit', event => {
    const bankId = bankSelect.value === 'other' ? customBankInput.value.trim() : bankSelect.value;
    const bankChanged = bankId !== (configForm.dataset.savedBankId || '')
        || accountInput.value.trim() !== ''
        || clearBankAccount.checked;
    if (bankChanged && !confirmBankAccount.checked) {
        event.preventDefault();
        confirmBankAccount.classList.add('is-invalid');
        if (confirmationError) confirmationError.hidden = false;
        confirmBankAccount.focus();
    }
});
</script>
<?= $this->endSection() ?>

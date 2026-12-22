<?= $this->extend('layouts/layout_admin') ?>

<?= $this->section('content') ?>
<div class="container py-4">
    <h1 class="h3 mb-3">Thanh toán đơn <?= esc($booking['code']) ?></h1>
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <section class="card h-100">
                <div class="card-body">
                    <h2 class="h5">Thông tin khách hàng</h2>
                    <div><?= esc($customer['full_name'] ?? '') ?></div>
                    <div><?= esc($customer['phone'] ?? '') ?></div>
                    <?php if (! str_ends_with((string) ($customer['email'] ?? ''), '@guest.local')): ?>
                        <div><?= esc($customer['email'] ?? '') ?></div>
                    <?php endif; ?>
                </div>
            </section>
        </div>
        <div class="col-md-6">
            <section class="card h-100">
                <div class="card-body">
                    <h2 class="h5">Thanh toán</h2>
                    <div>Tổng đơn: <strong><?= esc(format_vnd($booking['total_amount'])) ?></strong></div>
                    <div>Trạng thái thanh toán: <strong class="badge status-<?= esc($paymentSummary['status'], 'attr') ?>"><?= esc(label_thanhtoan($paymentSummary['status'], $paymentSummary['paid'])) ?></strong></div>
                    <div>Đã thu: <strong><?= esc(format_vnd($paid)) ?></strong></div>
                    <div>Còn phải thu: <strong><?= $remaining > 0 ? esc(format_vnd($remaining)) : '—' ?></strong></div>
                </div>
            </section>
        </div>
    </div>
    <?php if (! empty($transferReport['reported_at'])): ?>
        <div class="alert alert-warning">
            <strong>Khách báo chuyển khoản lúc <?= esc(format_datetime_vi($transferReport['reported_at'])) ?></strong>
            <div>Mã/4 số cuối: <?= $transferReport['reference'] !== null && $transferReport['reference'] !== '' ? esc($transferReport['reference']) : 'Không cung cấp' ?></div>
            <div>Hạn giữ chỗ: <?= esc(format_datetime_vi($booking['hold_expires_at'] ?? null)) ?></div>
        </div>
    <?php endif; ?>

    <?php if ($remaining <= 0): ?>
        <div class="alert alert-info">Đơn không còn khoản phải thu.</div>
    <?php else: ?>
        <div class="row g-4 payment-entry-layout">
            <div class="col-12 col-lg-6">
                <form method="post" action="<?= site_url('admin/payments/save') ?>" class="card card-body h-100">
                    <?= csrf_field() ?>
                    <input type="hidden" name="booking_id" value="<?= esc($booking['id']) ?>">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label" for="payment_type">Loại thanh toán</label>
                            <select class="form-select" name="payment_type" id="payment_type" required>
                                <option value="deposit" <?= $paid < $depositRequired ? 'selected' : '' ?>><?= esc(label_payment_type('deposit')) ?></option>
                                <option value="payment" <?= $paid >= $depositRequired ? 'selected' : '' ?>><?= esc(label_payment_type('payment')) ?></option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="method">Phương thức</label>
                            <select class="form-select" name="method" id="method" required>
                                <option value="transfer"><?= esc(label_payment_method('transfer')) ?></option>
                                <option value="cash"><?= esc(label_payment_method('cash')) ?></option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="amount">Số tiền</label>
                            <input class="form-control" type="number" min="1" max="<?= esc((int) $remaining) ?>" step="1" name="amount" id="amount" value="<?= esc((int) ($qrAmount ?? $remaining)) ?>" required>
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="form-label" for="reference_code">Mã giao dịch (nếu có)</label>
                        <input class="form-control" type="text" maxlength="100" name="reference_code" id="reference_code">
                    </div>
                    <div class="d-flex flex-wrap gap-2 mt-auto pt-3">
                        <button class="btn btn-success">Xác nhận đã nhận tiền</button>
                        <a class="btn btn-outline-secondary" href="<?= site_url('admin/bookings/' . $booking['id']) ?>">Quay lại đơn</a>
                    </div>
                </form>
            </div>
            <div class="col-12 col-lg-6">
                <?php if ($qrPayload !== null): ?>
                    <?= view('components/order_qr', [
                        'bookingId' => $booking['id'],
                        'bookingCode' => $booking['code'],
                        'payload' => $qrPayload,
                        'amount' => $qrAmount,
                        'config' => $config,
                        'endpoint' => site_url('admin/payments/' . $booking['id'] . '/qr'),
                    ]) ?>
                <?php else: ?>
                    <?= view('components/payment_not_configured', ['isStaff' => true, 'config' => $config]) ?>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
<script>
const amountInput = document.getElementById('amount');
const qrContainer = document.querySelector('.order-qr');
let qrRequest;
let qrTimer;
amountInput?.addEventListener('input', () => {
    clearTimeout(qrTimer);
    qrTimer = setTimeout(async () => {
        if (!qrContainer) return;
        qrRequest?.abort();
        qrRequest = new AbortController();
        const error = qrContainer.querySelector('.order-qr__error');
        try {
            const query = new URLSearchParams({amount: amountInput.value});
            const response = await fetch(`${qrContainer.dataset.endpoint}?${query}`, {signal: qrRequest.signal});
            const data = await response.json();
            if (!response.ok) throw new Error(data.error || 'Không thể cập nhật mã QR.');
            if (typeof window.updateOrderQr !== 'function'
                || !window.updateOrderQr(qrContainer, data.payload, data.amount, data.content)) {
                throw new Error('Không thể dựng mã QR. Vui lòng dùng thông tin chuyển khoản bên dưới.');
            }
        } catch (exception) {
            if (exception.name === 'AbortError') return;
            error.textContent = exception.message;
        }
    }, 250);
});
</script>
<?= $this->endSection() ?>

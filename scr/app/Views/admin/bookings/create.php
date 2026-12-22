<?= $this->extend('layouts/layout_admin') ?>

<?= $this->section('content') ?>
<?php
$formErrors = session()->getFlashdata('errors') ?? [];
$timezone = new DateTimeZone(site_config('timezone', 'Asia/Ho_Chi_Minh'));
$today = (new DateTimeImmutable('today', $timezone))->format('Y-m-d');
$oldSlots = json_decode((string) old('slots', '[]'), true);
$oldSlots = is_array($oldSlots) ? array_values(array_filter($oldSlots, 'is_array')) : [];
$oldFirstSlot = is_array($oldSlots) ? ($oldSlots[0] ?? []) : [];
$selectedSlotIds = array_map(static fn (array $slot): int => (int) ($slot['slot_id'] ?? 0), $oldSlots);
if ($selectedSlot > 0) {
    $selectedSlotIds[] = $selectedSlot;
}
?>
<div class="container py-4">
    <h1 class="h3 mb-3">Tạo đơn đặt hộ</h1>
    <?= view('components/form_errors', ['errors' => $formErrors]) ?>
    <form method="post" action="<?= site_url('admin/bookings/store') ?>" class="card card-body" id="staffBookingForm">
        <?= csrf_field() ?>
        <div class="mb-3 position-relative">
            <label class="form-label" for="customer_search">Tìm khách hàng có sẵn theo tên hoặc số điện thoại</label>
            <input class="form-control" type="search" id="customer_search" autocomplete="off" placeholder="Nhập ít nhất 2 ký tự" value="<?= esc((int) old('customer_id') > 0 ? old('full_name') . ' · ' . old('phone') : '') ?>">
            <input type="hidden" name="customer_id" id="customer_id" value="<?= esc(old('customer_id', '')) ?>">
            <div class="list-group position-absolute w-100 shadow fetch-list" id="customerResults" aria-live="polite" aria-busy="false" style="z-index: 5; display:none"></div>
            <div class="form-text" id="selectedCustomer"></div>
        </div>
        <div class="row g-3 mb-3" id="guestFields">
            <div class="col-md-6">
                <label class="form-label" for="full_name">Họ và tên khách mới</label>
                <input class="form-control <?= isset($formErrors['full_name']) ? 'is-invalid' : '' ?>" type="text" maxlength="150" id="full_name" name="full_name" value="<?= esc(old('full_name')) ?>" <?= (int) old('customer_id') > 0 ? 'disabled' : '' ?>>
                <?php if (isset($formErrors['full_name'])): ?><div class="invalid-feedback"><?= esc($formErrors['full_name']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="phone">Số điện thoại khách mới</label>
                <input class="form-control <?= isset($formErrors['phone']) ? 'is-invalid' : '' ?>" type="tel" inputmode="numeric" pattern="0[0-9]{9}" id="phone" name="phone" value="<?= esc(old('phone')) ?>" <?= (int) old('customer_id') > 0 ? 'disabled' : '' ?>>
                <?php if (isset($formErrors['phone'])): ?><div class="invalid-feedback"><?= esc($formErrors['phone']) ?></div><?php endif; ?>
            </div>
        </div>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="court_id">Sân</label>
                <select class="form-select <?= isset($formErrors['court_id']) ? 'is-invalid' : '' ?>" id="court_id" required>
                    <option value="">Chọn sân</option>
                    <?php foreach ($courts as $court): ?>
                        <option value="<?= esc($court['id']) ?>" <?= (int) old('court_id', $oldFirstSlot['court_id'] ?? $selectedCourt) === (int) $court['id'] ? 'selected' : '' ?>><?= esc($court['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($formErrors['court_id'])): ?><div class="invalid-feedback"><?= esc($formErrors['court_id']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="slot_date">Ngày đặt</label>
                <input class="form-control <?= isset($formErrors['date']) ? 'is-invalid' : '' ?>" type="date" id="slot_date" min="<?= esc($today) ?>" value="<?= esc(old('date', $oldFirstSlot['date'] ?? ($selectedDate ?: $today))) ?>" required>
                <?php if (isset($formErrors['date'])): ?><div class="invalid-feedback"><?= esc($formErrors['date']) ?></div><?php endif; ?>
            </div>
        </div>
        <div class="mt-4">
            <h2 class="h5">Chọn một hoặc nhiều khung giờ</h2>
            <p class="small text-muted mb-2">Giá được tính từ cấu hình sân và ngày. Khung giờ đã đặt, đang giữ chỗ, đóng cửa hoặc đã qua sẽ không chọn được.</p>
            <div id="slotError" class="invalid-feedback d-block" <?= isset($formErrors['slots']) ? '' : 'hidden' ?>><?= esc($formErrors['slots'] ?? '') ?></div>
            <div id="availabilityMessage" class="text-muted py-2">Chọn sân và ngày để tải lịch.</div>
            <div id="availabilitySlots" class="staff-slot-grid" aria-live="polite" aria-busy="false"></div>
        </div>
        <input type="hidden" name="slots" id="slots" value="<?= esc(old('slots', '')) ?>">
        <div class="mt-3 mb-3">
            <label class="form-label" for="source">Nguồn đặt</label>
            <select class="form-select <?= isset($formErrors['source']) ? 'is-invalid' : '' ?>" id="source" name="source">
                <option value="counter" <?= old('source', 'counter') === 'counter' ? 'selected' : '' ?>>Tại quầy</option>
                <option value="phone" <?= old('source') === 'phone' ? 'selected' : '' ?>>Điện thoại</option>
            </select>
            <?php if (isset($formErrors['source'])): ?><div class="invalid-feedback"><?= esc($formErrors['source']) ?></div><?php endif; ?>
        </div>
        <div class="mb-3">
            <label class="form-label" for="note">Ghi chú</label>
            <textarea class="form-control <?= isset($formErrors['note']) ? 'is-invalid' : '' ?>" id="note" name="note" maxlength="500"><?= esc(old('note')) ?></textarea>
            <?php if (isset($formErrors['note'])): ?><div class="invalid-feedback"><?= esc($formErrors['note']) ?></div><?php endif; ?>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-3">
            <button class="btn btn-success" type="submit">Trống · Đặt hộ</button>
            <strong>Tổng tạm tính: <span id="bookingTotal">0 ₫</span></strong>
            <a class="btn btn-outline-secondary" href="<?= site_url('admin/bookings') ?>">Hủy</a>
        </div>
    </form>
</div>
<script>
(() => {
    const form = document.getElementById('staffBookingForm');
    const court = document.getElementById('court_id');
    const date = document.getElementById('slot_date');
    const grid = document.getElementById('availabilitySlots');
    const hiddenSlots = document.getElementById('slots');
    const customerId = document.getElementById('customer_id');
    const customerSearch = document.getElementById('customer_search');
    const customerResults = document.getElementById('customerResults');
    const guestFields = document.getElementById('guestFields');
    const fullName = document.getElementById('full_name');
    const phone = document.getElementById('phone');
    const selectedCustomer = document.getElementById('selectedCustomer');
    const selected = new Map();
    const initialSelected = <?= json_encode(array_values(array_unique($selectedSlotIds)), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    let autoSelect = initialSelected.slice();
    let requestId = 0;

    try {
        const oldSlots = JSON.parse(hiddenSlots.value || '[]');
        oldSlots.forEach(slot => selected.set(`${slot.court_id}:${slot.slot_id}:${slot.date}`, slot));
    } catch (error) {
        hiddenSlots.value = '';
    }

    function syncSlots() {
        hiddenSlots.value = JSON.stringify(Array.from(selected.values()));
        document.getElementById('slotError').hidden = selected.size > 0;
        const total = Array.from(selected.values()).reduce((sum, slot) => sum + Number(slot.price || 0), 0);
        document.getElementById('bookingTotal').textContent = total.toLocaleString('vi-VN') + ' ₫';
    }

    async function loadAvailability() {
        grid.replaceChildren();
        if (!court.value || !date.value) {
            grid.classList.remove('is-loading');
            grid.setAttribute('aria-busy', 'false');
            document.getElementById('availabilityMessage').textContent = 'Chọn sân và ngày để tải lịch.';
            return;
        }
        selected.clear();
        syncSlots();
        const currentRequest = ++requestId;
        document.getElementById('availabilityMessage').textContent = 'Đang tải khung giờ...';
        grid.classList.add('is-loading');
        grid.setAttribute('aria-busy', 'true');
        try {
            const url = new URL('<?= site_url('admin/bookings/availability') ?>');
            url.searchParams.set('court_id', court.value);
            url.searchParams.set('date', date.value);
            const response = await fetch(url);
            const data = await response.json();
            if (!response.ok || !data.success) throw new Error(data.error || 'Không thể tải lịch.');
            if (currentRequest !== requestId) return;
            grid.classList.remove('is-loading');
            grid.setAttribute('aria-busy', 'false');
            const slots = data.court?.slots || [];
            document.getElementById('availabilityMessage').textContent = slots.length ? 'Chọn các khung giờ còn trống:' : 'Không có khung giờ phù hợp.';
            slots.forEach(slot => {
                const bookingStatus = slot.booking?.b_status;
                const held = ['pending_payment', 'reserved'].includes(bookingStatus);
                const available = slot.status === 'available';
                const ongoing = available && slot.is_ongoing === true;
                const label = available ? 'Trống' : (slot.status === 'closed' ? 'Đóng cửa' : (slot.status === 'past' ? 'Đã qua giờ' : (held ? 'Đang giữ chỗ' : 'Đã đặt')));
                const button = document.createElement('button');
                button.type = 'button';
                button.className = `staff-slot ${available ? 'available' : 'blocked'} ${slot.status}`;
                button.disabled = !available;
                button.setAttribute('aria-label', `${slot.start_time.slice(0, 5)}–${slot.end_time.slice(0, 5)}: ${label}${ongoing ? ', Đang diễn ra' : ''}`);
                const time = document.createElement('span');
                time.className = 'slot-time';
                time.textContent = `${slot.start_time.slice(0, 5)}–${slot.end_time.slice(0, 5)}`;
                button.appendChild(time);
                const state = document.createElement('span');
                state.className = 'slot-state';
                state.textContent = label;
                button.appendChild(state);
                if (ongoing) {
                    const ongoingLabel = document.createElement('small');
                    ongoingLabel.className = 'slot-ongoing-label';
                    ongoingLabel.textContent = 'Đang diễn ra';
                    button.appendChild(ongoingLabel);
                }
                if (slot.price !== null) {
                    const price = document.createElement('span');
                    price.className = 'slot-price';
                    price.textContent = Number(slot.price).toLocaleString('vi-VN') + ' ₫';
                    button.appendChild(price);
                }
                if (available) {
                    button.addEventListener('click', () => {
                        const key = `${court.value}:${slot.slot_id}:${date.value}`;
                        if (selected.has(key)) {
                            selected.delete(key);
                            button.classList.remove('selected');
                        } else {
                            selected.set(key, {court_id: Number(court.value), slot_id: Number(slot.slot_id), date: date.value, price: Number(slot.price || 0)});
                            button.classList.add('selected');
                        }
                        syncSlots();
                    });
                    if (autoSelect.includes(Number(slot.slot_id))) button.click();
                }
                grid.appendChild(button);
            });
            autoSelect = [];
        } catch (error) {
            if (currentRequest === requestId) {
                grid.classList.remove('is-loading');
                grid.setAttribute('aria-busy', 'false');
                document.getElementById('availabilityMessage').textContent = error.message;
            }
        }
    }

    let searchTimer;
    customerSearch.addEventListener('input', () => {
        customerId.value = '';
        selectedCustomer.textContent = '';
        guestFields.hidden = false;
        fullName.disabled = false;
        phone.disabled = false;
        clearTimeout(searchTimer);
        const term = customerSearch.value.trim();
        if (term.length < 2) {
            customerResults.replaceChildren();
            customerResults.classList.remove('is-loading');
            customerResults.setAttribute('aria-busy', 'false');
            customerResults.style.display = 'none';
            return;
        }
        searchTimer = setTimeout(async () => {
            customerResults.replaceChildren();
            customerResults.classList.add('is-loading');
            customerResults.setAttribute('aria-busy', 'true');
            customerResults.style.display = 'block';
            try {
                const url = new URL('<?= site_url('admin/bookings/customers') ?>');
                url.searchParams.set('q', term);
                const response = await fetch(url);
                const data = await response.json();
                customerResults.classList.remove('is-loading');
                customerResults.setAttribute('aria-busy', 'false');
                customerResults.replaceChildren();
                (data.customers || []).forEach(customer => {
                    const option = document.createElement('button');
                    option.type = 'button';
                    option.className = 'list-group-item list-group-item-action';
                    option.textContent = `${customer.full_name} · ${customer.phone}`;
                    option.addEventListener('click', () => {
                        customerId.value = customer.id;
                        customerSearch.value = option.textContent;
                        fullName.value = customer.full_name;
                        phone.value = customer.phone;
                        fullName.disabled = true;
                        phone.disabled = true;
                        selectedCustomer.textContent = 'Đã chọn khách hàng hiện có.';
                        customerResults.style.display = 'none';
                    });
                    customerResults.appendChild(option);
                });
                customerResults.style.display = customerResults.childElementCount ? 'block' : 'none';
            } catch (error) {
                customerResults.replaceChildren();
                customerResults.classList.remove('is-loading');
                customerResults.setAttribute('aria-busy', 'false');
                customerResults.style.display = 'none';
            }
        }, 250);
    });

    form.addEventListener('submit', event => {
        syncSlots();
        if (selected.size === 0) {
            event.preventDefault();
            document.getElementById('slotError').textContent = 'Vui lòng chọn ít nhất một khung giờ còn trống.';
            document.getElementById('slotError').hidden = false;
        }
        fullName.disabled = false;
        phone.disabled = false;
    });
    court.addEventListener('change', loadAvailability);
    date.addEventListener('change', loadAvailability);
    loadAvailability();
})();
</script>
<?= $this->endSection() ?>

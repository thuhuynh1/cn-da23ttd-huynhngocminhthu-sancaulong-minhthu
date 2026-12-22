<?= $this->extend('layouts/layout_customer') ?>

<?= $this->section('title') ?>
Lịch Trống - Đặt Sân Cầu Lông
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="container py-5">
    <div class="row">
        <!-- Left: Date & Court Selection -->
        <div class="col-lg-3">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <strong><i class="bi bi-calendar-range"></i> Chọn Ngày</strong>
                </div>
                <div class="card-body">
                    <!-- Date Picker -->
                    <input 
                        type="date" 
                        id="bookingDate" 
                        class="form-control form-control-lg mb-3"
                        min="<?= esc($today) ?>"
                        max="<?= esc($maxDate) ?>"
                        value="<?= esc($selectedDate) ?>"
                    >

                    <!-- Court Filter (Tùy chọn) -->
                    <label class="form-label"><strong>Lọc Sân (Tùy Chọn)</strong></label>
                    <div class="form-check" id="courtFilter">
                        <div class="form-check">
                                            <input class="form-check-input court-checkbox" type="checkbox" id="courtAll" <?= $selectedCourtId === 0 ? 'checked' : '' ?>>
                            <label class="form-check-label" for="courtAll">Tất Cả Sân</label>
                        </div>
                        <?php foreach ($courts as $court): ?>
                            <div class="form-check">
                                <input class="form-check-input court-checkbox" type="checkbox" value="<?= $court['id'] ?>" id="court_<?= $court['id'] ?>" <?= (int) $selectedCourtId === (int) $court['id'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="court_<?= $court['id'] ?>">
                                    <?= esc($court['name']) ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Refresh Button -->
                    <button class="btn btn-primary btn-sm w-100 mt-3" id="refreshBtn">
                        <i class="bi bi-arrow-clockwise"></i> Cập Nhật
                    </button>
                </div>
            </div>

            <!-- Selected Slots Info -->
            <div class="card shadow-sm mt-3" id="selectedSlotsSummary" style="display: none;">
                <div class="card-header bg-success text-white">
                    <strong>Khung Giờ Đã Chọn</strong>
                </div>
                <div class="card-body">
                    <div id="selectedSlotsList"></div>
                    <hr>
                    <div class="mb-2">
                        <strong>Tổng Tiền Tạm Tính:</strong>
                        <h4 id="totalPrice" class="text-success">0 VND</h4>
                    </div>
                    <textarea class="form-control form-control-sm mb-2" id="bookingNote" placeholder="Ghi chú (tùy chọn)..." rows="3"></textarea>

                    <?php if ($currentUser): ?>
                        <button class="btn btn-success w-100" id="confirmBookingBtn">
                            <i class="bi bi-check-circle"></i> Xác Nhận Đặt Sân
                        </button>
                    <?php else: ?>
                        <a href="<?= site_url('auth/login') ?>" class="btn btn-warning w-100">
                            <i class="bi bi-box-arrow-in-right"></i> Đăng Nhập Để Đặt
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Right: Availability Grid -->
        <div class="col-lg-9">
            <div class="d-flex flex-wrap gap-2 mb-3" aria-label="Chú thích trạng thái khung giờ">
                <span class="badge calendar-legend available">Trống · chọn được</span>
                <span class="badge calendar-legend booked">Đã đặt</span>
                <span class="badge calendar-legend held">Đang giữ chỗ</span>
                <span class="badge calendar-legend closed">Đóng cửa / bảo trì</span>
                <span class="badge calendar-legend past">Đã qua giờ</span>
            </div>
            <div id="loadingSpinner" class="text-center py-5" style="display: none;">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Đang tải...</span>
                </div>
                <p class="text-muted mt-3">Đang tải lịch trống...</p>
            </div>

            <div class="availability-grid-scroll">
                <div id="availabilityGrid" aria-live="polite" aria-busy="false"></div>
            </div>

            <div id="noData" class="alert alert-info mt-4" style="display: none;">
                <i class="bi bi-info-circle"></i> Vui lòng chọn ngày để xem lịch trống.
            </div>

            <div id="errorMessage" class="alert alert-danger mt-4" style="display: none;"></div>
        </div>
    </div>
</div>

<!-- Booking Confirmation Modal -->
<div class="modal fade" id="confirmModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Xác Nhận Đặt Sân</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p><strong>Ngày:</strong> <span id="confirmDate"></span></p>
                <p><strong>Khung Giờ:</strong> <span id="confirmSlots"></span></p>
                <p><strong>Tổng Tiền:</strong> <span id="confirmPrice" class="text-success fw-bold"></span></p>
                <p class="text-muted small">
                    <i class="bi bi-info-circle"></i>
                    <span id="confirmHoldUntil">Đang tính thời gian giữ chỗ...</span>
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-success" id="finalConfirmBtn">
                    <i class="bi bi-check-circle"></i> Xác Nhận
                </button>
            </div>
        </div>
    </div>
</div>

<div hidden><?= csrf_field() ?></div>
<script>
async function calendarPost(url, formData, csrfName) {
    let retried = false;
    while (true) {
        formData.set(csrfName, document.querySelector('input[name="' + csrfName + '"]')?.value || '<?= csrf_hash() ?>');
        const response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
            body: formData
        });
        let data = null;
        try { data = await response.json(); } catch (error) {}
        if (data?.csrf_token) {
            document.querySelectorAll('input[name="' + csrfName + '"]').forEach(input => input.value = data.csrf_token);
        }
        if (response.status === 419 && ! retried) {
            retried = true;
            continue;
        }
        return {response, data};
    }
}

const calendarApp = {
    selectedSlots: [], // [{court_id, slot_id, date}, ...]
    returnSelection: {
        courtId: Number(new URLSearchParams(location.search).get('court_id') || 0),
        slotId: Number(new URLSearchParams(location.search).get('slot_id') || 0)
    },
    isLoggedIn: <?= $currentUser ? 'true' : 'false' ?>,
    
    init() {
        const requestedDate = new URLSearchParams(location.search).get('date');
        if (requestedDate) document.getElementById('bookingDate').value = requestedDate;
        document.getElementById('bookingDate').addEventListener('change', () => this.loadAvailability());
        document.getElementById('refreshBtn').addEventListener('click', () => this.loadAvailability());
        document.getElementById('confirmBookingBtn')?.addEventListener('click', () => this.showConfirmModal());
        document.getElementById('finalConfirmBtn').addEventListener('click', () => this.submitBooking());
        
        // Court filter
        document.getElementById('courtAll').addEventListener('change', (e) => {
            const checkboxes = document.querySelectorAll('.court-checkbox:not(#courtAll)');
            checkboxes.forEach(cb => cb.checked = e.target.checked);
        });

        document.querySelectorAll('.court-checkbox:not(#courtAll)').forEach(cb => {
            cb.addEventListener('change', () => {
                const allChecked = Array.from(document.querySelectorAll('.court-checkbox:not(#courtAll)')).every(c => c.checked);
                document.getElementById('courtAll').checked = allChecked;
            });
        });

        this.loadAvailability();
    },

    loadAvailability() {
        const date = document.getElementById('bookingDate').value;
        const selectedCourts = Array.from(document.querySelectorAll('.court-checkbox:not(#courtAll):checked'))
            .map(cb => cb.value)
            .join(',');

        this.showLoading(true);
        document.getElementById('errorMessage').style.display = 'none';
        
        const url = `<?= site_url('calendar/availability') ?>?date=${date}&courts=${selectedCourts}`;
        console.log('Loading availability:', url);

        fetch(url, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then(r => {
                if (!r.ok) {
                    throw new Error(`HTTP ${r.status}: ${r.statusText}`);
                }
                return r.json();
            })
            .then(data => {
                console.log('Availability response:', data);
                if (!data.success) {
                    throw new Error(data.error || 'Unknown error');
                }
                this.renderAvailability(data);
            })
            .catch(err => {
                console.error('Error loading availability:', err);
                document.getElementById('errorMessage').textContent = 'Lỗi: ' + err.message;
                document.getElementById('errorMessage').style.display = 'block';
            })
            .finally(() => this.showLoading(false));
    },

    renderAvailability(data) {
        const grid = document.getElementById('availabilityGrid');
        grid.innerHTML = '';

        data.availability.forEach(courtData => {
            const courtDiv = document.createElement('div');
            courtDiv.className = 'court-section';

            // Court Header
            const header = document.createElement('div');
            header.className = 'court-name';
            header.textContent = courtData.court_name;
            courtDiv.appendChild(header);

            if (courtData.status === 'closed') {
                const closedMsg = document.createElement('div');
                closedMsg.className = 'alert alert-secondary py-2';
                closedMsg.textContent = 'Sân đóng cửa hoặc bảo trì trong ngày này.';
                courtDiv.appendChild(closedMsg);
            }

            const slotsDiv = document.createElement('div');
            slotsDiv.className = 'availability-slots';
            courtData.slots.forEach(slot => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    const bookingStatus = slot.booking?.b_status;
                    const status = slot.status;
                    const held = status === 'held';
                    const ongoing = status === 'available' && slot.is_ongoing === true;
                    const state = status === 'available' ? (ongoing ? 'Trống, Đang diễn ra' : 'Trống') : (held ? 'Đang giữ chỗ' : (status === 'closed' ? 'Đóng cửa / bảo trì' : (status === 'past' ? 'Đã qua giờ' : 'Đã đặt')));
                    btn.className = `slot-btn ${status}`;
                    btn.disabled = status !== 'available';
                    btn.setAttribute('aria-label', `${slot.start_time.slice(0, 5)}–${slot.end_time.slice(0, 5)}: ${state}`);
                    const time = document.createElement('span');
                    time.textContent = `${slot.start_time.slice(0, 5)} – ${slot.end_time.slice(0, 5)}`;
                    btn.appendChild(time);
                    const stateLabel = document.createElement('span');
                    stateLabel.className = 'slot-state';
                    stateLabel.textContent = status === 'available' ? 'Trống' : state;
                    btn.appendChild(stateLabel);
                    if (ongoing) {
                        const ongoingLabel = document.createElement('small');
                        ongoingLabel.className = 'slot-ongoing-label';
                        ongoingLabel.textContent = 'Đang diễn ra';
                        btn.appendChild(ongoingLabel);
                    }
                    if (slot.price != null) {
                        const price = document.createElement('span');
                        price.className = 'slot-price';
                        price.textContent = Number(slot.price).toLocaleString('vi-VN') + ' VND';
                        btn.appendChild(price);
                    }

                    if (status === 'available') {
                        btn.addEventListener('click', () => {
                            if (!this.isLoggedIn) {
                                const returnPath = `/calendar?date=${encodeURIComponent(data.date)}&court_id=${encodeURIComponent(courtData.court_id)}&slot_id=${encodeURIComponent(slot.slot_id)}`;
                                window.location.href = `<?= site_url('auth/login') ?>?redirect=${encodeURIComponent(returnPath)}`;
                                return;
                            }
                            this.toggleSlot(btn, courtData.court_id, slot.slot_id, data.date);
                        });
                        if (this.returnSelection.courtId === Number(courtData.court_id)
                            && this.returnSelection.slotId === Number(slot.slot_id)) {
                            this.returnSelection = {courtId: 0, slotId: 0};
                            this.toggleSlot(btn, courtData.court_id, slot.slot_id, data.date);
                        }
                    }
                    slotsDiv.appendChild(btn);
            });

            courtDiv.appendChild(slotsDiv);

            const count = document.createElement('p');
            count.className = 'small text-success mt-2 mb-0';
            count.textContent = `Còn trống: ${courtData.available_count} khung giờ`;
            courtDiv.appendChild(count);
            grid.appendChild(courtDiv);
        });

        // Update selection display
        this.updateSlotsDisplay();
    },

    toggleSlot(btn, courtId, slotId, date) {
        const existingIndex = this.selectedSlots.findIndex(s => 
            s.court_id == courtId && s.slot_id == slotId && s.date === date
        );
        const stateLabel = btn.querySelector('.slot-state');
        const timeLabel = btn.querySelector('span')?.textContent ?? '';
        const ongoingLabel = btn.querySelector('.slot-ongoing-label')?.textContent;

        if (existingIndex !== -1) {
            this.selectedSlots.splice(existingIndex, 1);
            btn.classList.remove('selected');
            stateLabel.textContent = 'Trống';
            btn.setAttribute('aria-label', `${timeLabel}: Trống${ongoingLabel ? `, ${ongoingLabel}` : ''}`);
        } else {
            this.selectedSlots.push({court_id: courtId, slot_id: slotId, date: date});
            btn.classList.add('selected');
            stateLabel.textContent = 'Đã chọn';
            btn.setAttribute('aria-label', `${timeLabel}: Đã chọn${ongoingLabel ? `, ${ongoingLabel}` : ''}`);
        }

        this.updateSlotsDisplay();
    },

    updateSlotsDisplay() {
        const summary = document.getElementById('selectedSlotsSummary');
        
        if (this.selectedSlots.length === 0) {
            summary.style.display = 'none';
            return;
        }

        // Load prices for selected slots
        let totalPrice = 0;
        let promises = this.selectedSlots.map(slot =>
            fetch(`<?= site_url('calendar/price') ?>?court_id=${slot.court_id}&slot_id=${slot.slot_id}&date=${slot.date}`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
                .then(r => {
                    if (!r.ok) throw new Error(`Price API failed: ${r.status}`);
                    return r.json();
                })
                .then(data => {
                    if (data.success) {
                        totalPrice += data.price;
                        return data;
                    } else {
                        throw new Error(data.error || 'Unknown price error');
                    }
                })
                .catch(err => {
                    console.error('Price fetch error:', err);
                    // Continue anyway
                    return null;
                })
        );

        Promise.all(promises).then(() => {
            const list = document.getElementById('selectedSlotsList');
            list.replaceChildren(...this.selectedSlots.map(s => {
                const item = document.createElement('small');
                item.textContent = `• ${s.date}`;
                const line = document.createElement('div');
                line.appendChild(item);
                return line;
            }));
            
            document.getElementById('totalPrice').textContent = 
                totalPrice.toLocaleString('vi-VN') + ' VND';
            
            summary.style.display = 'block';
        }).catch(err => {
            console.error('Update slots display error:', err);
        });
    },

    showConfirmModal() {
        if (this.selectedSlots.length === 0) {
            document.getElementById('errorMessage').textContent = 'Vui lòng chọn ít nhất một khung giờ';
            document.getElementById('errorMessage').style.display = 'block';
            return;
        }

        document.getElementById('confirmDate').textContent = document.getElementById('bookingDate').value;
        document.getElementById('confirmSlots').textContent = this.selectedSlots.length + ' khung giờ';
        document.getElementById('confirmPrice').textContent = 
            document.getElementById('totalPrice').textContent;
        document.getElementById('confirmHoldUntil').textContent = 'Đang tính thời gian giữ chỗ...';
        const formData = new FormData();
        formData.append('slots', JSON.stringify(this.selectedSlots));
        formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');
        calendarPost('<?= site_url('booking/hold-preview') ?>', formData, '<?= csrf_token() ?>')
            .then(({response, data}) => {
                if (! response.ok || ! data.success) {
                    document.getElementById('confirmHoldUntil').textContent =
                        data?.message || data?.error || `Lỗi không xác định (HTTP ${response.status})`;
                    return;
                }
                const hold = new Date(String(data.hold_until).replace(' ', 'T'));
                document.getElementById('confirmHoldUntil').textContent =
                    'Giữ chỗ đến ' + hold.toLocaleTimeString('vi-VN', {hour: '2-digit', minute: '2-digit'});
            })
            .catch(() => {
                document.getElementById('confirmHoldUntil').textContent = 'Không thể tính thời gian giữ chỗ';
            });

        new bootstrap.Modal(document.getElementById('confirmModal')).show();
    },

    submitBooking() {
        const note = document.getElementById('bookingNote').value;
        
        const formData = new FormData();
        formData.append('slots', JSON.stringify(this.selectedSlots));
        formData.append('note', note);
        formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');
        calendarPost('<?= site_url('booking/create') ?>', formData, '<?= csrf_token() ?>')
        .then(({response, data}) => {
            if (response.status === 200 && data?.success) {
                window.location.href = data.redirect_url;
                return;
            }
            document.getElementById('errorMessage').textContent =
                data?.message || data?.error || `Lỗi không xác định (HTTP ${response.status})`;
            document.getElementById('errorMessage').style.display = 'block';
            if (response.status === 409) this.loadAvailability();
        })
        .catch(err => {
            document.getElementById('errorMessage').textContent = err.message || 'Lỗi không xác định';
            document.getElementById('errorMessage').style.display = 'block';
        });
    },

    showLoading(show) {
        document.getElementById('loadingSpinner').style.display = show ? 'block' : 'none';
        const grid = document.getElementById('availabilityGrid');
        grid.style.display = 'block';
        grid.classList.toggle('is-loading', show);
        grid.setAttribute('aria-busy', String(show));
    }
};

document.addEventListener('DOMContentLoaded', () => calendarApp.init());
</script>

<?= $this->endSection() ?>

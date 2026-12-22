<?= $this->extend('layouts/layout_admin') ?>

<?= $this->section('title') ?>Chat với <?= esc($customer['full_name']) ?><?= $this->endSection() ?>
<?= $this->section('breadcrumb') ?>
<li class="breadcrumb-item"><a href="<?= site_url('admin/chat') ?>">Chat Khách Hàng</a></li>
<li class="breadcrumb-item active"><?= esc($customer['full_name']) ?></li>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="row g-3 admin-chat-page" data-admin-chat
     data-poll-endpoint="<?= esc(site_url('admin/chat/poll'), 'attr') ?>"
     data-send-endpoint="<?= esc(site_url('admin/chat/send'), 'attr') ?>"
     data-customer-id="<?= esc($customer['id'], 'attr') ?>"
     data-booking-id="<?= esc($chatBookingId, 'attr') ?>"
     data-last-id="<?= esc((int) ($messages === [] ? 0 : $messages[array_key_last($messages)]['id']), 'attr') ?>">
    <aside class="col-12 col-lg-4 col-xl-3">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold">Khách hàng</div>
            <div class="list-group list-group-flush admin-chat-customer-list">
                <?php foreach ($conversations as $conversation): ?>
                    <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-2<?= (int) $conversation['customer_id'] === (int) $customer['id'] ? ' active' : '' ?>"
                       href="<?= site_url('admin/chat/' . $conversation['customer_id']) ?>">
                        <span class="text-truncate"><?= esc($conversation['full_name']) ?></span>
                        <?php if ($conversation['unread_count'] > 0): ?>
                            <span class="badge bg-danger rounded-pill"><?= esc($conversation['unread_count']) ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </aside>
    <section class="col-12 col-lg-8 col-xl-9">
        <div class="card admin-chat-card">
            <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div><h1 class="h5 mb-0"><?= esc($customer['full_name']) ?></h1><small class="text-muted"><?= esc($customer['email']) ?></small></div>
                <label class="small text-muted">Gửi trong:
                    <select class="form-select form-select-sm d-inline-block w-auto" data-chat-booking>
                        <option value="0"<?= $chatBookingId === 0 ? ' selected' : '' ?>>Chat chung</option>
                        <?php foreach ($threads as $thread): ?>
                            <?php if ((int) ($thread['booking_id'] ?? 0) > 0): ?>
                                <option value="<?= esc($thread['booking_id'], 'attr') ?>"<?= (int) $thread['booking_id'] === $chatBookingId ? ' selected' : '' ?>>
                                    Đơn #<?= esc($thread['booking_id']) ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <div class="admin-chat-messages" data-chat-messages aria-live="polite" aria-label="Tin nhắn">
                <?php foreach ($messages as $message): ?>
                    <article class="chat-message <?= (int) $message['sender_id'] === (int) $currentUser['id'] ? 'chat-message--own' : 'chat-message--other' ?>">
                        <p><?= esc($message['message']) ?></p>
                        <small><?= esc($message['sender_name']) ?> · <?= esc($message['created_at']) ?></small>
                    </article>
                <?php endforeach; ?>
            </div>
            <form class="admin-chat-form border-top p-3" data-chat-form>
                <?= csrf_field() ?>
                <input type="hidden" name="customer_id" value="<?= esc($customer['id'], 'attr') ?>">
                <input type="hidden" name="booking_id" value="<?= esc($chatBookingId, 'attr') ?>" data-chat-booking-input>
                <div class="input-group">
                    <input type="text" name="message" class="form-control" maxlength="1000" autocomplete="off" placeholder="Nhập tin nhắn..." required>
                    <button class="btn btn-success" type="submit"><i class="bi bi-send-fill me-1" aria-hidden="true"></i>Gửi</button>
                </div>
                <div class="small text-danger mt-2" data-chat-status role="status"></div>
            </form>
        </div>
    </section>
</div>
<?= $this->endSection() ?>

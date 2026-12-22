<?= $this->extend('layouts/layout_customer') ?>

<?= $this->section('title') ?>Hỗ trợ khách hàng<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container py-4">
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">Hỗ Trợ Khách Hàng</h1>
        <p class="text-muted mb-0">Trao đổi trực tiếp với nhân viên về đơn đặt sân hoặc câu hỏi chung.</p>
    </div>
    <a href="<?= site_url('customer/chat/0') ?>" class="btn btn-success">
        <i class="bi bi-chat-dots-fill me-1" aria-hidden="true"></i> Chat chung
    </a>
</div>

<div class="card">
    <div class="card-header bg-white fw-semibold">Cuộc trò chuyện gần đây</div>
    <?php if ($conversations === []): ?>
        <div class="card-body text-muted">Chưa có cuộc trò chuyện nào. Bắt đầu chat chung hoặc chọn một đơn đặt sân.</div>
    <?php else: ?>
        <div class="list-group list-group-flush">
            <?php foreach ($conversations as $conversation): ?>
                <?php $bookingId = (int) ($conversation['booking_id'] ?? 0); ?>
                <a class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3"
                   href="<?= site_url('customer/chat/' . $bookingId) ?>">
                    <span class="rounded-circle bg-success text-white d-inline-flex align-items-center justify-content-center flex-shrink-0"
                          style="width:2.5rem;height:2.5rem">
                        <i class="bi bi-chat-dots-fill" aria-hidden="true"></i>
                    </span>
                    <span class="flex-grow-1 min-w-0">
                        <strong class="d-block"><?= $bookingId > 0 ? 'Đơn đặt sân #' . esc($bookingId) : 'Chat chung' ?></strong>
                        <span class="d-block text-muted small text-truncate"><?= esc($conversation['last_message']) ?></span>
                    </span>
                    <?php if ($conversation['unread_count'] > 0): ?>
                        <span class="badge rounded-pill bg-danger"><?= esc($conversation['unread_count']) ?></span>
                    <?php endif; ?>
                    <small class="text-muted text-nowrap"><?= esc($conversation['last_created_at']) ?></small>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
</div>
<?= $this->endSection() ?>

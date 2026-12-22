<?= $this->extend('layouts/layout_admin') ?>

<?= $this->section('title') ?>Chat Khách Hàng<?= $this->endSection() ?>
<?= $this->section('breadcrumb') ?>
<li class="breadcrumb-item active">Chat Khách Hàng</li>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">Chat Khách Hàng</h1>
        <p class="text-muted mb-0">Tin chưa đọc được sắp xếp đầu danh sách.</p>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header bg-white fw-semibold">Cuộc trò chuyện</div>
    <?php if ($conversations === []): ?>
        <div class="card-body text-muted">Chưa có khách hàng nào bắt đầu trò chuyện.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr><th>Khách hàng</th><th>Tin nhắn gần nhất</th><th>Thời gian</th><th></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($conversations as $conversation): ?>
                        <tr>
                            <td>
                                <span class="d-inline-flex align-items-center gap-2">
                                    <span class="rounded-circle bg-success text-white d-inline-flex align-items-center justify-content-center"
                                          style="width:2.25rem;height:2.25rem">
                                        <?= esc(mb_substr($conversation['full_name'], 0, 1, 'UTF-8')) ?>
                                    </span>
                                    <span class="min-w-0">
                                        <strong class="admin-cell-truncate" title="<?= esc($conversation['full_name'], 'attr') ?>"><?= esc($conversation['full_name']) ?></strong>
                                        <small class="admin-cell-truncate text-muted" title="<?= esc($conversation['email'], 'attr') ?>"><?= esc($conversation['email']) ?></small>
                                    </span>
                                </span>
                            </td>
                            <td><span class="admin-cell-truncate" style="max-width:28rem" title="<?= esc($conversation['last_message'], 'attr') ?>"><?= esc($conversation['last_message']) ?></span></td>
                            <td class="text-nowrap"><?= esc($conversation['last_created_at']) ?></td>
                            <td class="text-end text-nowrap">
                                <?php if ($conversation['unread_count'] > 0): ?>
                                    <span class="badge bg-danger me-2"><?= esc($conversation['unread_count']) ?> chưa đọc</span>
                                <?php endif; ?>
                                <a class="btn btn-sm btn-success" href="<?= site_url('admin/chat/' . $conversation['customer_id']) ?>">Mở chat</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header bg-white fw-semibold">Khách hàng chưa có hội thoại</div>
    <?php if ($newCustomers === []): ?>
        <div class="card-body text-muted">Không có khách hàng nào khác.</div>
    <?php else: ?>
        <div class="list-group list-group-flush">
            <?php foreach ($newCustomers as $customer): ?>
                <div class="list-group-item d-flex justify-content-between align-items-center gap-3">
                    <span class="d-flex align-items-center gap-2">
                        <span class="rounded-circle bg-secondary text-white d-inline-flex align-items-center justify-content-center"
                              style="width:2.25rem;height:2.25rem">
                            <?= esc(mb_substr($customer['full_name'], 0, 1, 'UTF-8')) ?>
                        </span>
                        <strong class="admin-cell-truncate" title="<?= esc($customer['full_name'], 'attr') ?>"><?= esc($customer['full_name']) ?></strong>
                    </span>
                    <a class="btn btn-sm btn-outline-success" href="<?= site_url('admin/chat/' . $customer['id']) ?>">Chat chung</a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

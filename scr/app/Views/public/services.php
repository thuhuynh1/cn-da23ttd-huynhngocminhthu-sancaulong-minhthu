<?= $this->extend('layouts/layout_customer') ?>

<?= $this->section('title') ?>Dịch vụ | <?= esc($config['business_name'] ?? 'Sân Cầu Lông Minh Thu') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<main class="services-page py-5">
    <div class="container">
        <header class="text-center mb-4">
            <p class="home-section__eyebrow mb-2">Tiện ích tại sân</p>
            <h1 class="display-6 fw-bold">Dịch Vụ Tại Sân</h1>
            <p class="text-muted mb-0">Khám phá đồ uống, hàng hóa và dịch vụ thuê để buổi chơi thêm thuận tiện.</p>
        </header>

        <form method="get" action="<?= site_url('services') ?>" class="row g-2 justify-content-center mb-3">
            <input type="hidden" name="type" value="<?= esc($type, 'attr') ?>">
            <div class="col-12 col-md-8 col-lg-6">
                <label class="visually-hidden" for="serviceSearch">Tìm kiếm dịch vụ</label>
                <div class="input-group">
                    <input class="form-control" id="serviceSearch" name="q" type="search" value="<?= esc($keyword, 'attr') ?>" placeholder="Tìm tên dịch vụ...">
                    <button class="btn btn-success" type="submit"><i class="bi bi-search me-1" aria-hidden="true"></i>Tìm kiếm</button>
                </div>
            </div>
        </form>

        <nav class="service-filter-pills d-flex flex-wrap justify-content-center gap-2 mb-4" aria-label="Lọc loại dịch vụ">
            <?php foreach ([
                '' => 'Tất cả',
                'goods' => 'Đồ uống và hàng hóa',
                'rental' => 'Dịch vụ thuê',
            ] as $filter => $label): ?>
                <a class="btn btn-sm rounded-pill <?= $type === $filter ? 'btn-success' : 'btn-outline-success' ?>"
                   href="<?= esc(site_url('services') . '?' . http_build_query(array_filter(['type' => $filter, 'q' => $keyword], static fn ($value) => $value !== '')), 'attr') ?>"
                   <?= $type === $filter ? 'aria-current="page"' : '' ?>><?= esc($label) ?></a>
            <?php endforeach; ?>
        </nav>

        <?php if ($services === []): ?>
            <div class="service-empty-state text-center rounded-4 p-5">
                <i class="bi bi-basket3 display-5 text-success" aria-hidden="true"></i>
                <h2 class="h4 mt-3">Chưa tìm thấy dịch vụ phù hợp</h2>
                <p class="text-muted mb-0">Bạn thử đổi từ khóa hoặc chọn bộ lọc khác nhé.</p>
            </div>
        <?php else: ?>
            <div class="row g-3 g-md-4">
                <?php foreach ($services as $service): ?>
                    <?php
                    $isInventory = (int) ($service['is_inventory'] ?? 0) === 1;
                    $stock = max(0, (int) ($service['stock_quantity'] ?? 0));
                    $stockLabel = $stock === 0
                        ? ['Tạm hết', 'secondary']
                        : ($stock < $lowStockThreshold ? ['Sắp hết', 'warning text-dark'] : ['Còn hàng', 'success']);
                    ?>
                    <div class="col-6 col-md-4 col-lg-3">
                        <article class="card h-100 service-card">
                            <div class="ratio ratio-4x3 service-card__media">
                                <img src="<?= esc(upload_url($service['image_url'] ?? null), 'attr') ?>"
                                     alt="<?= esc($service['name'], 'attr') ?>" loading="lazy">
                            </div>
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <span class="badge text-bg-light border"><?= $isInventory ? 'Đồ uống và hàng hóa' : 'Dịch vụ thuê' ?></span>
                                    <?php if ($isInventory): ?>
                                        <span class="badge bg-<?= esc($stockLabel[1], 'attr') ?>"><?= esc($stockLabel[0]) ?></span>
                                    <?php endif; ?>
                                </div>
                                <h2 class="h6 service-card__title"><?= esc($service['name']) ?></h2>
                                <p class="service-card__description text-muted small"><?= esc($service['description'] ?? '') ?></p>
                                <strong class="text-success mt-auto"><?= number_format((float) $service['unit_price'], 0, ',', '.') ?> đ</strong>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <section class="service-contact-cta text-center rounded-4 p-4 p-md-5 mt-5">
            <h2 class="h4">Cần hỗ trợ chọn dịch vụ?</h2>
            <p class="text-muted">Dịch vụ được thêm vào đơn khi nhân viên xác nhận, hoặc bạn yêu cầu trực tiếp tại quầy. Liên hệ
                <a href="tel:<?= esc($config['business_phone'] ?? site_config('business_phone'), 'attr') ?>"><?= esc($config['business_phone'] ?? site_config('business_phone')) ?></a>.
            </p>
            <div class="d-flex flex-wrap justify-content-center gap-2">
                <a class="btn btn-success" href="<?= site_url('calendar') ?>"><i class="bi bi-calendar-check me-1" aria-hidden="true"></i>Đặt sân ngay</a>
                <?php if (($currentUser['role'] ?? '') === 'customer'): ?>
                    <button class="btn btn-outline-success" type="button" data-open-customer-chat><i class="bi bi-chat-dots me-1" aria-hidden="true"></i>Chat với nhân viên</button>
                <?php else: ?>
                    <a class="btn btn-outline-success" href="<?= site_url('auth/login') ?>"><i class="bi bi-chat-dots me-1" aria-hidden="true"></i>Chat với nhân viên</a>
                <?php endif; ?>
            </div>
        </section>
    </div>
</main>
<script>
document.addEventListener('click', event => {
    const trigger = event.target.closest('[data-open-customer-chat]');
    if (!trigger) return;
    const toggle = document.querySelector('[data-customer-chat] [data-chat-toggle]');
    if (toggle) toggle.click();
});
</script>
<?= $this->endSection() ?>

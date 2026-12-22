<?= $this->extend('layouts/layout_customer') ?>

<?= $this->section('title') ?>
Danh Sách Sân Cầu Lông
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="container py-5">
    <h1 class="mb-4"><i class="bi bi-building"></i> Danh Sách Sân</h1>

    <!-- Search Form -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="<?= site_url('courts') ?>" class="row g-2 align-items-end">
                <div class="col-md">
                    <label class="form-label" for="court-search">Tìm kiếm</label>
                    <input
                        type="search"
                        id="court-search"
                        name="q"
                        class="form-control"
                        placeholder="Tên, mã hoặc mô tả sân"
                        value="<?= esc($search) ?>"
                    >
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="court-type">Loại sân</label>
                    <select id="court-type" name="type" class="form-select">
                        <option value="">Tất cả loại sân</option>
                        <option value="indoor" <?= $type === 'indoor' ? 'selected' : '' ?>>Trong nhà</option>
                        <option value="outdoor" <?= $type === 'outdoor' ? 'selected' : '' ?>>Ngoài trời</option>
                    </select>
                </div>
                <div class="col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search"></i> Lọc sân
                    </button>
                    <?php if ($search !== '' || $type !== ''): ?>
                        <a class="btn btn-outline-secondary" href="<?= site_url('courts') ?>">Xóa lọc</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <p class="text-muted mb-3">
        <?= number_format((int) $total) ?> sân phù hợp
        <?= $type !== '' ? ' · ' . esc(label_court_type($type)) : '' ?>
    </p>

    <?php if (empty($courts)): ?>
        <div class="alert alert-info">
            <i class="bi bi-info-circle"></i> Không tìm thấy sân phù hợp. Hãy thử thay đổi từ khóa hoặc loại sân.
        </div>
    <?php else: ?>
        <!-- Courts Grid -->
        <div class="row g-4 mb-4 court-card-grid">
            <?php foreach ($courts as $court): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 shadow-sm court-card">
                        <div class="court-card__media">
                            <img
                                src="<?= esc(upload_url($court['image_url'] ?? null)) ?>"
                                class="card-img-top"
                                alt="<?= esc($court['name']) ?>"
                            >
                            <span class="court-image-badge court-type--<?= esc($court['court_type'] ?? '', 'attr') ?>">
                                <?= esc(label_court_type($court['court_type'] ?? '')) ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <h5 class="card-title"><?= esc($court['name']) ?></h5>
                            <p class="card-text court-type court-type--<?= esc($court['court_type'], 'attr') ?>">
                                <i class="bi bi-info-circle"></i> <?= esc(label_court_type($court['court_type'])) ?>
                            </p>
                            <p class="card-text small court-card__description">
                                <?= esc($court['description']) ?>
                            </p>
                        </div>
                        <div class="card-footer bg-light">
                            <a href="<?= site_url(route_to('public.courts.detail', $court['id'])) ?>" class="btn btn-sm btn-primary court-card__details">
                                <i class="bi bi-info-circle"></i> Chi Tiết
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <nav aria-label="Pagination">
                <ul class="pagination justify-content-center">
                    <?php if ($currentPage > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="<?= esc(site_url('courts') . '?' . http_build_query(['page' => $currentPage - 1, 'q' => $search, 'type' => $type]), 'attr') ?>">
                                ← Trước
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?= $i === $currentPage ? 'active' : '' ?>">
                            <a class="page-link" href="<?= esc(site_url('courts') . '?' . http_build_query(['page' => $i, 'q' => $search, 'type' => $type]), 'attr') ?>">
                                <?= $i ?>
                            </a>
                        </li>
                    <?php endfor; ?>

                    <?php if ($currentPage < $totalPages): ?>
                        <li class="page-item">
                            <a class="page-link" href="<?= esc(site_url('courts') . '?' . http_build_query(['page' => $currentPage + 1, 'q' => $search, 'type' => $type]), 'attr') ?>">
                                Sau →
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>

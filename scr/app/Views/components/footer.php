<?php
$configs = $configs ?? $config ?? [];
$businessName = $configs['business_name'] ?? site_config('business_name');
?>
<footer class="footer bg-success text-white mt-auto py-4">
    <div class="container">
        <div class="row gy-3">
            <div class="col-md-7">
                <h5 class="fw-bold mb-2">
                    <i class="bi bi-shuttle"></i>
                    <?= esc($businessName) ?>
                </h5>
                <p class="mb-1"><i class="bi bi-geo-alt-fill me-1"></i><?= esc($configs['business_address'] ?? site_config('business_address')) ?></p>
                <p class="mb-1"><i class="bi bi-telephone-fill me-1"></i><?= esc($configs['business_phone'] ?? site_config('business_phone')) ?></p>
                <p class="mb-0"><i class="bi bi-envelope-fill me-1"></i><?= esc($configs['business_email'] ?? site_config('business_email')) ?></p>
            </div>
            <div class="col-md-5 text-md-end">
                <p class="mb-1"><i class="bi bi-clock-fill me-1"></i>
                    Giờ mở cửa: <?= esc($configs['open_time'] ?? site_config('open_time')) ?> - <?= esc($configs['close_time'] ?? site_config('close_time')) ?>
                </p>
                <p class="mb-0 small text-white-50">
                    &copy; <?= date('Y') ?> <?= esc($businessName) ?>
                </p>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-3 mt-3">
            <a href="<?= site_url('/') ?>#gioi-thieu" class="text-white">Giới thiệu</a>
            <a href="<?= site_url('/') ?>#chinh-sach" class="text-white">Chính sách</a>
        </div>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?= $this->extend('layouts/layout_customer') ?>

<?= $this->section('title') ?>Trang chủ | <?= esc($config['business_name'] ?? 'Sân Cầu Lông Minh Thu') ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$homeCounters = $homeCounters ?? [];
$courtCategories = $courtCategories ?? ['indoor' => 0, 'outdoor' => 0, 'peak' => 0];
$introContent = (string) ($config['page_about'] ?? site_config('page_about', ''));
$policyContent = (string) ($config['page_policies'] ?? site_config('page_policies', ''));
$counterItems = [
    ['active_courts', 'bi-building', 'Sân đang hoạt động'],
    ['completed_bookings', 'bi-check2-circle', 'Đơn đã hoàn thành'],
    ['customers', 'bi-people', 'Khách hàng'],
    ['active_slots', 'bi-clock-history', 'Khung giờ mỗi ngày'],
];
?>

<section class="home-hero text-white">
    <div class="home-hero__dots" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span><span></span></div>
    <div class="container home-section__container">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-lg-6 home-hero__content" data-home-reveal>
                <span class="home-hero__badge"><i class="bi bi-lightning-charge-fill me-1" aria-hidden="true"></i> Đặt sân trực tuyến</span>
                <h1 class="home-hero__title"><span><?= esc($config['business_name'] ?? 'Sân Cầu Lông Minh Thu') ?></span></h1>
                <p class="home-hero__description">
                    Tìm sân phù hợp, xem lịch trống và lên kế hoạch cho trận đấu tiếp theo của bạn.
                </p>
                <div class="home-hero__actions">
                    <a href="<?= site_url('calendar') ?>" class="btn home-btn-primary">Đặt sân ngay</a>
                    <a href="<?= site_url('courts') ?>" class="btn home-btn-outline">Khám phá sân</a>
                </div>
            </div>
            <div class="col-lg-6" data-home-reveal>
                <div class="home-hero-art" role="img" aria-label="Minh họa sân cầu lông">
                    <div class="home-hero-art__court">
                        <span class="home-hero-art__line home-hero-art__line--outer"></span>
                        <span class="home-hero-art__line home-hero-art__line--middle"></span>
                        <span class="home-hero-art__line home-hero-art__line--center"></span>
                        <span class="home-hero-art__net"></span>
                        <span class="home-hero-art__shuttle" aria-hidden="true"></span>
                        <span class="home-hero-art__racket" aria-hidden="true"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="home-stats home-section" aria-label="Số liệu hoạt động">
    <div class="container home-section__container">
        <p class="home-section__eyebrow">Minh Thu hôm nay</p>
        <div class="row g-3 g-lg-4">
            <?php foreach ($counterItems as [$key, $icon, $label]): $count = (int) ($homeCounters[$key] ?? 0); ?>
                <div class="col-6 col-lg-3" data-home-reveal>
                    <article class="home-stat-card">
                        <i class="bi <?= esc($icon, 'attr') ?>" aria-hidden="true"></i>
                        <div class="home-stat-card__value" data-count="<?= esc($count, 'attr') ?>"><?= number_format($count) ?></div>
                        <div class="home-stat-card__label"><?= esc($label) ?></div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="home-categories home-section">
    <div class="container home-section__container">
        <p class="home-section__eyebrow">Chọn trải nghiệm</p>
        <h2 class="home-section__title" data-home-reveal>Khám phá loại sân</h2>
        <div class="row g-3 g-lg-4">
            <?php foreach ([
                ['indoor', 'home-category-card--indoor', 'bi-house-door', 'Sân trong nhà', 'Tập luyện trong không gian có mái che.', ['Có mái che', 'Mặt sân chất lượng', 'Thoải mái quanh năm'], site_url('courts?type=indoor')],
                ['outdoor', 'home-category-card--outdoor', 'bi-sun', 'Sân ngoài trời', 'Chọn không gian thoáng đãng để thi đấu.', ['Không gian thoáng', 'Ánh sáng tự nhiên', 'Chơi cuối tuần'], site_url('courts?type=outdoor')],
                ['peak', 'home-category-card--peak', 'bi-lightning-charge', 'Khung giờ cao điểm 17:00 đến 22:00', 'Chọn khung giờ yêu thích sau giờ học hoặc làm việc.', ['17:00 đến 22:00', 'Sau giờ làm', 'Đặt trước thuận tiện'], site_url('pricing')],
            ] as [$key, $variant, $icon, $title, $description, $tags, $href]): ?>
                <div class="col-md-4" data-home-reveal>
                    <a class="home-category-card <?= esc($variant, 'attr') ?>" href="<?= esc($href, 'attr') ?>">
                        <span class="home-category-card__icon"><i class="bi <?= esc($icon, 'attr') ?>" aria-hidden="true"></i></span>
                        <span class="home-category-card__count"><?= number_format((int) ($courtCategories[$key] ?? 0)) ?></span>
                        <span class="home-category-card__count-label"><?= $key === 'peak' ? 'sân đang hoạt động' : 'sân thuộc loại này' ?></span>
                        <span class="home-category-card__title"><?= esc($title) ?></span>
                        <span class="home-category-card__description"><?= esc($description) ?></span>
                        <span class="home-category-card__tags"><?php foreach ($tags as $tag): ?><span><?= esc($tag) ?></span><?php endforeach; ?></span>
                        <span class="home-category-card__link"><?= $key === 'peak' ? 'Xem bảng giá' : 'Xem sân' ?> <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="home-benefits home-section">
    <div class="container home-section__container">
        <p class="home-section__eyebrow">Điểm khác biệt</p>
        <h2 class="home-section__title" data-home-reveal>Tận hưởng mỗi trận đấu</h2>
        <div class="row g-4">
            <?php foreach ([
                ['bi-calendar2-check', 'Đặt sân linh hoạt', 'Chọn ngày, sân và khung giờ theo lịch trống cập nhật.'],
                ['bi-trophy', 'Không gian chất lượng', 'Thông tin từng sân và loại sân được trình bày rõ ràng.'],
                ['bi-shield-check', 'Thông tin minh bạch', 'Xem giá và hướng dẫn trước khi xác nhận lịch chơi.'],
            ] as [$icon, $title, $description]): ?>
                <div class="col-md-4" data-home-reveal>
                    <article class="home-benefit-card">
                        <i class="bi <?= esc($icon, 'attr') ?>" aria-hidden="true"></i>
                        <h3><?= esc($title) ?></h3>
                        <p><?= esc($description) ?></p>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="home-steps home-section">
    <div class="container home-section__container">
        <p class="home-section__eyebrow">Đơn giản, thuận tiện</p>
        <h2 class="home-section__title" data-home-reveal>Đặt sân theo bốn bước</h2>
        <ol class="home-timeline">
            <?php foreach ([
                ['bi-calendar3', 'Chọn ngày', 'Chọn ngày chơi phù hợp trên lịch.'],
                ['bi-building', 'Chọn sân và giờ', 'Xem tình trạng sân và chọn khung giờ trống.'],
                ['bi-card-checklist', 'Xác nhận thông tin', 'Kiểm tra lựa chọn trước khi gửi yêu cầu đặt sân.'],
                ['bi-qr-code', 'Thanh toán theo hướng dẫn', 'Theo dõi đơn và hoàn tất thanh toán theo thông tin hiển thị.'],
            ] as $index => [$icon, $title, $description]): ?>
                <li class="home-timeline__step" data-home-reveal>
                    <span class="home-timeline__marker"><?= sprintf('%02d', $index + 1) ?></span>
                    <article class="home-step-card">
                        <i class="bi <?= esc($icon, 'attr') ?>" aria-hidden="true"></i>
                        <h3><?= esc($title) ?></h3>
                        <p><?= esc($description) ?></p>
                    </article>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>

<section class="home-courts home-section">
    <div class="container home-section__container">
        <p class="home-section__eyebrow">Sẵn sàng cho trận đấu</p>
        <h2 class="home-section__title" data-home-reveal>Sân nổi bật</h2>
        <div class="row g-4">
            <?php foreach ($courts as $court): ?>
                <div class="col-md-4" data-home-reveal>
                    <article class="card home-court-card h-100">
                        <div class="home-court-card__media">
                            <img src="<?= esc(upload_url($court['image_url'] ?? null), 'attr') ?>" alt="<?= esc($court['name'] ?? 'Sân cầu lông') ?>" loading="lazy">
                            <span class="court-image-badge court-type--<?= esc($court['court_type'] ?? '', 'attr') ?>">
                                <?= esc(label_court_type($court['court_type'] ?? '')) ?>
                            </span>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <h3 class="home-court-card__title"><?= esc($court['name'] ?? '') ?></h3>
                            <p class="home-court-card__description"><?= esc($court['description'] ?? '') ?></p>
                            <a href="<?= site_url(route_to('public.courts.detail', $court['id'])) ?>" class="btn btn-primary mt-auto">
                                Xem chi tiết <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                            </a>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-4" data-home-reveal>
            <a href="<?= site_url('courts') ?>" class="btn btn-outline-primary btn-lg">Xem tất cả sân</a>
        </div>
    </div>
</section>

<section class="home-faq home-section">
    <div class="container home-section__container">
        <p class="home-section__eyebrow">Cần trợ giúp?</p>
        <h2 class="home-section__title">Câu hỏi thường gặp</h2>
        <div class="accordion accordion-flush" id="faqHome">
            <?php foreach ([
                ['Tôi cần đăng ký tài khoản để đặt sân không?', 'Có, bạn cần đăng ký tài khoản miễn phí để đặt sân online. Bạn cũng có thể đặt trực tiếp tại quầy.'],
                ['Thời gian giữ chỗ là bao lâu?', 'Đơn giữ chỗ thông thường trong ' . (int) ($config['hold_minutes'] ?? 15) . ' phút; đơn đặt trước có thể áp dụng ' . (int) ($config['hold_minutes_advance'] ?? 60) . ' phút. Hạn cụ thể hiển thị trong chi tiết đơn và không vượt quá giờ bắt đầu.'],
                ['Thanh toán như thế nào?', 'Sau khi chọn sân và giờ, hãy làm theo hướng dẫn thanh toán hiển thị trong đơn đặt sân.'],
                ['Hủy đặt sân thì có được hoàn tiền không?', 'Chính sách hủy và hoàn tiền được cập nhật tại mục Chính sách trên trang chủ.'],
                ['Có thể đặt nhiều khung giờ liên tiếp không?', 'Bạn có thể chọn nhiều khung giờ còn trống trước khi xác nhận yêu cầu đặt sân.'],
                ['Nếu sân đang bảo trì hoặc đóng cửa thì sao?', 'Các khung giờ đóng cửa hoặc bảo trì sẽ không thể chọn trên lịch.'],
                ['Có thể liên hệ sân ở đâu?', 'Thông tin liên hệ và hỗ trợ được hiển thị trong mục Tài khoản và phần chân trang.'],
            ] as $index => [$question, $answer]): $faqId = 'faq' . ($index + 1); ?>
                <div class="accordion-item border rounded mb-2">
                    <h3 class="accordion-header">
                        <button class="accordion-button collapsed fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#<?= esc($faqId, 'attr') ?>" aria-expanded="false" aria-controls="<?= esc($faqId, 'attr') ?>">
                            <?= esc($question) ?>
                        </button>
                    </h3>
                    <div id="<?= esc($faqId, 'attr') ?>" class="accordion-collapse collapse" data-bs-parent="#faqHome">
                        <div class="accordion-body text-muted"><?= esc($answer) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="home-services home-section">
    <div class="container home-section__container text-center">
        <p class="home-section__eyebrow">Tiện ích tại sân</p>
        <h2 class="home-section__title" data-home-reveal>Dịch Vụ Tại Sân</h2>
        <p class="text-muted mb-4">Đồ uống, hàng hóa và dịch vụ thuê sẵn sàng phục vụ buổi chơi của bạn.</p>
        <?php if (! empty($featuredServices)): ?>
            <div class="d-flex flex-wrap justify-content-center gap-2 mb-4">
                <?php foreach ($featuredServices as $service): ?>
                    <span class="badge rounded-pill text-bg-light border px-3 py-2"><?= esc($service['name']) ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <a href="<?= site_url('services') ?>" class="btn btn-outline-success btn-lg">Xem tất cả dịch vụ</a>
    </div>
</section>

<section class="home-info home-section">
    <div class="container home-section__container">
        <p class="home-section__eyebrow">Thông tin dành cho bạn</p>
        <h2 class="home-section__title">Giới thiệu &amp; Chính sách</h2>
        <ul class="nav nav-tabs home-info__tabs" role="tablist">
            <li class="nav-item" role="presentation">
                <a class="nav-link active" id="intro-tab" href="#gioi-thieu" data-bs-toggle="tab" role="tab" aria-controls="gioi-thieu" aria-selected="true">Giới thiệu</a>
            </li>
            <li class="nav-item" role="presentation">
                <a class="nav-link" id="policies-tab" href="#chinh-sach" data-bs-toggle="tab" role="tab" aria-controls="chinh-sach" aria-selected="false">Chính sách</a>
            </li>
        </ul>
        <div class="tab-content home-info__content">
            <div class="tab-pane fade show active static-page-content" id="gioi-thieu" role="tabpanel" aria-labelledby="intro-tab" tabindex="0">
                <?= $introContent !== '' ? $introContent : '<p>Chào mừng bạn đến với ' . esc($config['business_name'] ?? 'Sân Cầu Lông Minh Thu') . '.</p>' ?>
            </div>
            <div class="tab-pane fade static-page-content" id="chinh-sach" role="tabpanel" aria-labelledby="policies-tab" tabindex="0">
                <?= $policyContent !== '' ? $policyContent : '<p>Vui lòng liên hệ sân để được tư vấn về chính sách đặt và hủy sân.</p>' ?>
            </div>
        </div>
    </div>
</section>

<section class="home-final-cta">
    <div class="container home-section__container text-center">
        <p class="home-section__eyebrow">Hẹn gặp bạn trên sân</p>
        <h2>Sẵn sàng đặt sân?</h2>
        <p>Chọn sân, chọn giờ và bắt đầu lên kế hoạch cho trận đấu tiếp theo.</p>
        <a href="<?= site_url('calendar') ?>" class="btn home-btn-primary">Xem lịch trống</a>
    </div>
</section>

<script>
(() => {
    if (!window.matchMedia('(prefers-reduced-motion: no-preference)').matches) return;
    document.documentElement.classList.add('home-reveal-ready');
    const items = document.querySelectorAll('[data-home-reveal]');
    if (!('IntersectionObserver' in window)) { items.forEach(item => item.classList.add('is-visible')); return; }
    const observer = new IntersectionObserver(entries => entries.forEach(entry => {
        if (entry.isIntersecting) { entry.target.classList.add('is-visible'); observer.unobserve(entry.target); }
    }), {threshold: 0.12});
    items.forEach(item => observer.observe(item));
})();
</script>
<script>
(() => {
    if (!window.matchMedia('(prefers-reduced-motion: no-preference)').matches) return;
    const counters = document.querySelectorAll('[data-count]');
    const observer = new IntersectionObserver(entries => entries.forEach(entry => {
        if (!entry.isIntersecting) return;
        const node = entry.target, target = Number(node.dataset.count), start = performance.now();
        const tick = now => { const progress = Math.min((now - start) / 900, 1); node.textContent = Math.floor(target * progress).toLocaleString('vi-VN'); if (progress < 1) requestAnimationFrame(tick); };
        requestAnimationFrame(tick); observer.unobserve(node);
    }), {threshold: 0.6});
    counters.forEach(node => observer.observe(node));
})();
</script>
<script>
(() => {
    const openTabFromHash = () => {
        const id = location.hash === '#chinh-sach' ? 'policies-tab' : (location.hash === '#gioi-thieu' ? 'intro-tab' : null);
        if (id && window.bootstrap) bootstrap.Tab.getOrCreateInstance(document.getElementById(id)).show();
    };
    document.addEventListener('DOMContentLoaded', openTabFromHash);
    window.addEventListener('hashchange', openTabFromHash);
})();
</script>

<?= $this->endSection() ?>

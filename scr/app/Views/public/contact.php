<?= $this->extend('layouts/layout_customer') ?>

<?= $this->section('title') ?>
Liên Hệ
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$phone = site_config('business_phone');
$email = site_config('business_email');
$address = site_config('business_address');
?>
<div class="container py-5">
    <header class="mb-4">
        <h1 class="h2 mb-2">Liên Hệ Với Chúng Tôi</h1>
        <p class="text-muted mb-0">Chúng tôi luôn sẵn sàng hỗ trợ bạn trong giờ hoạt động.</p>
    </header>

    <div class="row g-3">
        <div class="col-12 col-md-4">
            <article class="card shadow-sm h-100 contact-info-card">
                <i class="bi bi-telephone-fill" aria-hidden="true"></i>
                <h2 class="h5 fw-bold">Điện Thoại</h2>
                <a href="tel:<?= esc($phone, 'attr') ?>"><?= esc($phone) ?></a>
                <small class="text-muted">Gọi trong giờ hoạt động 06:00–22:00</small>
            </article>
        </div>
        <div class="col-12 col-md-4">
            <article class="card shadow-sm h-100 contact-info-card">
                <i class="bi bi-envelope-fill" aria-hidden="true"></i>
                <h2 class="h5 fw-bold">Email</h2>
                <a href="mailto:<?= esc($email, 'attr') ?>"><?= esc($email) ?></a>
                <small class="text-muted">Phản hồi trong vòng 24 giờ</small>
            </article>
        </div>
        <div class="col-12 col-md-4">
            <article class="card shadow-sm h-100 contact-info-card">
                <i class="bi bi-geo-alt-fill" aria-hidden="true"></i>
                <h2 class="h5 fw-bold">Địa Chỉ</h2>
                <p class="mb-0"><?= esc($address) ?></p>
                <small class="text-muted">Mở cửa Thứ 2 – Chủ Nhật</small>
            </article>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-12">
            <iframe
                class="contact-map"
                title="Bản đồ vị trí Sân Cầu Lông Minh Thu"
                width="100%"
                height="400"
                style="border:0;border-radius:12px"
                loading="lazy"
                allowfullscreen
                src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3919.123456789%30123!2d106.7!3d10.8!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x31752f3000000001%3A0x123456789%30123456!2s123%20%C4%90%C6%B0%E1%BB%9Dng%20Th%E1%BB%83%20Thao!5e0!3m2!1svi!2s!4v123456789%30123">
            </iframe>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

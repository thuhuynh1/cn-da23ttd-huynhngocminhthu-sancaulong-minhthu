<?= $this->extend('layouts/layout_customer') ?>

<?= $this->section('title') ?>Giới thiệu | <?= esc($config['business_name'] ?? site_config('business_name')) ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= site_url('/') ?>">Trang chủ</a></li>
            <li class="breadcrumb-item active" aria-current="page">Giới thiệu</li>
        </ol>
    </nav>
    <h1 class="mb-4">Giới thiệu <?= esc($config['business_name'] ?? site_config('business_name')) ?></h1>
    <div class="static-page-content"><?= site_config('page_about', '') ?></div>
    <a class="btn btn-success mt-3" href="<?= site_url('calendar') ?>">Đặt sân ngay</a>
</div>
<?= $this->endSection() ?>

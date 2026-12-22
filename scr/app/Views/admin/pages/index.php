<?= $this->extend('layouts/layout_admin') ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item active">Quản lý trang</li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<h1 class="h3 mb-3">Quản lý trang</h1>
<div class="row g-3">
    <?php foreach ($pages as $slug => $page): ?>
        <div class="col-md-6">
            <section class="card h-100">
                <div class="card-body d-flex flex-column">
                    <h2 class="h5"><?= esc($page['title']) ?></h2>
                    <p class="text-muted">Nội dung trang công khai “<?= esc($page['title']) ?>”.</p>
                    <a class="btn btn-success mt-auto align-self-start" href="<?= site_url('admin/pages/edit/' . $slug) ?>">
                        Chỉnh sửa
                    </a>
                </div>
            </section>
        </div>
    <?php endforeach; ?>
</div>
<?= $this->endSection() ?>

<?= $this->extend('layouts/layout_admin') ?>

<?= $this->section('breadcrumb') ?>
    <li class="breadcrumb-item"><a href="<?= site_url('admin/pages') ?>">Quản lý trang</a></li>
    <li class="breadcrumb-item active"><?= esc($page['title']) ?></li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$formErrors = session()->getFlashdata('errors') ?? [];
$content = old('content', $content);
?>
<h1 class="h3 mb-3">Chỉnh sửa trang <?= esc($page['title']) ?></h1>
<?= view('components/form_errors', ['errors' => $formErrors]) ?>

<form id="static-page-form" method="post" action="<?= site_url('admin/pages/edit/' . ($page['key'] === 'page_about' ? 'about' : 'policies')) ?>">
    <?= csrf_field() ?>
    <div class="mb-3">
        <label class="form-label fw-semibold" for="content">Nội dung trang</label>
        <textarea class="form-control <?= form_error_class('content', $formErrors) ?>" id="content" name="content" rows="24"><?= esc($content) ?></textarea>
        <?= form_error_feedback('content', $formErrors) ?>
        <div class="form-text">Nội dung hỗ trợ đoạn văn, tiêu đề, danh sách và liên kết.</div>
    </div>
    <button class="btn btn-success" type="submit"><i class="bi bi-save"></i> Lưu</button>
    <a class="btn btn-outline-secondary" href="<?= site_url('admin/pages') ?>">Quay lại</a>
</form>

<script src="https://cdn.jsdelivr.net/npm/tinymce@6/tinymce.min.js" referrerpolicy="no-referrer"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('static-page-form');
    form?.addEventListener('submit', () => {
        if (window.tinymce) window.tinymce.triggerSave();
    });

    if (!window.tinymce) return;

    window.tinymce.init({
        selector: '#content',
        height: 560,
        menubar: false,
        plugins: 'lists link',
        toolbar: 'undo redo | bold italic underline | blocks | alignleft aligncenter alignright alignjustify | bullist numlist | link | removeformat',
        block_formats: 'Đoạn văn=p; Tiêu đề 2=h2; Tiêu đề 3=h3',
        branding: false,
        promotion: false,
        license_key: 'gpl'
    });
});
</script>
<?= $this->endSection() ?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $this->renderSection('title') ?: esc($title ?? ($configs['business_name'] ?? 'Sân Cầu Lông Minh Thu')) ?></title>
    <!-- Bootstrap 5 (CDN) + Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= esc(base_url('css/style.css') . '?v=' . filemtime(FCPATH . 'css/style.css')) ?>">
    <link rel="stylesheet" href="<?= esc(base_url('css/admin-sidebar.css') . '?v=' . filemtime(FCPATH . 'css/admin-sidebar.css')) ?>">
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/theme.css') . '?v=' . filemtime(FCPATH . 'assets/css/theme.css')) ?>">
</head>
<body class="d-flex flex-column min-vh-100">

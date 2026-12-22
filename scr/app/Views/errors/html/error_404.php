<?php
// Trang lỗi 404 thân thiện tiếng Việt (dự phòng khi không dùng set404Override).
$business = $configs['business_name'] ?? 'Sân Cầu Lông Minh Thu';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Không tìm thấy trang</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="d-flex flex-column align-items-center justify-content-center min-vh-100 bg-light text-center px-3">
    <h1 class="display-1 fw-bold text-success">404</h1>
    <p class="lead">Rất tiếc, không tìm thấy trang bạn yêu cầu.</p>
    <p class="text-muted">Đường dẫn có thể đã bị thay đổi hoặc không tồn tại.</p>
    <a href="<?= site_url('/') ?>" class="btn btn-success mt-3"><i class="bi bi-house"></i> Về trang chủ</a>
    <p class="mt-4 text-muted small">&copy; <?= date('Y') ?> <?= esc($business) ?></p>
</body>
</html>

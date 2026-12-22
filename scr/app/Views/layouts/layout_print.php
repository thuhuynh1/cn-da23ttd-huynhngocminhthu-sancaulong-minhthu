<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($booking['code'] ?? 'Hóa đơn') ?> | <?= esc($config['business_name'] ?? site_config('business_name')) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <style>
        body{background:#fff;color:#000}
        .invoice-container{max-width:100%;margin:1rem auto!important}
        .invoice-header{display:flex;align-items:flex-start;justify-content:space-between;gap:4mm}
        .invoice-header__main{flex:1;min-width:0}
        .invoice-header__qr{flex:0 0 32mm}
        .order-qr__svg svg{display:block;width:100%;height:100%}
        .order-qr__details dd{overflow-wrap:anywhere}
        @page{size:A5;margin:10mm}
        @media print{
            html,body{width:128mm;min-height:190mm;margin:0!important;background:#fff!important;color:#000!important}
            .no-print{display:none!important}
            .invoice-container{width:100%;max-width:none;margin:0!important;padding:0!important}
            #invoice{border:0!important;box-shadow:none!important}
            .card-body{padding:0!important}
            table{break-inside:avoid}
            a{color:#000!important;text-decoration:none!important}
            .invoice-header{break-inside:avoid}
            .invoice-header__qr{flex-basis:32mm}
            .order-qr{width:32mm!important;max-width:32mm!important;padding:0!important;border:0!important;break-inside:avoid}
            .order-qr__svg{width:25mm!important;height:25mm!important;margin:0 auto 1mm!important}
            .order-qr__title{font-size:6pt;margin-bottom:1mm}
            .order-qr__details{font-size:4pt!important;line-height:1.1;margin-bottom:1mm!important}
            .order-qr__details dt{margin-top:1mm}
            .order-qr__details dd{margin-bottom:0!important}
            .order-qr__caption{font-size:5pt;line-height:1.1;margin-bottom:0!important}
            .order-qr__fallback{font-size:4pt;line-height:1.1;margin-bottom:1mm}
        }
    </style>
</head>
<body>
<main>
    <?= $this->renderSection('content') ?>
</main>
</body>
</html>

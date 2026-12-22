<?php

namespace App\Services;

class ReportService
{
    protected $db;
    protected PaymentService $paymentService;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
        $this->paymentService = new PaymentService();
    }

    public function dashboardMetrics(bool $includeFinancial): array
    {
        $timezone = new \DateTimeZone((string) site_config('timezone', 'Asia/Ho_Chi_Minh'));
        $today = new \DateTimeImmutable('today', $timezone);
        $tomorrow = $today->modify('+1 day');
        $weekStart = $today->modify('-6 days');
        $monthStart = new \DateTimeImmutable($today->format('Y-m-01'), $timezone);
        $todayDate = $today->format('Y-m-d');
        $tomorrowDate = $tomorrow->format('Y-m-d');
        $todayStart = $today->format('Y-m-d H:i:s');
        $tomorrowStart = $tomorrow->format('Y-m-d H:i:s');
        $weekDate = $weekStart->format('Y-m-d');
        $monthDate = $monthStart->format('Y-m-d');

        $availableSlots = (int) $this->db->query(
            'SELECT COUNT(*) AS total
             FROM courts c
             CROSS JOIN time_slots ts
             WHERE c.status = ?
               AND ts.is_active = 1
               AND NOT EXISTS (
                   SELECT 1
                   FROM court_closures cc
                   WHERE cc.court_id = c.id AND cc.closure_date = ?
               )',
            ['active', $todayDate]
        )->getRow()->total;

        $occupiedSlots = (int) $this->db->query(
            "SELECT COUNT(*) AS total
             FROM booking_slots bs
             JOIN bookings b ON b.id = bs.booking_id
             JOIN courts c ON c.id = bs.court_id AND c.status = 'active'
             JOIN time_slots ts ON ts.id = bs.time_slot_id AND ts.is_active = 1
             WHERE bs.booking_date = ?
               AND bs.status = 'active'
               AND b.status NOT IN ('cancelled', 'expired')
               AND NOT EXISTS (
                   SELECT 1
                   FROM court_closures cc
                   WHERE cc.court_id = c.id AND cc.closure_date = bs.booking_date
               )",
            [$todayDate]
        )->getRow()->total;

        $todayBookings = (int) $this->db->query(
            'SELECT COUNT(*) AS total
             FROM bookings
             WHERE created_at >= ? AND created_at < ?',
            [$todayStart, $tomorrowStart]
        )->getRow()->total;

        $recentBookings = $this->db->query(
            "SELECT b.id, b.code, b.status, b.created_at, u.full_name,
                    CASE WHEN u.email LIKE '%@guest.local' THEN '' ELSE u.email END AS email
             FROM bookings b
             JOIN users u ON u.id = b.customer_id
             ORDER BY b.created_at DESC, b.id DESC
             LIMIT 6"
        )->getResultArray();

        $metrics = [
            'today_bookings' => $todayBookings,
            'occupied_slots' => $occupiedSlots,
            'available_slots' => $availableSlots,
            'occupancy_percent' => $availableSlots > 0
                ? round($occupiedSlots * 100 / $availableSlots, 2)
                : 0,
            'recent_bookings' => $recentBookings,
            'slot_suggestions' => $this->slotSuggestions(),
        ];

        if (! $includeFinancial) {
            return $metrics;
        }

        $periodStart = $weekStart < $monthStart ? $weekStart : $monthStart;
        $periodStartValue = $periodStart->format('Y-m-d H:i:s');
        $revenue = $this->db->query(
            "SELECT
                SUM(CASE WHEN paid_at >= ? AND payment_type IN ('deposit', 'payment') THEN amount ELSE 0 END) AS today_collected,
                SUM(CASE WHEN paid_at >= ? AND payment_type = 'refund' THEN amount ELSE 0 END) AS today_refunded,
                SUM(CASE WHEN paid_at >= ? AND payment_type IN ('deposit', 'payment') THEN amount ELSE 0 END) AS week_collected,
                SUM(CASE WHEN paid_at >= ? AND payment_type = 'refund' THEN amount ELSE 0 END) AS week_refunded,
                SUM(CASE WHEN paid_at >= ? AND payment_type IN ('deposit', 'payment') THEN amount ELSE 0 END) AS month_collected,
                SUM(CASE WHEN paid_at >= ? AND payment_type = 'refund' THEN amount ELSE 0 END) AS month_refunded
             FROM payments
             WHERE status = 'paid' AND paid_at >= ? AND paid_at < ?",
            [
                $todayStart, $todayStart,
                $weekDate . ' 00:00:00', $weekDate . ' 00:00:00',
                $monthDate . ' 00:00:00', $monthDate . ' 00:00:00',
                $periodStartValue, $tomorrowStart,
            ]
        )->getRowArray();

        $receivable = $this->db->query(
            "SELECT COALESCE(SUM(
                        GREATEST(
                            b.total_amount - GREATEST(
                                COALESCE(pt.collected, 0) - COALESCE(pt.refunded, 0), 0
                            ), 0
                        )
                    ), 0) AS total
             FROM bookings b
             LEFT JOIN (
                 SELECT booking_id,
                        SUM(CASE WHEN payment_type IN ('deposit', 'payment') THEN amount ELSE 0 END) AS collected,
                        SUM(CASE WHEN payment_type = 'refund' THEN amount ELSE 0 END) AS refunded
                 FROM payments
                 WHERE status = 'paid'
                 GROUP BY booking_id
             ) pt ON pt.booking_id = b.id
             WHERE b.status NOT IN ('cancelled', 'expired')"
        )->getRow()->total;

        $cancelledThisMonth = (int) $this->db->query(
            'SELECT COUNT(*) AS total
             FROM cancellations
             WHERE cancelled_at >= ? AND cancelled_at < ?',
            [$monthDate . ' 00:00:00', $tomorrowStart]
        )->getRow()->total;

        $topServices = $this->db->query(
            "SELECT s.id, s.name, SUM(bs.quantity) AS quantity
             FROM booking_services bs
             JOIN bookings b ON b.id = bs.booking_id
               AND b.status NOT IN ('cancelled', 'expired')
             JOIN services s ON s.id = bs.service_id
             WHERE EXISTS (
                 SELECT 1 FROM booking_slots played
                 WHERE played.booking_id = b.id
                   AND played.status = 'active'
                   AND played.booking_date >= ?
                   AND played.booking_date < ?
             )
             GROUP BY s.id, s.name
             ORDER BY quantity DESC, s.name ASC
             LIMIT 5",
            [$monthDate, $tomorrowDate]
        )->getResultArray();

        $threshold = max(0, (int) site_config('low_stock_threshold', '10'));
        $lowStock = $this->db->table('services')
            ->select('id, name, stock_quantity')
            ->where('is_inventory', 1)
            ->where('status', 'active')
            ->where('stock_quantity <=', $threshold)
            ->orderBy('stock_quantity', 'ASC')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        $metrics['revenue_today'] = $this->paymentService->calculateNetCollected(
            (float) ($revenue['today_collected'] ?? 0),
            (float) ($revenue['today_refunded'] ?? 0)
        );
        $metrics['revenue_7_days'] = $this->paymentService->calculateNetCollected(
            (float) ($revenue['week_collected'] ?? 0),
            (float) ($revenue['week_refunded'] ?? 0)
        );
        $metrics['revenue_month'] = $this->paymentService->calculateNetCollected(
            (float) ($revenue['month_collected'] ?? 0),
            (float) ($revenue['month_refunded'] ?? 0)
        );
        $metrics['cancelled_this_month'] = $cancelledThisMonth;
        $metrics['receivable'] = (float) $receivable;
        $metrics['top_services'] = $topServices;
        $metrics['low_stock'] = $lowStock;
        $metrics['low_stock_threshold'] = $threshold;

        return $metrics;
    }

    public function slotSuggestions(): array
    {
        $timezone = new \DateTimeZone((string) site_config('timezone', 'Asia/Ho_Chi_Minh'));
        $today = \App\Libraries\AppClock::now()->setTimezone($timezone)->format('Y-m-d');
        $start = (new \DateTimeImmutable($today, $timezone))->modify('-29 days')->format('Y-m-d');
        $tomorrow = (new \DateTimeImmutable($today, $timezone))->modify('+1 day')->format('Y-m-d');

        $rows = $this->db->query(
            "WITH RECURSIVE dates(d) AS (
                SELECT CAST(? AS DATE)
                UNION ALL
                SELECT DATE_ADD(d, INTERVAL 1 DAY) FROM dates WHERE d < ?
             ),
             denominators AS (
                SELECT ts.id AS time_slot_id, ts.start_time, ts.end_time,
                       COUNT(*) AS open_slots
                FROM dates d
                CROSS JOIN courts c
                CROSS JOIN time_slots ts
                WHERE c.status = 'active' AND ts.is_active = 1
                  AND NOT EXISTS (
                      SELECT 1 FROM court_closures cc
                      WHERE cc.court_id = c.id AND cc.closure_date = d.d
                  )
                GROUP BY ts.id, ts.start_time, ts.end_time
             ),
             occupancies AS (
                SELECT bs.time_slot_id, COUNT(*) AS occupied_slots
                FROM booking_slots bs
                JOIN bookings b ON b.id = bs.booking_id
                JOIN courts c ON c.id = bs.court_id
                JOIN time_slots ts ON ts.id = bs.time_slot_id
                WHERE bs.booking_date >= ? AND bs.booking_date < ?
                  AND bs.status = 'active'
                  AND b.status IN ('confirmed', 'completed')
                  AND c.status = 'active' AND ts.is_active = 1
                  AND NOT EXISTS (
                      SELECT 1 FROM court_closures cc
                      WHERE cc.court_id = bs.court_id AND cc.closure_date = bs.booking_date
                  )
                GROUP BY bs.time_slot_id
             )
             SELECT den.time_slot_id, den.start_time, den.end_time, den.open_slots,
                    COALESCE(occ.occupied_slots, 0) AS occupied_slots
             FROM denominators den
             LEFT JOIN occupancies occ ON occ.time_slot_id = den.time_slot_id
             WHERE den.open_slots > 0
             ORDER BY den.start_time ASC",
            [$start, $today, $start, $tomorrow]
        )->getResultArray();

        $suggestions = [];
        foreach ($rows as $row) {
            $percent = $row['open_slots'] > 0
                ? round(((float) $row['occupied_slots'] * 100) / (float) $row['open_slots'], 2)
                : 0;
            $suggestions[] = [
                'time_slot_id' => (int) $row['time_slot_id'],
                'start_time' => substr((string) $row['start_time'], 0, 5),
                'end_time' => substr((string) $row['end_time'], 0, 5),
                'percent' => $percent,
                'suggestion' => $percent < 30
                    ? 'Cân nhắc giảm giá hoặc khuyến mãi'
                    : ($percent >= 80 ? 'Cân nhắc tăng giá' : ''),
            ];
        }

        $low = $suggestions;
        usort($low, static fn (array $a, array $b): int =>
            $a['percent'] <=> $b['percent'] ?: strcmp($a['start_time'], $b['start_time']));
        $high = $suggestions;
        usort($high, static fn (array $a, array $b): int =>
            $b['percent'] <=> $a['percent'] ?: strcmp($a['start_time'], $b['start_time']));

        return [
            'low' => array_slice($low, 0, 3),
            'high' => array_slice($high, 0, 3),
        ];
    }

    public function revenueReport(array $input): array
    {
        $filters = $this->normalizeFilters($input, true);
        $bounds = $this->dateBounds($filters);
        $bucketExpression = match ($filters['group']) {
            'month' => "DATE_FORMAT(p.paid_at, '%Y-%m-01')",
            'week' => 'DATE_SUB(DATE(p.paid_at), INTERVAL WEEKDAY(p.paid_at) DAY)',
            default => 'DATE(p.paid_at)',
        };

        $timeline = $this->db->query(
            "SELECT $bucketExpression AS bucket,
                    SUM(CASE WHEN p.payment_type IN ('deposit', 'payment') THEN p.amount ELSE 0 END) AS collected,
                    SUM(CASE WHEN p.payment_type = 'refund' THEN p.amount ELSE 0 END) AS refunded
             FROM payments p
             WHERE p.status = 'paid' AND p.paid_at >= ? AND p.paid_at < ?
             GROUP BY bucket
             ORDER BY bucket ASC",
            [$bounds['start'], $bounds['end']]
        )->getResultArray();
        foreach ($timeline as &$row) {
            $row['collected'] = (float) $row['collected'];
            $row['refunded'] = (float) $row['refunded'];
            $row['net'] = $this->paymentService->calculateNetCollected($row['collected'], $row['refunded']);
        }
        unset($row);

        $byMethod = $this->db->query(
            "SELECT p.method,
                    SUM(CASE WHEN p.payment_type IN ('deposit', 'payment') THEN p.amount ELSE 0 END) AS collected,
                    SUM(CASE WHEN p.payment_type = 'refund' THEN p.amount ELSE 0 END) AS refunded
             FROM payments p
             WHERE p.status = 'paid' AND p.paid_at >= ? AND p.paid_at < ?
             GROUP BY p.method
             ORDER BY p.method ASC",
            [$bounds['start'], $bounds['end']]
        )->getResultArray();
        foreach ($byMethod as &$row) {
            $row['collected'] = (float) $row['collected'];
            $row['refunded'] = (float) $row['refunded'];
            $row['net'] = $this->paymentService->calculateNetCollected($row['collected'], $row['refunded']);
        }
        unset($row);

        $retentionTotals = $this->db->query(
            "SELECT
                SUM(CASE WHEN p.payment_type IN ('deposit', 'payment') THEN p.amount ELSE 0 END) AS collected,
                SUM(CASE WHEN p.payment_type = 'refund' THEN p.amount ELSE 0 END) AS refunded
             FROM payments p
             JOIN bookings b ON b.id = p.booking_id
             WHERE p.status = 'paid'
               AND p.paid_at >= ? AND p.paid_at < ?
               AND b.status IN ('cancelled', 'expired')",
            [$bounds['start'], $bounds['end']]
        )->getRowArray();
        $cancellationFee = $this->paymentService->calculateNetCollected(
            (float) ($retentionTotals['collected'] ?? 0),
            (float) ($retentionTotals['refunded'] ?? 0)
        );

        $courtTotal = (float) $this->db->query(
            "SELECT COALESCE(SUM(
                        CASE WHEN bs.status = 'active' THEN bs.price_snapshot
                             WHEN bs.status = 'released' THEN bs.retained_amount
                             ELSE 0 END
                    ), 0) AS revenue
             FROM booking_slots bs
             JOIN bookings b ON b.id = bs.booking_id AND b.status = 'completed'
             WHERE bs.status IN ('active', 'released') AND bs.booking_date BETWEEN ? AND ?",
            [$filters['from'], $filters['to']]
        )->getRow()->revenue;

        $byService = $this->db->query(
            "SELECT s.id, s.name, SUM(bs.quantity) AS quantity,
                    SUM(bs.quantity * bs.price_snapshot) AS revenue
             FROM booking_services bs
             JOIN bookings b ON b.id = bs.booking_id AND b.status = 'completed'
             JOIN services s ON s.id = bs.service_id
             WHERE EXISTS (
                 SELECT 1 FROM booking_slots played
                 WHERE played.booking_id = b.id
                   AND played.status = 'active'
                   AND played.booking_date BETWEEN ? AND ?
             )
             GROUP BY s.id, s.name
             ORDER BY revenue DESC, s.name ASC",
            [$filters['from'], $filters['to']]
        )->getResultArray();

        $completedTotal = (float) $this->db->query(
            "SELECT COALESCE(SUM(b.total_amount), 0) AS total
             FROM bookings b
             WHERE b.status = 'completed'
               AND EXISTS (
                   SELECT 1 FROM booking_slots played
                   WHERE played.booking_id = b.id
                     AND played.status = 'active'
                     AND played.booking_date BETWEEN ? AND ?
               )",
            [$filters['from'], $filters['to']]
        )->getRow()->total;

        foreach ($byService as &$row) {
            $row['revenue'] = (float) $row['revenue'];
        }
        unset($row);

        $serviceTotal = array_sum(array_column($byService, 'revenue'));
        $collectedTotal = array_sum(array_column($timeline, 'collected'));
        $refundedTotal = array_sum(array_column($timeline, 'refunded'));

        return [
            'filters' => $filters,
            'timeline' => $timeline,
            'by_method' => $byMethod,
            'by_service' => $byService,
            'cancellation_fee' => $cancellationFee,
            'totals' => [
                'collected' => $collectedTotal,
                'refunded' => $refundedTotal,
                'net' => $this->paymentService->calculateNetCollected($collectedTotal, $refundedTotal),
                'court' => $courtTotal,
                'service' => $serviceTotal,
                'completed' => $completedTotal,
            ],
            'has_data' => $timeline !== [] || $courtTotal > 0 || $byService !== [],
        ];
    }

    public function customerReport(array $input): array
    {
        $filters = $this->normalizeFilters($input, false);
        $bounds = $this->dateBounds($filters);
        $customers = $this->db->query(
            "SELECT u.id, u.full_name, u.phone,
                    SUM(CASE WHEN b.status = 'completed' THEN 1 ELSE 0 END) AS completed_count,
                    SUM(CASE WHEN b.status = 'completed' THEN b.total_amount ELSE 0 END) AS completed_spend,
                    SUM(CASE WHEN b.status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_count,
                    COUNT(b.id) AS total_count
             FROM users u
             LEFT JOIN bookings b
               ON b.customer_id = u.id AND b.created_at >= ? AND b.created_at < ?
             WHERE u.role = 'customer' AND u.is_guest = 0
             GROUP BY u.id, u.full_name, u.phone
             HAVING COUNT(b.id) > 0",
            [$bounds['start'], $bounds['end']]
        )->getResultArray();

        foreach ($customers as &$customer) {
            $customer['completed_count'] = (int) $customer['completed_count'];
            $customer['completed_spend'] = (float) $customer['completed_spend'];
            $customer['cancelled_count'] = (int) $customer['cancelled_count'];
            $customer['total_count'] = (int) $customer['total_count'];
            $customer['cancellation_rate'] = $customer['total_count'] > 0
                ? round($customer['cancelled_count'] * 100 / $customer['total_count'], 2)
                : 0;
        }
        unset($customer);

        $topCompleted = array_values(array_filter(
            $customers,
            static fn (array $customer): bool => $customer['completed_count'] > 0
        ));
        usort($topCompleted, static fn (array $a, array $b): int =>
            [$b['completed_count'], $b['completed_spend'], $a['full_name']]
            <=> [$a['completed_count'], $a['completed_spend'], $b['full_name']]
        );

        $topCancelled = array_values(array_filter(
            $customers,
            static fn (array $customer): bool => $customer['cancelled_count'] > 0
        ));
        usort($topCancelled, static fn (array $a, array $b): int =>
            [$b['cancelled_count'], $b['cancellation_rate'], $a['full_name']]
            <=> [$a['cancelled_count'], $a['cancellation_rate'], $b['full_name']]
        );

        return [
            'filters' => $filters,
            'top_completed' => array_slice($topCompleted, 0, 10),
            'top_cancelled' => array_slice($topCancelled, 0, 10),
            'customers' => $customers,
            'has_data' => $customers !== [],
        ];
    }

    public function revenueCsv(array $input, string $dataset, string $exportedBy = ''): array
    {
        $report = $this->revenueReport($input);
        $filters = $report['filters'];
        [$headers, $rows, $types, $totals] = match ($dataset) {
            'timeline' => [
                ['Kỳ', 'Tiền thu (đồng)', 'Hoàn tiền (đồng)', 'Thực thu ròng (đồng)'],
                array_map(static fn (array $row): array => [
                    $row['bucket'],
                    $row['collected'],
                    $row['refunded'],
                    $row['net'],
                ], $report['timeline']),
                ['date', 'money', 'money', 'money'],
                [null, $report['totals']['collected'], $report['totals']['refunded'], $report['totals']['net']],
            ],
            'service' => [
                ['Dịch vụ', 'Số lượng', 'Doanh thu dịch vụ (đồng)'],
                array_map(static fn (array $row): array => [
                    $row['name'],
                    $row['quantity'],
                    $row['revenue'],
                ], $report['by_service']),
                ['text', 'number', 'money'],
                [null, array_sum(array_column($report['by_service'], 'quantity')), $report['totals']['service']],
            ],
            'method' => [
                ['Phương thức', 'Tiền thu (đồng)', 'Hoàn tiền (đồng)', 'Thực thu ròng (đồng)'],
                array_map(static fn (array $row): array => [
                    ['cash' => 'Tiền mặt', 'transfer' => 'Chuyển khoản'][$row['method']] ?? $row['method'],
                    $row['collected'],
                    $row['refunded'],
                    $row['net'],
                ], $report['by_method']),
                ['text', 'money', 'money', 'money'],
                [
                    null,
                    array_sum(array_column($report['by_method'], 'collected')),
                    array_sum(array_column($report['by_method'], 'refunded')),
                    array_sum(array_column($report['by_method'], 'net')),
                ],
            ],
            'composition' => [
                ['Hạng mục', 'Doanh thu (đồng)', 'Tỷ trọng (%)'],
                [
                    ['Sân', $report['totals']['court'], $report['totals']['completed'] > 0 ? $report['totals']['court'] * 100 / $report['totals']['completed'] : 0],
                    ['Dịch vụ', $report['totals']['service'], $report['totals']['completed'] > 0 ? $report['totals']['service'] * 100 / $report['totals']['completed'] : 0],
                ],
                ['text', 'money', 'percent'],
                [null, $report['totals']['court'] + $report['totals']['service'], $report['totals']['completed'] > 0 ? ($report['totals']['court'] + $report['totals']['service']) * 100 / $report['totals']['completed'] : 0],
            ],
            default => throw new \InvalidArgumentException('Loại dữ liệu xuất không hợp lệ.'),
        };

        $filename = sprintf('bao-cao-doanh-thu-%s_%s', $filters['from'], $filters['to']);
        if ($dataset !== 'timeline') {
            $filename = sprintf('bao-cao-doanh-thu-%s-%s_%s', $dataset, $filters['from'], $filters['to']);
        }

        return (new ReportExportService())->generate(
            $filename,
            'BÁO CÁO DOANH THU',
            $filters['from'],
            $filters['to'],
            $exportedBy,
            $headers,
            $rows,
            $types,
            $totals
        );
    }

    public function customerCsv(array $input, string $dataset, string $exportedBy = ''): array
    {
        $report = $this->customerReport($input);
        $customers = match ($dataset) {
            'completed' => $report['top_completed'],
            'cancelled' => $report['top_cancelled'],
            default => throw new \InvalidArgumentException('Loại dữ liệu xuất không hợp lệ.'),
        };
        $rows = array_map(static fn (array $customer): array => [
                $customer['full_name'],
                $customer['phone'],
                $customer['completed_count'],
                $customer['completed_spend'],
                $customer['cancelled_count'],
                $customer['total_count'],
                $customer['cancellation_rate'],
            ], $customers);
        $cancelledCount = array_sum(array_column($customers, 'cancelled_count'));
        $totalCount = array_sum(array_column($customers, 'total_count'));
        $totals = [
            null,
            null,
            array_sum(array_column($customers, 'completed_count')),
            array_sum(array_column($customers, 'completed_spend')),
            $cancelledCount,
            $totalCount,
            $totalCount > 0 ? $cancelledCount * 100 / $totalCount : 0,
        ];

        return (new ReportExportService())->generate(
            sprintf('bao-cao-khach-hang-%s_%s_%s', $dataset, $report['filters']['from'], $report['filters']['to']),
            'BÁO CÁO KHÁCH HÀNG',
            $report['filters']['from'],
            $report['filters']['to'],
            $exportedBy,
            ['Họ tên', 'Số điện thoại', 'Đơn hoàn thành', 'Tổng chi tiêu (đồng)', 'Đơn hủy', 'Tổng đơn trong kỳ', 'Tỷ lệ hủy (%)'],
            $rows,
            ['text', 'text', 'number', 'money', 'number', 'number', 'percent'],
            $totals
        );
    }

    private function normalizeFilters(array $input, bool $includeGroup): array
    {
        $timezone = new \DateTimeZone((string) site_config('timezone', 'Asia/Ho_Chi_Minh'));
        $today = new \DateTimeImmutable('today', $timezone);
        $to = trim((string) ($input['to'] ?? $today->format('Y-m-d')));
        if (! $this->isValidDate($to)) {
            throw new \InvalidArgumentException('Ngày kết thúc không hợp lệ.');
        }

        $defaultFrom = (new \DateTimeImmutable($to, $timezone))
            ->modify('-29 days')
            ->format('Y-m-d');
        $from = trim((string) ($input['from'] ?? $defaultFrom));
        if (! $this->isValidDate($from)) {
            throw new \InvalidArgumentException('Ngày bắt đầu không hợp lệ.');
        }
        if ($from > $to) {
            throw new \InvalidArgumentException('Ngày bắt đầu phải trước hoặc bằng ngày kết thúc.');
        }

        $filters = ['from' => $from, 'to' => $to];
        if ($includeGroup) {
            $group = (string) ($input['group'] ?? 'day');
            if (! in_array($group, ['day', 'week', 'month'], true)) {
                throw new \InvalidArgumentException('Cách nhóm báo cáo không hợp lệ.');
            }
            $filters['group'] = $group;
        }

        return $filters;
    }

    private function isValidDate(string $date): bool
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }

        return checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4));
    }

    private function dateBounds(array $filters): array
    {
        $timezone = new \DateTimeZone((string) site_config('timezone', 'Asia/Ho_Chi_Minh'));
        $end = (new \DateTimeImmutable($filters['to'], $timezone))
            ->modify('+1 day')
            ->format('Y-m-d 00:00:00');

        return [
            'start' => $filters['from'] . ' 00:00:00',
            'end' => $end,
        ];
    }

}

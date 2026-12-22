<?php

namespace App\Libraries;

use DateTimeImmutable;
use DateTimeZone;
use App\Libraries\AppClock;

class BookingNoticeHelper
{
    public static function notice(
        array $booking,
        ?DateTimeImmutable $now = null,
        array $slots = [],
        array $paymentSummary = []
    ): ?array {
        $timezone = new DateTimeZone((string) site_config('timezone', 'Asia/Ho_Chi_Minh'));
        $now = ($now ?? AppClock::now())->setTimezone($timezone);
        $phone = trim((string) site_config('business_phone', ''));

        return match ((string) ($booking['status'] ?? '')) {
            'cancelled' => self::cancelledNotice($paymentSummary),
            'expired' => [
                'tone' => 'secondary',
                'message' => 'Đơn đã hết hạn giữ chỗ. Nếu bạn đã chuyển khoản, liên hệ ' . $phone . '.',
            ],
            'completed' => [
                'tone' => 'success',
                'message' => 'Đơn đã hoàn thành. Cảm ơn bạn!',
            ],
            'pending_payment', 'reserved' => self::holdNotice($booking, $now, $phone),
            'confirmed' => self::confirmedNotice($now, $slots, $phone),
            default => null,
        };
    }

    public static function cancellationDeadline(array $slots, ?DateTimeImmutable $now = null): ?DateTimeImmutable
    {
        $timezone = new DateTimeZone((string) site_config('timezone', 'Asia/Ho_Chi_Minh'));
        $now = ($now ?? AppClock::now())->setTimezone($timezone);
        $starts = [];

        foreach ($slots as $slot) {
            if (($slot['status'] ?? 'active') !== 'active') {
                continue;
            }
            $date = $slot['booking_date'] ?? $slot['date'] ?? null;
            $time = $slot['start_time'] ?? null;
            if (! is_string($date) || ! is_string($time) || $date === '' || $time === '') {
                continue;
            }
            $start = new DateTimeImmutable($date . ' ' . $time, $timezone);
            if ($start > $now) {
                $starts[] = $start;
            }
        }

        if ($starts === []) {
            return null;
        }

        usort($starts, static fn (DateTimeImmutable $left, DateTimeImmutable $right): int => $left <=> $right);
        $hours = max(0, (int) site_config('min_cancel_hours', '0'));

        return $starts[0]->modify('-' . $hours . ' hours');
    }

    private static function holdNotice(array $booking, DateTimeImmutable $now, string $phone): ?array
    {
        $expiry = self::parseDate($booking['hold_expires_at'] ?? null);
        if ($expiry === null || $expiry <= $now) {
            return null;
        }

        if (! empty($booking['transfer_reported_at'])) {
            return [
                'tone' => 'info',
                'message' => 'Đã báo chuyển khoản, chờ nhân viên xác nhận. Cần hỗ trợ liên hệ ' . $phone . '.',
            ];
        }

        return [
            'tone' => 'warning',
            'message' => 'Vui lòng chuyển khoản trước ' . $expiry->format('H:i d/m/Y') . '.',
            'hold_expires_at' => $expiry->getTimestamp(),
            'can_report_transfer' => true,
        ];
    }

    private static function confirmedNotice(DateTimeImmutable $now, array $slots, string $phone): array
    {
        $deadline = self::cancellationDeadline($slots, $now);
        if ($deadline !== null && $deadline > $now) {
            return [
                'tone' => 'success',
                'message' => 'Đơn đã xác nhận',
                'secondary' => 'Bạn có thể hủy trước ' . $deadline->format('H:i d/m/Y') . '.',
                'can_cancel' => true,
            ];
        }

        return [
            'tone' => 'success',
            'message' => 'Đơn đã xác nhận',
            'secondary' => 'Đã quá hạn hủy, liên hệ ' . $phone . ' nếu cần hỗ trợ.',
            'can_cancel' => false,
        ];
    }

    private static function cancelledNotice(array $paymentSummary): array
    {
        $received = (float) ($paymentSummary['amount_received'] ?? 0);
        $refunded = (float) ($paymentSummary['amount_refunded'] ?? 0);
        $message = 'Đơn đã hủy';
        if ($refunded > 0) {
            $message .= '. Số tiền đã hoàn: ' . number_format($refunded, 0, ',', '.') . ' đ';
        }
        $retained = max(0, $received - $refunded);
        if ($retained > 0) {
            $message .= ($refunded > 0 ? '; ' : '. ') . 'số tiền đã giữ lại: '
                . number_format($retained, 0, ',', '.') . ' đ';
        }

        return ['tone' => 'secondary', 'message' => $message . '.'];
    }

    private static function parseDate(mixed $value): ?DateTimeImmutable
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return new DateTimeImmutable($value, new DateTimeZone((string) site_config('timezone', 'Asia/Ho_Chi_Minh')));
    }
}

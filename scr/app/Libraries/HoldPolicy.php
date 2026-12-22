<?php

namespace App\Libraries;

use DateTimeImmutable;

final class HoldPolicy
{
    public static function holdUntil(array $customer, array $slots, DateTimeImmutable $now): DateTimeImmutable
    {
        $minutes = max(1, (int) site_config('hold_minutes', '15'));
        $firstStart = self::earliestStart($slots);

        if (self::hasCompletedBooking((int) $customer['id'])
            && self::isNotBlocked($customer, $now)
            && $firstStart !== null
            && ($firstStart->getTimestamp() - $now->getTimestamp())
                > max(0, (int) site_config('advance_hours', '24')) * 3600) {
            $minutes = max(1, (int) site_config('hold_minutes_advance', '60'));
        }

        $expiry = $now->modify('+' . $minutes . ' minutes');
        $boundary = self::holdingBoundary($slots, $now);
        if ($boundary === null) {
            return $expiry > $now ? $expiry : $now->modify('+1 minute');
        }
        if ($boundary->getTimestamp() - $now->getTimestamp() <= 300) {
            throw new \DomainException(
                'Khung giờ sắp kết thúc, vui lòng đặt tại quầy hoặc liên hệ '
                . site_config('business_phone', '0900 000 000')
            );
        }

        $holdUntil = $expiry < $boundary ? $expiry : $boundary;
        return $holdUntil > $now ? $holdUntil : $now->modify('+1 minute');
    }

    public static function holdingBoundary(array $slots, DateTimeImmutable $now): ?DateTimeImmutable
    {
        $earliest = self::earliestStart($slots);
        if ($earliest === null) {
            return null;
        }
        if ($earliest > $now) {
            return $earliest;
        }

        $earliestEnd = null;
        foreach ($slots as $slot) {
            $start = $slot['start_at'] ?? null;
            $end = $slot['end_at'] ?? null;
            if (! ($start instanceof DateTimeImmutable) || ! ($end instanceof DateTimeImmutable) || $start != $earliest) {
                continue;
            }
            if ($earliestEnd === null || $end < $earliestEnd) {
                $earliestEnd = $end;
            }
        }
        return $earliestEnd !== null ? $earliestEnd : $earliest;
    }

    public static function earliestStart(array $slots): ?DateTimeImmutable
    {
        $earliest = null;
        foreach ($slots as $slot) {
            $start = $slot['start_at'] ?? null;
            if ($start instanceof DateTimeImmutable && ($earliest === null || $start < $earliest)) {
                $earliest = $start;
            }
        }

        return $earliest;
    }

    private static function hasCompletedBooking(int $customerId): bool
    {
        return $customerId > 0
            && \Config\Database::connect()->table('bookings')
                ->where('customer_id', $customerId)
                ->where('status', 'completed')
                ->countAllResults() > 0;
    }

    private static function isNotBlocked(array $customer, DateTimeImmutable $now): bool
    {
        $blockedUntil = trim((string) ($customer['booking_blocked_until'] ?? ''));
        if ($blockedUntil === '') {
            return true;
        }

        return new DateTimeImmutable($blockedUntil, $now->getTimezone()) <= $now;
    }
}

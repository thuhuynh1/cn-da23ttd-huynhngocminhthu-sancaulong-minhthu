<?php

namespace App\Libraries;

use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

final class AppClock
{
    public static function now(): DateTimeImmutable
    {
        $timezone = new DateTimeZone((string) site_config('timezone', 'Asia/Ho_Chi_Minh'));
        $environment = strtolower((string) env('CI_ENVIRONMENT', ENVIRONMENT));
        $fakeNow = trim((string) env('app.fakeNow', ''));

        if ($environment !== 'production' && $fakeNow !== '') {
            try {
                return (new DateTimeImmutable($fakeNow, $timezone))->setTimezone($timezone);
            } catch (\Throwable $exception) {
                throw new RuntimeException('Giá trị app.fakeNow không hợp lệ.', 0, $exception);
            }
        }

        return new DateTimeImmutable('now', $timezone);
    }
}

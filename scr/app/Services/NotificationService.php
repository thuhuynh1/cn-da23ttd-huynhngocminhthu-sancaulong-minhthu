<?php

namespace App\Services;

use App\Models\NotificationModel;
use App\Models\UserModel;

class NotificationService
{
    protected NotificationModel $notificationModel;
    protected UserModel $userModel;

    public function __construct()
    {
        $this->notificationModel = new NotificationModel();
        $this->userModel = new UserModel();
    }

    public function create(int $userId, string $type, string $title, string $body, ?string $link = null): int
    {
        if ($userId <= 0
            || trim($type) === ''
            || mb_strlen($type) > 50
            || trim($title) === ''
            || mb_strlen($title) > 150
            || mb_strlen($body) > 500) {
            throw new \InvalidArgumentException('Thông tin thông báo không hợp lệ.');
        }

        $link = $this->validateInternalLink($link);
        $notificationId = $this->notificationModel->insert([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'link' => $link,
            'is_read' => 0,
        ], true);

        if (! $notificationId) {
            throw new \RuntimeException('Không thể tạo thông báo.');
        }

        $this->notificationModel->pruneForUser($userId);
        $user = $this->userModel->find($userId);
        if ($user !== null
            && in_array($user['role'] ?? '', ['staff', 'admin'], true)
            && ($user['status'] ?? '') === 'active'
            && (int) ($user['is_guest'] ?? 0) === 0
            && (int) ($user['email_notifications'] ?? 1) === 1) {
            (new MailService())->queueNotification(
                $userId,
                (int) $notificationId,
                $type,
                $title,
                $body,
                $link
            );
        }

        return (int) $notificationId;
    }

    public function notifyRole(string $role, string $type, string $title, string $body, ?string $link = null): int
    {
        $users = $this->userModel
            ->select('id')
            ->where('role', $role)
            ->where('status', 'active')
            ->where('is_guest', 0)
            ->findAll();

        $created = 0;
        foreach ($users as $user) {
            try {
                $this->create((int) $user['id'], $type, $title, $body, $link);
                $created++;
            } catch (\Throwable $exception) {
                log_message(
                    'error',
                    'Notification creation failed for user {userId} (type {type}): {errorType}.',
                    ['userId' => $user['id'], 'type' => $type, 'errorType' => get_class($exception)]
                );
            }
        }

        return $created;
    }

    public function notifyBookingCustomer(int $userId, string $type, string $title, string $body, ?string $link = null): bool
    {
        $user = $this->userModel->find($userId);
        if (! $user || $user['role'] !== 'customer' || (int) ($user['is_guest'] ?? 0) === 1) {
            return false;
        }

        $this->create($userId, $type, $title, $body, $link);

        return true;
    }

    public function unreadCount(int $userId): int
    {
        $unread = array_filter(
            $this->currentNotifications($userId),
            static fn (array $notification): bool => empty($notification['is_read'])
        );

        return count($unread);
    }

    public function latest(int $userId, int $limit = 10): array
    {
        return array_slice($this->currentNotifications($userId), 0, max(1, min(10, $limit)));
    }

    public function page(int $userId, int $page, int $limit = 20): array
    {
        $page = max(1, $page);
        $limit = max(1, min(50, $limit));
        $items = $this->currentNotifications($userId);

        return [
            'items' => array_slice($items, ($page - 1) * $limit, $limit),
            'total' => count($items),
            'page' => $page,
            'limit' => $limit,
        ];
    }

    private function currentNotifications(int $userId): array
    {
        $items = $this->notificationModel->recentForUser($userId);
        $references = [];
        foreach ($items as $index => $notification) {
            $link = (string) ($notification['link'] ?? '');
            if (preg_match('#^/admin/(?:bookings|payments)/(\d+)$#D', $link, $matches) === 1) {
                $references[$index] = ['id' => (int) $matches[1]];
            } elseif (preg_match('#^/booking/detail/(.+)$#D', $link, $matches) === 1) {
                $references[$index] = ['code' => rawurldecode($matches[1])];
            }
        }
        if ($references === []) {
            return $items;
        }

        $bookingIds = array_values(array_unique(array_filter(array_column($references, 'id'))));
        $bookingCodes = array_values(array_unique(array_filter(array_column($references, 'code'))));
        $builder = \Config\Database::connect()->table('bookings')
            ->select('id, code, status, transfer_reported_at');
        $builder->groupStart();
        if ($bookingIds !== []) {
            $builder->whereIn('id', $bookingIds);
        }
        if ($bookingCodes !== []) {
            if ($bookingIds !== []) {
                $builder->orWhereIn('code', $bookingCodes);
            } else {
                $builder->whereIn('code', $bookingCodes);
            }
        }
        $rows = $builder->groupEnd()->get()->getResultArray();
        $bookingsById = [];
        $bookingsByCode = [];
        foreach ($rows as $booking) {
            $bookingsById[(int) $booking['id']] = $booking;
            $bookingsByCode[(string) $booking['code']] = $booking;
        }

        $filtered = [];
        $seenGroups = [];
        foreach ($items as $index => $notification) {
            if (! isset($references[$index])) {
                $filtered[] = $notification;
                continue;
            }
            $reference = $references[$index];
            $booking = isset($reference['id'])
                ? ($bookingsById[$reference['id']] ?? null)
                : ($bookingsByCode[$reference['code']] ?? null);
            if ($booking === null || ! $this->isNotificationCurrent($notification, $booking)) {
                continue;
            }

            $group = $this->bookingNotificationGroup((string) $notification['type']);
            if ($group === null) {
                $filtered[] = $notification;
                continue;
            }
            $groupKey = (int) $booking['id'] . ':' . $group;
            if (isset($seenGroups[$groupKey])) {
                continue;
            }
            $seenGroups[$groupKey] = true;
            $filtered[] = $notification;
        }

        return $filtered;
    }

    private function isNotificationCurrent(array $notification, array $booking): bool
    {
        $status = (string) $booking['status'];
        return match ((string) ($notification['type'] ?? '')) {
            'new_booking' => in_array($status, ['pending_payment', 'reserved'], true),
            'transfer_reported' => in_array($status, ['pending_payment', 'reserved'], true)
                && ! empty($booking['transfer_reported_at']),
            'booking_confirmed' => $status === 'confirmed',
            'booking_cancelled', 'customer_cancellation' => $status === 'cancelled',
            'booking_expired', 'transfer_report_expired' => $status === 'expired',
            default => true,
        };
    }

    private function bookingNotificationGroup(string $type): ?string
    {
        return match ($type) {
            'new_booking', 'transfer_reported' => 'hold',
            'booking_confirmed', 'booking_cancelled', 'customer_cancellation',
            'booking_expired', 'transfer_report_expired' => 'status',
            default => null,
        };
    }

    public function findForUser(int $userId, int $notificationId): ?array
    {
        return $this->notificationModel->findForUser($userId, $notificationId);
    }

    public function markRead(int $userId, int $notificationId): bool
    {
        return $this->notificationModel->markReadForUser($userId, $notificationId);
    }

    public function markAllRead(int $userId): void
    {
        $this->notificationModel->markAllReadForUser($userId);
    }

    public function validateInternalLink(?string $link): ?string
    {
        if ($link === null || $link === '') {
            return null;
        }

        if ($link[0] !== '/'
            || str_contains($link, '//')
            || str_contains($link, '\\')
            || preg_match('/[\x00-\x20]/', $link)
            || stripos($link, 'javascript:') !== false
            || str_contains($link, '?')
            || str_contains($link, '#')) {
            throw new \InvalidArgumentException('Liên kết thông báo phải là đường dẫn nội bộ hợp lệ.');
        }

        return $link;
    }
}

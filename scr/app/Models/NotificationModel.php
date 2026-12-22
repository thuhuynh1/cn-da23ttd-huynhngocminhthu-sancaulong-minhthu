<?php

namespace App\Models;

class NotificationModel extends BaseModel
{
    protected $table = 'notifications';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'user_id',
        'type',
        'title',
        'body',
        'link',
        'is_read',
        'created_at',
        'read_at',
    ];

    public function unreadCountForUser(int $userId): int
    {
        return $this->where('user_id', $userId)
            ->where('is_read', 0)
            ->countAllResults();
    }

    public function latestForUser(int $userId, int $limit = 10): array
    {
        return $this->where('user_id', $userId)
            ->orderBy('created_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->findAll(max(1, min(10, $limit)));
    }

    public function recentForUser(int $userId): array
    {
        return $this->where('user_id', $userId)
            ->orderBy('created_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->findAll(100);
    }

    public function pageForUser(int $userId, int $page, int $limit = 20): array
    {
        $page = max(1, $page);
        $limit = max(1, min(50, $limit));
        $query = $this->where('user_id', $userId)
            ->orderBy('created_at', 'DESC')
            ->orderBy('id', 'DESC');

        return [
            'items' => $query->findAll($limit, ($page - 1) * $limit),
            'total' => $this->where('user_id', $userId)->countAllResults(),
            'page' => $page,
            'limit' => $limit,
        ];
    }

    public function findForUser(int $userId, int $notificationId): ?array
    {
        return $this->where('user_id', $userId)
            ->where('id', $notificationId)
            ->first();
    }

    public function markReadForUser(int $userId, int $notificationId): bool
    {
        $notification = $this->findForUser($userId, $notificationId);
        if ($notification === null) {
            return false;
        }

        if (! $notification['is_read']) {
            $this->where('user_id', $userId)
                ->where('id', $notificationId)
                ->set(['is_read' => 1, 'read_at' => date('Y-m-d H:i:s')])
                ->update();
        }

        return true;
    }

    public function markAllReadForUser(int $userId): void
    {
        $this->where('user_id', $userId)
            ->where('is_read', 0)
            ->set(['is_read' => 1, 'read_at' => date('Y-m-d H:i:s')])
            ->update();
    }

    public function pruneForUser(int $userId): void
    {
        $this->db->query(
            'DELETE FROM notifications
             WHERE user_id = ?
               AND id NOT IN (
                   SELECT id FROM (
                       SELECT id FROM notifications
                       WHERE user_id = ?
                       ORDER BY created_at DESC, id DESC
                       LIMIT 100
                   ) AS recent_notifications
               )',
            [$userId, $userId]
        );
    }
}

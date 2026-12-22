<?php

namespace App\Models;

class ChatModel extends BaseModel
{
    protected $table = 'chat_messages';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'booking_id',
        'sender_id',
        'receiver_id',
        'receiver_role',
        'message',
        'is_read',
    ];

    protected UserModel $userModel;

    public function __construct()
    {
        parent::__construct();
        $this->userModel = new UserModel();
    }

    public function getMessages(int $senderId, int $otherId, int $limit = 50): array
    {
        if ($senderId <= 0 || $otherId <= 0) {
            throw new \InvalidArgumentException('Người tham gia cuộc trò chuyện không hợp lệ.');
        }

        $limit = max(1, min(100, $limit));
        $messages = $this->db->table($this->table)
            ->select('chat_messages.*, sender.full_name AS sender_name')
            ->join('users AS sender', 'sender.id = chat_messages.sender_id')
            ->groupStart()
                ->groupStart()
                    ->where('chat_messages.sender_id', $senderId)
                    ->where('chat_messages.receiver_id', $otherId)
                ->groupEnd()
                ->orGroupStart()
                    ->where('chat_messages.sender_id', $otherId)
                    ->where('chat_messages.receiver_id', $senderId)
                ->groupEnd()
            ->groupEnd()
            ->orderBy('chat_messages.id', 'DESC')
            ->get($limit)
            ->getResultArray();

        return $this->decodeMessages(array_reverse($messages));
    }

    public function getMessagesForCustomer(
        int $customerId,
        ?int $bookingId = null,
        ?int $afterId = null,
        int $limit = 50,
        bool $filterBooking = false
    ): array {
        if ($customerId <= 0) {
            throw new \InvalidArgumentException('Khách hàng không hợp lệ.');
        }

        $query = $this->db->table($this->table)
            ->select('chat_messages.*, sender.full_name AS sender_name')
            ->join('users AS sender', 'sender.id = chat_messages.sender_id')
            ->groupStart()
                ->groupStart()
                    ->where('chat_messages.sender_id', $customerId)
                    ->where('chat_messages.receiver_role', 'staff')
                ->groupEnd()
                ->orGroupStart()
                    ->where('chat_messages.receiver_id', $customerId)
                    ->where('chat_messages.receiver_role', 'customer')
                ->groupEnd()
            ->groupEnd();

        if ($filterBooking) {
            if ($bookingId === null) {
                $query->where('chat_messages.booking_id', null);
            } else {
                $query->where('chat_messages.booking_id', $bookingId);
            }
        }

        if ($afterId !== null) {
            $query->where('chat_messages.id >', $afterId)
                ->orderBy('chat_messages.id', 'ASC');
            $messages = $query->get(max(1, min(100, $limit)))->getResultArray();
        } else {
            $messages = $query->orderBy('chat_messages.id', 'DESC')
                ->get(max(1, min(100, $limit)))
                ->getResultArray();
            $messages = array_reverse($messages);
        }

        return $this->decodeMessages($messages);
    }

    public function sendMessage(
        int $senderId,
        string $receiverRole,
        string $message,
        ?int $bookingId = null,
        ?int $receiverId = null
    ): int {
        $message = trim($message);
        if ($senderId <= 0 || ! in_array($receiverRole, ['staff', 'customer'], true)
            || $message === '' || mb_strlen($message, 'UTF-8') > 1000) {
            throw new \InvalidArgumentException('Nội dung tin nhắn không hợp lệ.');
        }

        $sender = $this->userModel->find($senderId);
        if (! $sender || ! in_array($sender['role'], ['customer', 'staff', 'admin'], true)) {
            throw new \InvalidArgumentException('Người gửi không hợp lệ.');
        }

        if ($sender['role'] === 'customer') {
            if ($receiverRole !== 'staff') {
                throw new \InvalidArgumentException('Khách hàng chỉ có thể nhắn cho nhân viên.');
            }
            $recipient = $this->primaryStaff();
            if ($recipient === null) {
                throw new \RuntimeException('Hiện chưa có nhân viên hỗ trợ.');
            }
            $receiverId = (int) $recipient['id'];
            $customerId = $senderId;
        } else {
            if ($receiverRole !== 'customer' || $receiverId === null) {
                throw new \InvalidArgumentException('Vui lòng chọn khách hàng nhận tin nhắn.');
            }
            $recipient = $this->findCustomer($receiverId);
            if ($recipient === null) {
                throw new \InvalidArgumentException('Khách hàng không tồn tại hoặc không hoạt động.');
            }
            $customerId = $receiverId;
        }

        if ($bookingId !== null && ! $this->customerOwnsBooking($bookingId, $customerId)) {
            throw new \InvalidArgumentException('Đơn đặt sân không thuộc cuộc trò chuyện này.');
        }

        $safeMessage = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $messageId = $this->insert([
            'booking_id'   => $bookingId,
            'sender_id'    => $senderId,
            'receiver_id'  => $receiverId,
            'receiver_role'=> $receiverRole,
            'message'      => $safeMessage,
            'is_read'      => 0,
        ], true);

        if (! $messageId) {
            throw new \RuntimeException('Không thể gửi tin nhắn.');
        }

        return (int) $messageId;
    }

    public function markRead(int $receiverId): void
    {
        $user = $this->userModel->find($receiverId);
        if (! $user) {
            return;
        }

        $query = $this->db->table($this->table)
            ->where('receiver_role', $user['role'] === 'customer' ? 'customer' : 'staff')
            ->where('is_read', 0);

        if ($user['role'] === 'customer') {
            $query->where('receiver_id', $receiverId);
        }

        $query->update(['is_read' => 1]);
    }

    public function markConversationRead(int $customerId, ?int $bookingId = null, bool $filterBooking = false): void
    {
        $query = $this->db->table($this->table)
            ->where('sender_id', $customerId)
            ->where('receiver_role', 'staff')
            ->where('is_read', 0);

        if ($filterBooking) {
            $query->where('booking_id', $bookingId);
        }

        $query->update(['is_read' => 1]);
    }

    public function getUnreadCount(int $userId): int
    {
        $user = $this->userModel->find($userId);
        if (! $user) {
            return 0;
        }

        $query = $this->db->table($this->table)->where('is_read', 0);
        if ($user['role'] === 'customer') {
            $query->where('receiver_id', $userId)->where('receiver_role', 'customer');
        } else {
            $query->where('receiver_role', 'staff');
        }

        return (int) $query->countAllResults();
    }

    public function getConversations(): array
    {
        $sql = <<<'SQL'
            SELECT customers.id AS customer_id,
                   customers.full_name,
                   customers.email,
                   (SELECT latest.message
                    FROM chat_messages AS latest
                    WHERE (latest.sender_id = customers.id AND latest.receiver_role = 'staff')
                       OR (latest.receiver_id = customers.id AND latest.receiver_role = 'customer')
                    ORDER BY latest.id DESC LIMIT 1) AS last_message,
                   (SELECT latest.created_at
                    FROM chat_messages AS latest
                    WHERE (latest.sender_id = customers.id AND latest.receiver_role = 'staff')
                       OR (latest.receiver_id = customers.id AND latest.receiver_role = 'customer')
                    ORDER BY latest.id DESC LIMIT 1) AS last_created_at,
                   (SELECT latest.booking_id
                    FROM chat_messages AS latest
                    WHERE (latest.sender_id = customers.id AND latest.receiver_role = 'staff')
                       OR (latest.receiver_id = customers.id AND latest.receiver_role = 'customer')
                    ORDER BY latest.id DESC LIMIT 1) AS last_booking_id,
                   (SELECT COUNT(*)
                    FROM chat_messages AS unread
                    WHERE unread.sender_id = customers.id
                      AND unread.receiver_role = 'staff'
                      AND unread.is_read = 0) AS unread_count
            FROM users AS customers
            WHERE customers.role = 'customer'
              AND customers.is_guest = 0
              AND EXISTS (
                  SELECT 1
                  FROM chat_messages AS conversation
                  WHERE (conversation.sender_id = customers.id AND conversation.receiver_role = 'staff')
                     OR (conversation.receiver_id = customers.id AND conversation.receiver_role = 'customer')
              )
            ORDER BY unread_count DESC, last_created_at DESC, customers.id DESC
            SQL;

        $conversations = $this->db->query($sql)->getResultArray();
        foreach ($conversations as &$conversation) {
            $conversation['last_message'] = $this->decodeMessage((string) $conversation['last_message']);
            $conversation['unread_count'] = (int) $conversation['unread_count'];
        }
        unset($conversation);

        return $conversations;
    }

    public function getCustomersWithoutConversations(int $limit = 50): array
    {
        $sql = <<<'SQL'
            SELECT customers.id, customers.full_name
            FROM users AS customers
            WHERE customers.role = 'customer'
              AND customers.status = 'active'
              AND customers.is_guest = 0
              AND NOT EXISTS (
                  SELECT 1
                  FROM chat_messages AS conversation
                  WHERE (conversation.sender_id = customers.id AND conversation.receiver_role = 'staff')
                     OR (conversation.receiver_id = customers.id AND conversation.receiver_role = 'customer')
              )
            ORDER BY customers.full_name ASC, customers.id ASC
            LIMIT ?
            SQL;

        return $this->db->query($sql, [max(1, min(100, $limit))])->getResultArray();
    }

    public function getCustomerConversations(int $customerId): array
    {
        $sql = <<<'SQL'
            SELECT conversations.booking_id,
                   latest.message AS last_message,
                   latest.created_at AS last_created_at,
                   (SELECT COUNT(*)
                    FROM chat_messages AS unread
                   WHERE unread.receiver_id = ?
                     AND unread.receiver_role = 'customer'
                      AND unread.is_read = 0
                      AND unread.booking_id <=> conversations.booking_id) AS unread_count
            FROM (
                SELECT booking_id, MAX(id) AS last_id
                FROM chat_messages
                WHERE (sender_id = ? AND receiver_role = 'staff')
                   OR (receiver_id = ? AND receiver_role = 'customer')
                GROUP BY booking_id
            ) AS conversations
            JOIN chat_messages AS latest ON latest.id = conversations.last_id
            ORDER BY conversations.last_id DESC
            SQL;

        $items = $this->db->query($sql, [$customerId, $customerId, $customerId])->getResultArray();
        foreach ($items as &$item) {
            $item['last_message'] = $this->decodeMessage((string) $item['last_message']);
            $item['unread_count'] = (int) $item['unread_count'];
        }
        unset($item);

        return $items;
    }

    public function findCustomer(int $customerId): ?array
    {
        $customer = $this->userModel
            ->where('role', 'customer')
            ->where('status', 'active')
            ->where('is_guest', 0)
            ->find($customerId);

        return $customer ?: null;
    }

    public function customerOwnsBooking(int $bookingId, int $customerId): bool
    {
        return $this->db->table('bookings')
            ->where('id', $bookingId)
            ->where('customer_id', $customerId)
            ->countAllResults() === 1;
    }

    private function primaryStaff(): ?array
    {
        $staff = $this->userModel->where('role', 'staff')->where('status', 'active')->first();
        if ($staff) {
            return $staff;
        }

        return $this->userModel->where('role', 'admin')->where('status', 'active')->first();
    }

    private function decodeMessages(array $messages): array
    {
        foreach ($messages as &$message) {
            $message['message'] = $this->decodeMessage((string) $message['message']);
        }
        unset($message);

        return $messages;
    }

    private function decodeMessage(string $message): string
    {
        return htmlspecialchars_decode($message, ENT_QUOTES | ENT_SUBSTITUTE);
    }
}

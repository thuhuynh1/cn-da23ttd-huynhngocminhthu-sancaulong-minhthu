<?php

namespace App\Controllers;

use App\Models\ChatModel;

class ChatController extends BaseController
{
    protected ChatModel $chatModel;

    public function __construct()
    {
        $this->chatModel = new ChatModel();
    }

    public function customerIndex()
    {
        $redirect = $this->requireRole('customer');
        if ($redirect !== null) {
            return $redirect;
        }

        return view('chat/customer_index', [
            'conversations' => $this->chatModel->getCustomerConversations((int) $this->currentUser['id']),
            'currentUser' => $this->currentUser,
            'config' => $this->siteConfig(),
            'chatBookingId' => 0,
            'chatOpenOnLoad' => false,
        ]);
    }

    public function customerConversation(int $bookingId)
    {
        $redirect = $this->requireRole('customer');
        if ($redirect !== null) {
            return $redirect;
        }

        if ($bookingId > 0 && ! $this->chatModel->customerOwnsBooking(
            $bookingId,
            (int) $this->currentUser['id']
        )) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Cuộc trò chuyện không tồn tại.');
        }

        return view('chat/customer_conversation', [
            'currentUser' => $this->currentUser,
            'config' => $this->siteConfig(),
            'chatBookingId' => $bookingId,
            'chatOpenOnLoad' => true,
            'chatInitialMessages' => $this->chatModel->getMessagesForCustomer(
                (int) $this->currentUser['id'],
                $bookingId > 0 ? $bookingId : null,
                null,
                50,
                true
            ),
        ]);
    }

    public function customerSend()
    {
        $redirect = $this->requireRole('customer');
        if ($redirect !== null) {
            return $redirect;
        }

        $message = $this->request->getPost('message');
        $bookingId = $this->postBookingId();
        if ($bookingId === false) {
            return $this->jsonError('Đơn đặt sân không hợp lệ.');
        }
        if ($bookingId !== null && ! $this->chatModel->customerOwnsBooking(
            $bookingId,
            (int) $this->currentUser['id']
        )) {
            return $this->jsonError('Đơn đặt sân không thuộc tài khoản của bạn.', 403);
        }
        if (! $this->validMessage($message)) {
            return $this->jsonError('Tin nhắn phải có từ 1 đến 1000 ký tự.', 422);
        }

        $messageId = $this->chatModel->sendMessage(
            (int) $this->currentUser['id'],
            'staff',
            $message,
            $bookingId
        );

        return $this->jsonSuccess($messageId);
    }

    public function customerPoll()
    {
        $redirect = $this->requireRole('customer');
        if ($redirect !== null) {
            return $redirect;
        }

        $lastId = $this->queryInteger('last_id', 0);
        $bookingId = $this->queryInteger('booking_id', 0);
        if ($lastId === false || $bookingId === false) {
            return $this->jsonError('Tham số cuộc trò chuyện không hợp lệ.');
        }
        if ($bookingId > 0 && ! $this->chatModel->customerOwnsBooking(
            $bookingId,
            (int) $this->currentUser['id']
        )) {
            return $this->jsonError('Cuộc trò chuyện không tồn tại.', 403);
        }

        $userId = (int) $this->currentUser['id'];
        $this->chatModel->markRead($userId);
        $messages = $this->chatModel->getMessagesForCustomer(
            $userId,
            $bookingId > 0 ? $bookingId : null,
            $lastId,
            50,
            true
        );

        return $this->pollResponse($messages, $userId);
    }

    public function adminIndex()
    {
        $redirect = $this->requireRole('staff', 'admin');
        if ($redirect !== null) {
            return $redirect;
        }

        return view('chat/admin_index', [
            'conversations' => $this->chatModel->getConversations(),
            'newCustomers' => $this->chatModel->getCustomersWithoutConversations(),
            'currentUser' => $this->currentUser,
            'config' => $this->siteConfig(),
        ]);
    }

    public function adminConversation(int $customerId)
    {
        $redirect = $this->requireRole('staff', 'admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $customer = $this->chatModel->findCustomer($customerId);
        if ($customer === null) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Khách hàng không tồn tại.');
        }

        $threads = $this->chatModel->getCustomerConversations($customerId);
        $requestedBookingId = $this->queryInteger('booking_id', 0);
        $bookingIds = array_map(
            static fn (array $thread): int => (int) ($thread['booking_id'] ?? 0),
            $threads
        );
        $hasRequestedBooking = $this->request->getGet('booking_id') !== null;
        $bookingId = $requestedBookingId === 0 && $hasRequestedBooking
            ? 0
            : ($requestedBookingId !== false && in_array($requestedBookingId, $bookingIds, true)
                ? $requestedBookingId
                : (int) ($threads[0]['booking_id'] ?? 0));
        $this->chatModel->markConversationRead($customerId, $bookingId > 0 ? $bookingId : null, true);

        return view('chat/admin_conversation', [
            'customer' => $customer,
            'conversations' => $this->chatModel->getConversations(),
            'threads' => $threads,
            'chatBookingId' => $bookingId,
            'messages' => $this->chatModel->getMessagesForCustomer(
                $customerId,
                $bookingId > 0 ? $bookingId : null,
                null,
                50,
                true
            ),
            'currentUser' => $this->currentUser,
            'config' => $this->siteConfig(),
        ]);
    }

    public function adminSend()
    {
        $redirect = $this->requireRole('staff', 'admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $customerId = $this->postInteger('customer_id');
        $bookingId = $this->postBookingId();
        $message = $this->request->getPost('message');
        if ($customerId === false || $bookingId === false) {
            return $this->jsonError('Cuộc trò chuyện không hợp lệ.');
        }
        if ($this->chatModel->findCustomer($customerId) === null) {
            return $this->jsonError('Khách hàng không tồn tại.', 404);
        }
        if ($bookingId !== null && ! $this->chatModel->customerOwnsBooking($bookingId, $customerId)) {
            return $this->jsonError('Đơn đặt sân không thuộc khách hàng này.', 422);
        }
        if (! $this->validMessage($message)) {
            return $this->jsonError('Tin nhắn phải có từ 1 đến 1000 ký tự.', 422);
        }

        $messageId = $this->chatModel->sendMessage(
            (int) $this->currentUser['id'],
            'customer',
            $message,
            $bookingId,
            $customerId
        );

        return $this->jsonSuccess($messageId);
    }

    public function adminPoll()
    {
        $redirect = $this->requireRole('staff', 'admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $customerId = $this->queryInteger('customer_id', 0);
        $lastId = $this->queryInteger('last_id', 0);
        $bookingId = $this->queryInteger('booking_id', 0);
        if ($customerId === false || $customerId <= 0 || $lastId === false || $bookingId === false) {
            return $this->jsonError('Tham số cuộc trò chuyện không hợp lệ.');
        }
        if ($this->chatModel->findCustomer($customerId) === null) {
            return $this->jsonError('Khách hàng không tồn tại.', 404);
        }
        if ($bookingId > 0 && ! $this->chatModel->customerOwnsBooking($bookingId, $customerId)) {
            return $this->jsonError('Đơn đặt sân không thuộc khách hàng này.', 403);
        }

        $threadBookingId = $bookingId > 0 ? $bookingId : null;
        $this->chatModel->markConversationRead($customerId, $threadBookingId, true);
        $messages = $this->chatModel->getMessagesForCustomer($customerId, $threadBookingId, $lastId, 50, true);

        return $this->pollResponse($messages, (int) $this->currentUser['id']);
    }

    public function adminUnreadCount()
    {
        $redirect = $this->requireRole('staff', 'admin');
        if ($redirect !== null) {
            return $redirect;
        }

        return $this->response
            ->setHeader('Cache-Control', 'no-store, private')
            ->setJSON(['unread_count' => $this->chatModel->getUnreadCount((int) $this->currentUser['id'])]);
    }

    private function pollResponse(array $messages, int $viewerId)
    {
        $messages = array_map(static function (array $message) use ($viewerId): array {
            return [
                'id' => (int) $message['id'],
                'sender_id' => (int) $message['sender_id'],
                'sender_name' => (string) $message['sender_name'],
                'message' => (string) $message['message'],
                'created_at' => (string) $message['created_at'],
                'is_own' => (int) $message['sender_id'] === $viewerId,
            ];
        }, $messages);

        return $this->response
            ->setHeader('Cache-Control', 'no-store, private')
            ->setJSON([
                'messages' => $messages,
                'unread_count' => $this->chatModel->getUnreadCount($viewerId),
            ]);
    }

    private function jsonSuccess(int $messageId)
    {
        $message = $this->chatModel->find($messageId);

        return $this->response
            ->setHeader('Cache-Control', 'no-store, private')
            ->setJSON([
                'success' => true,
                'message_id' => $messageId,
                'created_at' => $message['created_at'] ?? date('Y-m-d H:i:s'),
                'csrf_hash' => csrf_hash(),
            ]);
    }

    private function jsonError(string $message, int $status = 400)
    {
        return $this->response
            ->setStatusCode($status)
            ->setHeader('Cache-Control', 'no-store, private')
            ->setJSON(['error' => $message, 'csrf_hash' => csrf_hash()]);
    }

    private function validMessage($message): bool
    {
        return is_string($message)
            && trim($message) !== ''
            && mb_strlen(trim($message), 'UTF-8') <= 1000;
    }

    private function postBookingId()
    {
        $value = $this->request->getPost('booking_id');
        if ($value === null || $value === '') {
            return null;
        }

        $bookingId = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($bookingId === false) {
            return false;
        }

        return $bookingId > 0 ? $bookingId : null;
    }

    private function postInteger(string $key)
    {
        $value = $this->request->getPost($key);
        $integer = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $integer === false ? false : $integer;
    }

    private function queryInteger(string $key, int $default)
    {
        $value = $this->request->getGet($key);
        if ($value === null || $value === '') {
            return $default;
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

        return $integer === false ? false : $integer;
    }
}

<?php

namespace App\Controllers;

use App\Services\NotificationService;

class Notifications extends BaseController
{
    protected NotificationService $notificationService;

    public function __construct()
    {
        $this->notificationService = new NotificationService();
    }

    public function unreadCount()
    {
        $redirect = $this->requireLogin();
        if ($redirect !== null) {
            return $redirect;
        }

        return $this->response
            ->setHeader('Cache-Control', 'no-store, private')
            ->setJSON(['count' => $this->notificationService->unreadCount((int) $this->currentUser['id'])]);
    }

    public function index()
    {
        $redirect = $this->requireLogin();
        if ($redirect !== null) {
            return $redirect;
        }

        $role = $this->currentUser['role'];
        if (! in_array($role, ['customer', 'staff', 'admin'], true)) {
            return $this->response->setStatusCode(403);
        }

        $page = max(1, (int) $this->request->getGet('page'));
        $result = $this->notificationService->page((int) $this->currentUser['id'], $page);
        $totalPages = max(1, (int) ceil($result['total'] / $result['limit']));
        $layout = $role === 'customer' ? 'layouts/layout_customer' : 'layouts/layout_admin';
        if (in_array($role, ['staff', 'admin'], true)) {
            $passwordResetService = new \App\Services\PasswordResetService();
            foreach ($result['items'] as &$notification) {
                $otpPresentation = $passwordResetService->notificationOtpPresentation($notification);
                if ($otpPresentation !== null) {
                    $notification['body'] = $otpPresentation['body'];
                    $notification['password_reset_otp'] = $otpPresentation;
                }
            }
            unset($notification);
        }

        return view('notifications/index', [
            'notifications' => $result['items'],
            'page' => $result['page'],
            'totalPages' => $totalPages,
            'layout' => $layout,
            'currentUser' => $this->currentUser,
            'config' => $this->siteConfig(),
        ]);
    }

    public function markRead(int $notificationId)
    {
        $redirect = $this->requireLogin();
        if ($redirect !== null) {
            return $redirect;
        }

        $notification = $this->notificationService->findForUser(
            (int) $this->currentUser['id'],
            $notificationId
        );
        if ($notification === null) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Thông báo không tồn tại.');
        }

        $this->notificationService->markRead((int) $this->currentUser['id'], $notificationId);
        $link = $this->notificationService->validateInternalLink($notification['link']);
        if ($link === null) {
            $link = $this->listingPath();
        }

        return redirect()->to(site_url(ltrim($link, '/')));
    }

    public function markAllRead()
    {
        $redirect = $this->requireLogin();
        if ($redirect !== null) {
            return $redirect;
        }

        $this->notificationService->markAllRead((int) $this->currentUser['id']);

        return redirect()->to(site_url($this->listingPath()));
    }

    private function listingPath(): string
    {
        return $this->currentUser['role'] === 'customer'
            ? 'customer/notifications'
            : 'admin/notifications';
    }
}

<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController - cha của mọi controller.
 * Cung cấp tiện ích dùng chung:
 *  - người dùng hiện tại (từ session)
 *  - kiểm tra đăng nhập / phân quyền theo vai trò
 *  - ghi nhật ký thao tác vào action_logs
 */
abstract class BaseController extends Controller
{
    /** Helper dùng chung: định dạng tiền VND, ngày giờ, form/CSRF. */
    protected $helpers = ['format', 'form', 'validation_ui'];

    /** @var array|null Người dùng hiện tại (đã đăng nhập) hoặc null. */
    protected $currentUser = null;

    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    /** @var \CodeIgniter\Session\Session */
    protected $session;

    /**
     * Khởi tạo controller. Tự nạp người dùng hiện tại từ session.
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);

        $this->db = \Config\Database::connect();
        $this->session = session();

        $userId = $this->session->get('user_id');
        if ($userId) {
            $userModel     = new \App\Models\UserModel();
            $this->currentUser = $userModel->find((int) $userId);
        }

        $notificationData = [
            'notificationUnreadCount' => 0,
            'notificationLatest' => [],
            'chatUnreadCount' => 0,
            'pendingBookingCount' => 0,
        ];
        $accountUser = $this->currentUser === null ? null : [
            'id' => (int) $this->currentUser['id'],
            'name' => (string) ($this->currentUser['full_name'] ?? ''),
            'email' => (string) ($this->currentUser['email'] ?? ''),
            'role' => (string) ($this->currentUser['role'] ?? ''),
        ];
        if ($this->currentUser && empty($this->currentUser['is_guest'])) {
            $notificationService = new \App\Services\NotificationService();
            $notificationData = [
                'notificationUnreadCount' => $notificationService->unreadCount((int) $this->currentUser['id']),
                'notificationLatest' => $notificationService->latest((int) $this->currentUser['id']),
                'chatUnreadCount' => (new \App\Models\ChatModel())->getUnreadCount((int) $this->currentUser['id']),
                'pendingBookingCount' => ($this->currentUser['role'] ?? '') === 'customer'
                    ? (new \App\Models\BookingModel())->pendingCountFor((int) $this->currentUser['id'])
                    : 0,
            ];
        }
        service('renderer')->setData($notificationData + ['accountUser' => $accountUser]);
    }

    /**
     * Bắt buộc đăng nhập. Trả về redirect nếu chưa, ngược lại trả về null.
     */
    protected function requireLogin()
    {
        if (! $this->currentUser) {
            return redirect()->to(site_url('auth/login'))
                ->with('error', 'Vui lòng đăng nhập để tiếp tục.');
        }

        return null;
    }

    /**
     * Bắt buộc thuộc một trong các vai trò. Trả về redirect nếu không, ngược lại null.
     */
    protected function requireRole(string ...$roles)
    {
        $redirect = $this->requireLogin();
        if ($redirect !== null) {
            return $redirect;
        }

        if (! in_array($this->currentUser['role'], $roles, true)) {
            return redirect()->to(site_url('/'))
                ->with('error', 'Bạn không có quyền truy cập trang này.');
        }

        return null;
    }

    /**
     * Ghi một dòng nhật ký thao tác vào bảng action_logs.
     */
    protected function logAction(string $action, ?string $entityType = null, ?int $entityId = null, string $description = ''): void
    {
        if (! $this->currentUser) {
            return;
        }

        (new \App\Models\ActionLogModel())->insert([
            'user_id'     => $this->currentUser['id'],
            'action'      => $action,
            'entity_type' => $entityType,
            'entity_id'   => $entityId,
            'description' => $description,
            'ip_address'  => null,
        ]);
    }

    protected function deleteDatabaseFailure(DatabaseException $exception, string $entityType, ?int $entityId, string $description)
    {
        $isForeignKeyFailure = (int) $exception->getCode() === 1451
            || str_contains($exception->getMessage(), '1451')
            || str_contains($exception->getMessage(), 'foreign key constraint fails');
        $message = $isForeignKeyFailure
            ? 'Dữ liệu đang được sử dụng nên không thể xóa.'
            : 'Không thể hoàn tất yêu cầu xóa do lỗi dữ liệu. Vui lòng thử lại.';

        $this->logAction(
            'DELETE_FAILED',
            $entityType,
            $entityId,
            $description . ' (mã lỗi cơ sở dữ liệu: ' . $exception->getCode() . ')'
        );

        return redirect()->back()->with('error', $message);
    }

    /**
     * Lấy cấu hình hệ thống (dùng cho header/footer chung của các layout).
     * Có giá trị mặc định để tránh lỗi nếu database trống.
     */
    protected function siteConfig(): array
    {
        $configs = (new \App\Models\SystemConfigModel())->allAsKeyed();

        foreach ([
            'business_name' => 'Sân Cầu Lông Minh Thu',
            'business_phone' => null,
            'business_address' => null,
            'business_email' => null,
            'open_time' => null,
            'close_time' => null,
            'hold_minutes' => null,
            'hold_minutes_advance' => '720',
            'advance_hours' => '24',
            'transfer_report_extend_minutes' => '720',
            'min_cancel_hours' => null,
            'deposit_percent' => null,
            'cancel_refund_full_hours' => null,
            'cancel_refund_partial_percent' => null,
            'bank_id' => '',
            'bank_account_no' => '',
            'bank_account_name' => '',
            'low_stock_threshold' => null,
        ] as $key => $default) {
            if (! isset($configs[$key]) || trim((string) $configs[$key]) === '') {
                $configs[$key] = site_config($key, $default);
            }
        }

        return $configs;
    }
}

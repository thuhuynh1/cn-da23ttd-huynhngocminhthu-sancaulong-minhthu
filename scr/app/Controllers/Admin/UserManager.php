<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\UserService;
use CodeIgniter\Database\Exceptions\DatabaseException;

/**
 * Admin\UserManager - Quản lý người dùng (danh sách, tạo, sửa, xóa, khóa)
 */
class UserManager extends BaseController
{
    protected $userModel;
    protected UserService $userService;
    protected $perPage = 10;

    public function __construct()
    {
        $this->userModel = new \App\Models\UserModel();
        $this->userService = new UserService();
    }

    /**
     * Danh sách người dùng với tìm kiếm & phân trang
     */
    public function index()
    {
        $redirect = $this->requireRole('staff', 'admin');
        if ($redirect !== null) {
            return $redirect;
        }
        $this->response->setHeader('Cache-Control', 'no-store');

        $search = $this->request->getGet('search') ?? '';
        $page = (int) ($this->request->getGet('page') ?? 1);

        // Build query
        $query = $this->userModel;
        if (!empty($search)) {
            $query = $query->groupStart()
                          ->like('full_name', $search)
                          ->orLike('email', $search)
                          ->orLike('phone', $search)
                          ->groupEnd();
        }

        $total = $query->countAllResults(false);
        $offset = ($page - 1) * $this->perPage;
        
        $users = $query->orderBy('id', 'DESC')
                       ->limit($this->perPage, $offset)
                       ->findAll();

        foreach ($users as &$user) {
            $user['deleteEligibility'] = $this->userService->deletionEligibility(
                (int) $user['id'],
                (int) $this->currentUser['id']
            );
            $user['bookingBlocked'] = ! empty($user['booking_blocked_until'])
                && $user['booking_blocked_until'] > \App\Libraries\AppClock::now()->format('Y-m-d H:i:s');
        }
        unset($user);

        $totalPages = ceil($total / $this->perPage);

        return view('admin/users/index', [
            'users'       => $users,
            'search'      => $search,
            'page'        => $page,
            'totalPages'  => $totalPages,
            'total'       => $total,
            'perPage'     => $this->perPage,
            'currentUser' => $this->currentUser,
            'configs'     => $this->siteConfig(),
        ]);
    }

    public function detail($id)
    {
        $redirect = $this->requireRole('staff', 'admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $user = $this->userModel->find((int) $id);
        if (! $user) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Người dùng không tồn tại.');
        }

        return view('admin/users/detail', [
            'user' => $user,
            'currentUser' => $this->currentUser,
            'bookingBlocked' => ! empty($user['booking_blocked_until'])
                && $user['booking_blocked_until'] > \App\Libraries\AppClock::now()->format('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Form tạo người dùng mới
     */
    public function create()
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        return view('admin/users/form', [
            'user'    => null,
            'roles'   => ['admin' => 'Admin', 'staff' => 'Nhân viên', 'customer' => 'Khách hàng'],
            'configs' => $this->siteConfig(),
        ]);
    }

    /**
     * Lưu người dùng mới
     */
    public function store()
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $data = $this->request->getPost(['full_name', 'email', 'phone', 'password', 'role', 'status']);

        $rules = [
            'full_name' => ['label' => 'Họ và tên', 'rules' => 'required|min_length[2]|max_length[150]'],
            'email'     => ['label' => 'Email', 'rules' => 'required|valid_email|is_unique[users.email]'],
            'phone'     => ['label' => 'Số điện thoại', 'rules' => 'required|regex_match[/^0\d{9}$/]|is_unique[users.phone]'],
            'password'  => ['label' => 'Mật khẩu', 'rules' => 'required|min_length[8]'],
            'role'      => ['label' => 'Vai trò', 'rules' => 'required|in_list[admin,staff,customer]'],
            'status'    => ['label' => 'Trạng thái', 'rules' => 'required|in_list[active,inactive]'],
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->userModel->insert([
            'full_name'     => $data['full_name'],
            'email'         => $data['email'],
            'phone'         => $data['phone'],
            'password_hash' => password_hash($data['password'], PASSWORD_BCRYPT),
            'role'          => $data['role'],
            'status'        => $data['status'],
        ]);

        $this->logAction('CREATE_USER', 'users', null, "Tạo tài khoản {$data['email']} - {$data['role']}");

        return redirect()->to(site_url('admin/users'))->with('success', 'Tạo tài khoản thành công!');
    }

    /**
     * Form sửa người dùng
     */
    public function edit($id)
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $user = $this->userModel->find((int) $id);
        if (!$user) {
            return redirect()->back()->with('error', 'Người dùng không tồn tại.');
        }

        return view('admin/users/form', [
            'user'    => $user,
            'roles'   => ['admin' => 'Admin', 'staff' => 'Nhân viên', 'customer' => 'Khách hàng'],
            'configs' => $this->siteConfig(),
        ]);
    }

    /**
     * Lưu sửa người dùng
     */
    public function update($id)
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $user = $this->userModel->find((int) $id);
        if (!$user) {
            return redirect()->back()->with('error', 'Người dùng không tồn tại.');
        }

        $data = $this->request->getPost(['full_name', 'phone', 'role', 'status']);

        $rules = [
            'full_name' => ['label' => 'Họ và tên', 'rules' => 'required|min_length[2]|max_length[150]'],
            'phone'     => ['label' => 'Số điện thoại', 'rules' => 'required|regex_match[/^0\d{9}$/]'],
            'role'      => ['label' => 'Vai trò', 'rules' => 'required|in_list[admin,staff,customer]'],
            'status'    => ['label' => 'Trạng thái', 'rules' => 'required|in_list[active,inactive]'],
        ];
        // Check phone unique (exclude current user)
        $exist = $this->userModel->where('phone', $data['phone'])
                                 ->where('id !=', $id)
                                 ->first();
        if ($exist) {
            return redirect()->back()->withInput()
                ->with('errors', ['phone' => 'Số điện thoại này đã được đăng ký.']);
        }

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        // Prevent admin from locking themselves
        if ((int) $this->currentUser['id'] === (int) $id && $data['status'] === 'inactive') {
            return redirect()->back()->with('error', 'Bạn không thể khóa chính mình!');
        }

        $this->userModel->update($id, $data);

        $this->logAction('UPDATE_USER', 'users', (int) $id, "Sửa tài khoản {$user['email']} - Vai trò: {$data['role']}, Trạng thái: {$data['status']}");

        return redirect()->to(site_url('admin/users'))->with('success', 'Cập nhật tài khoản thành công!');
    }

    public function unlockBooking($id)
    {
        $redirect = $this->requireRole('staff', 'admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $user = $this->userModel->find((int) $id);
        if (! $user) {
            return redirect()->back()->with('error', 'Người dùng không tồn tại.');
        }
        if ($user['role'] !== 'customer') {
            return redirect()->back()->with('error', 'Chỉ có thể mở khóa đặt sân cho tài khoản khách hàng.');
        }

        $this->userModel->update((int) $id, [
            'booking_blocked_until' => null,
            'booking_block_reason' => null,
        ]);
        $this->logAction('UNLOCK_BOOKING', 'users', (int) $id, 'Mở khóa đặt sân cho khách hàng ' . $user['full_name']);

        return redirect()->back()->with('success', 'Đã mở khóa đặt sân cho khách hàng.');
    }

    /**
     * Khóa/mở khóa tài khoản
     */
    public function toggleLock($id)
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $user = $this->userModel->find((int) $id);
        if (!$user) {
            return redirect()->back()->with('error', 'Người dùng không tồn tại.');
        }

        // Prevent admin from locking themselves
        if ((int) $this->currentUser['id'] === (int) $id) {
            return redirect()->back()->with('error', 'Bạn không thể khóa chính mình!');
        }

        $newStatus = $user['status'] === 'active' ? 'inactive' : 'active';
        $this->userModel->update($id, ['status' => $newStatus]);

        $action = $newStatus === 'active' ? 'Mở khóa' : 'Khóa';
        $this->logAction('TOGGLE_LOCK_USER', 'users', (int) $id, "$action tài khoản {$user['email']}");

        $message = $newStatus === 'active' ? 'Mở khóa thành công!' : 'Khóa tài khoản thành công!';
        return redirect()->back()->with('success', $message);
    }

    /**
     * Xóa người dùng
     */
    public function delete($id)
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $user = $this->userModel->find((int) $id);
        if (! $user) {
            return redirect()->to(site_url('admin/users'))->with('error', 'Người dùng không tồn tại.');
        }

        try {
            $eligibility = $this->userService->deleteIfEligible(
                (int) $id,
                (int) $this->currentUser['id']
            );
        } catch (DatabaseException $exception) {
            return $this->deleteDatabaseFailure(
                $exception,
                'users',
                (int) $id,
                "Lỗi khi xóa tài khoản {$user['email']}"
            );
        }

        if (! $eligibility['can_delete']) {
            $this->logAction('DELETE_USER_BLOCKED', 'users', (int) $id, $eligibility['reason']);
            return redirect()->to(site_url('admin/users'))->with('error', $eligibility['reason']);
        }

        $this->logAction('DELETE_USER', 'users', (int) $id, "Xóa tài khoản {$user['email']}");

        return redirect()->to(site_url('admin/users'))->with('success', 'Xóa tài khoản thành công!');
    }
}

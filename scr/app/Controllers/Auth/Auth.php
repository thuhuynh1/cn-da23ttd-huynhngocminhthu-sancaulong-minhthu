<?php

namespace App\Controllers\Auth;

use App\Controllers\BaseController;

/**
 * Auth - Quản lý tài khoản & phân quyền.
 * - Đăng ký khách hàng
 * - Đăng nhập (email/SĐT)
 * - Đăng xuất
 * - Quên mật khẩu (mã OTP một lần)
 * - Đổi mật khẩu
 */
class Auth extends BaseController
{
    protected $userModel;
    protected $loginAttemptModel;
    protected \App\Services\PasswordResetService $passwordResetService;

    public function __construct()
    {
        $this->userModel           = new \App\Models\UserModel();
        $this->loginAttemptModel   = new \App\Models\LoginAttemptModel();
        $this->passwordResetService = new \App\Services\PasswordResetService();
    }

    /**
     * Trang đăng ký khách hàng.
     */
    public function signup()
    {
        if ($this->currentUser) {
            return redirect()->to($this->currentUser['role'] === 'customer'
                ? site_url('/')
                : site_url('admin/dashboard'));
        }

        return view('auth/signup', [
            'currentUser' => $this->currentUser,
            'config'      => $this->siteConfig(),
        ]);
    }

    /**
     * Xử lý đăng ký (POST).
     */
    public function attemptSignup()
    {
        $data = $this->request->getPost(['full_name', 'email', 'phone', 'password', 'pass_confirm']);

        if (! $this->validate('signup')) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        // Tạo tài khoản (vai trò customer mặc định)
        $this->userModel->insert([
            'full_name'     => $data['full_name'],
            'email'         => $data['email'],
            'phone'         => $data['phone'],
            'password_hash' => password_hash($data['password'], PASSWORD_BCRYPT),
            'role'          => 'customer',
            'status'        => 'active',
        ]);

        $this->logAction('SIGNUP', 'users', null, "Khách hàng {$data['email']} đăng ký tài khoản");

        return redirect()->to(site_url('auth/login'))
                        ->with('success', 'Đăng ký thành công! Vui lòng đăng nhập.');
    }

    /**
     * Trang đăng nhập.
     */
    public function login()
    {
        if ($this->currentUser) {
            return redirect()->to($this->currentUser['role'] === 'customer'
                ? site_url('/')
                : site_url('admin/dashboard'));
        }

        return view('auth/login', [
            'currentUser' => $this->currentUser,
            'config'      => $this->siteConfig(),
            'redirect'    => (string) $this->request->getGet('redirect'),
        ]);
    }

    /**
     * Xử lý đăng nhập (POST).
     */
    public function attemptLogin()
    {
        $email    = (string) $this->request->getPost('email');
        $password = (string) $this->request->getPost('password');
        $ip       = $this->request->getIPAddress();

        if (! $this->validate('login')) {
            $errors = $this->validator->getErrors();
            return redirect()->back()->withInput()
                            ->with('errors', $errors);
        }

        // Kiểm tra khóa brute force
        if ($this->loginAttemptModel->isLocked($email, $ip)) {
            return redirect()->back()
                            ->with('error', 'Quá nhiều lần đăng nhập sai. Vui lòng thử lại sau 15 phút.');
        }

        // Tìm người dùng (email hoặc SĐT)
        $user = $this->userModel->where('email', $email)
                                ->orWhere('phone', $email)
                                ->first();

        if (! $user || ! empty($user['is_guest']) || ! password_verify($password, $user['password_hash'])) {
            $this->loginAttemptModel->recordFailedAttempt($email, $ip);
            $this->logAction('LOGIN_FAILED', 'users', null, "Đăng nhập thất bại: $email");

            return redirect()->back()
                            ->withInput()
                            ->with('error', 'Email/SĐT hoặc mật khẩu không đúng.');
        }

        if ($user['status'] !== 'active') {
            return redirect()->back()
                            ->with('error', 'Tài khoản đã bị khóa. Vui lòng liên hệ quản trị.');
        }

        // Đăng nhập thành công: reset session ID (bảo mật), xóa brute force, ghi session
        session_regenerate_id(true);
        $this->loginAttemptModel->clearAttempts($email, $ip);

        $this->session->set([
            'user_id' => $user['id'],
            'role'    => $user['role'],
            'name'    => $user['full_name'],
        ]);

        $this->logAction('LOGIN', 'users', (int) $user['id'], 'Đăng nhập thành công');

        // Chuyển hướng theo vai trò
        $to = match ($user['role']) {
            'customer' => '/',
            'admin', 'staff' => 'admin/dashboard',
            default => '/',
        };

        $redirectPath = (string) ($this->request->getPost('redirect') ?: $this->request->getGet('redirect'));
        $redirectUrl = $user['role'] === 'customer'
            ? $this->safeInternalRedirect($redirectPath)
            : null;

        return redirect()->to($redirectUrl ?? site_url($to))
                        ->with('success', 'Đăng nhập thành công. Xin chào ' . $user['full_name'] . '!');
    }

    private function safeInternalRedirect(string $redirectPath): ?string
    {
        if ($redirectPath === ''
            || ! str_starts_with($redirectPath, '/')
            || str_starts_with($redirectPath, '//')
            || str_contains($redirectPath, '\\')
            || preg_match('/[\x00-\x20\x7f]/', $redirectPath) === 1) {
            return null;
        }

        $parts = parse_url($redirectPath);
        if ($parts === false
            || isset($parts['scheme'])
            || isset($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])
            || ! isset($parts['path'])
            || ! str_starts_with($parts['path'], '/')) {
            return null;
        }

        $url = site_url(ltrim($parts['path'], '/'));
        if (isset($parts['query'])) {
            $url .= '?' . $parts['query'];
        }
        if (isset($parts['fragment'])) {
            $url .= '#' . $parts['fragment'];
        }

        return $url;
    }

    /**
     * Đăng xuất.
     */
    public function logoutRedirect()
    {
        return redirect()->to(site_url('auth/login'));
    }

    public function logout()
    {
        $this->logAction('LOGOUT', null, null, 'Đăng xuất');
        $this->session->destroy();

        return redirect()->to(site_url('/'))
                        ->with('success', 'Bạn đã đăng xuất.');
    }

    /**
     * Quên mật khẩu - hiển thị form.
     */
    public function forgotPassword()
    {
        return view('auth/forgot_password', [
            'currentUser' => $this->currentUser,
            'config'      => $this->siteConfig(),
        ]);
    }

    /**
     * Ghi nhận yêu cầu cấp mã đặt lại mật khẩu.
     */
    public function attemptForgotPassword()
    {
        $identifier = (string) $this->request->getPost('account');
        $email = $this->passwordResetService->requestOtp($identifier);
        session()->remove('password_reset_session');
        session()->set('forgot_email', $email ?? trim($identifier));

        $message = 'Yêu cầu đã được ghi nhận. Vui lòng liên hệ nhân viên qua '
            . (string) site_config('business_phone', '')
            . ' để nhận mã xác minh.';

        return redirect()->to(site_url('auth/forgot/verify'))->with('success', $message);
    }

    /**
     * Form nhập mã xác minh.
     */
    public function forgotPasswordVerify()
    {
        $email = (string) session()->get('forgot_email');
        if ($email === '') {
            return redirect()->to(site_url('auth/forgot'));
        }

        return view('auth/forgot_verify', [
            'email'       => $email,
            'currentUser' => $this->currentUser,
            'config'      => $this->siteConfig(),
        ]);
    }

    /**
     * Kiểm tra mã xác minh.
     */
    public function attemptForgotPasswordVerify()
    {
        $email = (string) session()->get('forgot_email');
        if ($email === '') {
            return redirect()->to(site_url('auth/forgot'));
        }

        $result = $this->passwordResetService->verifyOtp(
            $email,
            (string) $this->request->getPost('otp')
        );

        if ($result['status'] === 'restart') {
            session()->remove('forgot_email');

            return redirect()->to(site_url('auth/forgot'))
                ->with('error', 'Mã không hợp lệ hoặc đã hết hạn, vui lòng yêu cầu lại');
        }

        if ($result['status'] !== 'verified') {
            return redirect()->to(site_url('auth/forgot/verify'))
                ->with('errors', ['otp' => 'Mã không hợp lệ hoặc đã hết hạn.']);
        }

        session()->remove('forgot_email');
        session()->set('password_reset_session', [
            'user_id' => $result['user_id'],
            'email' => $result['email'],
            'token_id' => $result['token_id'],
            'expires_at' => time() + 10 * 60,
        ]);

        return redirect()->to(site_url('auth/forgot/reset'));
    }

    /**
     * Form đặt mật khẩu mới sau khi xác minh mã.
     */
    public function forgotPasswordReset()
    {
        $resetSession = $this->validPasswordResetSession();
        if ($resetSession === null) {
            session()->remove('password_reset_session');

            return redirect()->to(site_url('auth/forgot'));
        }

        $this->setResetResponseHeaders();

        return view('auth/reset_password', [
            'currentUser' => $this->currentUser,
            'config'      => $this->siteConfig(),
        ]);
    }

    public function attemptForgotPasswordReset()
    {
        $resetSession = $this->validPasswordResetSession();
        if ($resetSession === null) {
            session()->remove('password_reset_session');

            return redirect()->to(site_url('auth/forgot'));
        }

        $this->setResetResponseHeaders();
        if (! $this->validate('reset_password')) {
            return redirect()->to(site_url('auth/forgot/reset'))
                ->with('errors', $this->validator->getErrors());
        }

        try {
            $this->passwordResetService->completeOtpReset(
                (int) $resetSession['user_id'],
                (int) $resetSession['token_id'],
                (string) $this->request->getPost('password')
            );
        } catch (\DomainException) {
            session()->remove('password_reset_session');

            return redirect()->to(site_url('auth/forgot'))
                ->with('error', 'Phiên đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.');
        }

        session()->remove('password_reset_session');
        $this->logAction(
            'RESET_PASSWORD',
            'users',
            (int) $resetSession['user_id'],
            'Đặt lại mật khẩu thành công'
        );

        return redirect()->to(site_url('auth/login'), 303)
            ->with('success', 'Đã đặt lại mật khẩu thành công');
    }

    private function validPasswordResetSession(): ?array
    {
        $resetSession = session()->get('password_reset_session');
        if (! is_array($resetSession)
            || (int) ($resetSession['user_id'] ?? 0) <= 0
            || (int) ($resetSession['token_id'] ?? 0) <= 0
            || (int) ($resetSession['expires_at'] ?? 0) <= time()) {
            return null;
        }

        return $resetSession;
    }

    private function setResetResponseHeaders(): void
    {
        $this->response
            ->setHeader('Cache-Control', 'no-store')
            ->setHeader('Referrer-Policy', 'no-referrer');
    }

    /**
     * Hồ sơ cá nhân - hiển thị.
     */
    public function profile()
    {
        $redirect = $this->requireLogin();
        if ($redirect !== null) {
            return $redirect;
        }

        return view('auth/profile', [
            'user'        => $this->currentUser,
            'currentUser' => $this->currentUser,
            'config'      => $this->siteConfig(),
        ]);
    }

    /**
     * Hồ sơ cá nhân - sửa họ tên & SĐT.
     */
    public function updateProfile()
    {
        $redirect = $this->requireLogin();
        if ($redirect !== null) {
            return $redirect;
        }

        $data = $this->request->getPost(['full_name', 'phone']);

        $rules = [
            'full_name' => ['label' => 'Họ và tên', 'rules' => 'required|min_length[2]|max_length[150]'],
            'phone'     => ['label' => 'Số điện thoại', 'rules' => 'required|regex_match[/^0\d{9}$/]'],
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()
                            ->with('errors', $this->validator->getErrors());
        }

        // Kiểm tra SĐT duy nhất (ngoại trừ user hiện tại)
        $exist = $this->userModel->where('phone', $data['phone'])
                                 ->where('id !=', $this->currentUser['id'])
                                 ->first();
        if ($exist) {
            return redirect()->back()->withInput()
                            ->with('errors', ['phone' => 'Số điện thoại này đã được đăng ký.']);
        }

        $this->userModel->update($this->currentUser['id'], $data);

        $this->logAction('UPDATE_PROFILE', 'users', (int) $this->currentUser['id'], 'Cập nhật hồ sơ cá nhân');

        return redirect()->back()->with('success', 'Hồ sơ đã được cập nhật.');
    }

    /**
     * Đổi mật khẩu.
     */
    public function changePassword()
    {
        $redirect = $this->requireLogin();
        if ($redirect !== null) {
            return $redirect;
        }

        $data = $this->request->getPost(['old_password', 'password', 'pass_confirm']);

        if (! $this->validate('change_password')) {
            return redirect()->back()->withInput()
                            ->with('errors', $this->validator->getErrors());
        }

        // Kiểm tra mật khẩu cũ
        if (! password_verify($data['old_password'], $this->currentUser['password_hash'])) {
            return redirect()->back()->with('error', 'Mật khẩu cũ không đúng.');
        }

        // Cập nhật mật khẩu mới
        $this->userModel->update($this->currentUser['id'], [
            'password_hash' => password_hash($data['password'], PASSWORD_BCRYPT),
        ]);

        $this->logAction('CHANGE_PASSWORD', 'users', (int) $this->currentUser['id'], 'Đổi mật khẩu');

        return redirect()->back()->with('success', 'Mật khẩu đã được thay đổi.');
    }

}

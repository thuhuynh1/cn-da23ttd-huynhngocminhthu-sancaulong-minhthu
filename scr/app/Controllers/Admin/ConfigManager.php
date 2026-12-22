<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

/**
 * Admin/ConfigManager - Quản lý cấu hình hệ thống
 * - Danh sách 11 cấu hình (giờ mở/đóng, liên hệ, múi giờ...)
 * - Chỉnh sửa từng cấu hình (admin-only)
 * - Lịch sử thay đổi được ghi vào action_logs
 */
class ConfigManager extends BaseController
{
    protected $configModel;

    public function __construct()
    {
        $this->configModel = new \App\Models\SystemConfigModel();
    }

    /**
     * Danh sách cấu hình hệ thống (form)
     */
    public function index()
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $configs = $this->siteConfig();
        $bankOptions = [
            '970436' => 'Vietcombank',
            '970415' => 'VietinBank',
            '970418' => 'BIDV',
            '970405' => 'Agribank',
            '970407' => 'Techcombank',
            '970422' => 'MB Bank',
            '970416' => 'ACB',
            '970432' => 'VPBank',
            '970403' => 'Sacombank',
            '970423' => 'TPBank',
            '970437' => 'HDBank',
            '970441' => 'VIB',
            '970443' => 'SHB',
            '970448' => 'OCB',
            '970426' => 'MSB',
            '970440' => 'SeABank',
            '970431' => 'Eximbank',
        ];

        return view('admin/config/index', [
            'configs'      => $configs,
            'bankOptions'  => $bankOptions,
            'currentUser'  => $this->currentUser,
            'siteConfigs'  => $this->siteConfig(),
        ]);
    }

    /** Cập nhật các cấu hình đã thay đổi bằng một lần gửi biểu mẫu. */
    public function update()
    {
        $redirect = $this->requireRole('admin');
        if ($redirect !== null) {
            return $redirect;
        }

        $values = $this->request->getPost('config');
        if (! is_array($values)) {
            return redirect()->back()->with('error', 'Dữ liệu cấu hình không hợp lệ.');
        }
        $current = $this->configModel->allAsKeyed();

        $allowed = [
            'business_name', 'business_address', 'business_phone', 'business_email',
            'open_time', 'close_time', 'hold_minutes', 'hold_minutes_advance',
            'advance_hours', 'transfer_report_extend_minutes', 'min_cancel_hours',
            'deposit_percent', 'cancel_refund_full_hours', 'cancel_refund_partial_percent',
            'free_cancel_quota',
            'bank_id', 'bank_id_custom', 'bank_account_no', 'bank_account_name', 'low_stock_threshold',
            'notify_email_enabled', 'notify_email_max_per_hour',
            'max_future_slots_per_customer', 'cancel_block_threshold', 'cancel_block_days',
            'burst_slots_threshold',
        ];
        $values = array_intersect_key($values, array_flip($allowed));
        if (($values['bank_id'] ?? null) === 'other') {
            $values['bank_id'] = $values['bank_id_custom'] ?? '';
        }
        unset($values['bank_id_custom']);
        if ($this->request->getPost('clear_bank_account') === '1') {
            $values['bank_id'] = '';
            $values['bank_account_no'] = '';
            $values['bank_account_name'] = '';
        } else {
            foreach (['bank_id', 'bank_account_no', 'bank_account_name'] as $key) {
                if (($values[$key] ?? null) === '' && trim((string) ($current[$key] ?? '')) !== '') {
                    unset($values[$key]);
                }
            }
        }
        if ($values === []) {
            return redirect()->back()->with('error', 'Không có mục cấu hình hợp lệ để lưu.');
        }
        $errors = [];
        $integerRanges = [
            'max_future_slots_per_customer' => [1, 100],
            'cancel_block_threshold' => [1, 100],
            'cancel_block_days' => [1, 365],
            'burst_slots_threshold' => [1, 100],
            'free_cancel_quota' => [0, 100],

        ];
        foreach ($values as $key => $value) {
            if (! is_string($value)) {
                $errors[$key] = 'Giá trị không hợp lệ.';
                continue;
            }
            $values[$key] = $value = trim($value);
            if ($key === 'notify_email_enabled') {
                if (! in_array($value, ['0', '1'], true)) {
                    $errors[$key] = 'Vui lòng chọn bật hoặc tắt.';
                }
            } elseif ($key === 'notify_email_max_per_hour') {
                if (! preg_match('/^\d+$/', $value) || (int) $value > 500) {
                    $errors[$key] = 'Phải là số nguyên từ 0 đến 500.';
                }
            } elseif ($key === 'hold_minutes') {
                if (! preg_match('/^\d+$/', $value) || (int) $value < 1) {
                    $errors[$key] = 'Phải là số nguyên lớn hơn hoặc bằng 1.';
                }
            } elseif (isset($integerRanges[$key])) {
                [$minimum, $maximum] = $integerRanges[$key];
                if (! preg_match('/^\d+$/', $value) || (int) $value < $minimum || (int) $value > $maximum) {
                    $errors[$key] = 'Phải là số nguyên từ ' . $minimum . ' đến ' . $maximum . '.';
                }
            } elseif (in_array($key, ['hold_minutes_advance', 'advance_hours', 'transfer_report_extend_minutes'], true)) {
                if (! preg_match('/^\d+$/', $value) || (int) $value < 5 || (int) $value > 4320) {
                    $errors[$key] = 'Phải là số nguyên từ 5 đến 4320.';
                }
            } elseif (in_array($key, ['min_cancel_hours', 'deposit_percent', 'cancel_refund_full_hours', 'cancel_refund_partial_percent', 'low_stock_threshold'], true)) {
                $max = in_array($key, ['cancel_refund_partial_percent', 'deposit_percent'], true) ? 100 : PHP_INT_MAX;
                if (! preg_match('/^\d+$/', $value) || (int) $value > $max) {
                    $errors[$key] = $max === 100 ? 'Phải là số nguyên từ 0 đến 100.' : 'Phải là số nguyên không âm.';
                }
            } elseif (in_array($key, ['open_time', 'close_time'], true) && ! preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $value)) {
                $errors[$key] = 'Vui lòng nhập giờ hợp lệ.';
            } elseif (in_array($key, ['business_name', 'business_address', 'business_phone', 'business_email'], true) && ($value === '' || strlen($value) > 255)) {
                $errors[$key] = 'Trường này không được để trống và tối đa 255 ký tự.';
            } elseif (in_array($key, ['bank_account_no', 'bank_account_name'], true) && strlen($value) > 255) {
                $errors[$key] = 'Trường này không được vượt quá 255 ký tự.';
            }
        }
        if (isset($values['business_email']) && filter_var($values['business_email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['business_email'] = 'Email không hợp lệ.';
        }
        if (isset($values['business_phone']) && ! preg_match('/^[0-9+(). -]{7,25}$/', $values['business_phone'])) {
            $errors['business_phone'] = 'Số điện thoại không hợp lệ.';
        }
        if (isset($values['bank_id']) && $values['bank_id'] !== '' && (! is_string($values['bank_id']) || preg_match('/^\d{6}$/', $values['bank_id']) !== 1)) {
            $errors['bank_id'] = 'Mã ngân hàng phải gồm 6 chữ số.';
        }
        if (isset($values['bank_account_no']) && $values['bank_account_no'] !== '' && (! is_string($values['bank_account_no']) || preg_match('/^\d{6,19}$/', $values['bank_account_no']) !== 1)) {
            $errors['bank_account_no'] = 'Số tài khoản phải gồm 6 đến 19 chữ số.';
        }
        if (isset($values['bank_account_name']) && $values['bank_account_name'] !== '' && is_string($values['bank_account_name'])) {
            try {
                $values['bank_account_name'] = normalize_bank_account_name($values['bank_account_name']);
                if ($values['bank_account_name'] === '' && $this->request->getPost('clear_bank_account') !== '1') {
                    $errors['bank_account_name'] = 'Tên chủ tài khoản phải có ký tự hợp lệ.';
                }
            } catch (\DomainException $exception) {
                $errors['bank_account_name'] = $exception->getMessage();
            }
        }
        $bankChanged = false;
        foreach (['bank_id', 'bank_account_no'] as $key) {
            if (isset($values[$key]) && $values[$key] !== (string) ($current[$key] ?? '')) {
                $bankChanged = true;
            }
        }
        if ($bankChanged && $this->request->getPost('confirm_bank_account') !== '1') {
            $errors['confirm_bank_account'] = 'Vui lòng xác nhận đây là tài khoản của cơ sở.';
        }
        $effectiveBankId = (string) ($values['bank_id'] ?? $current['bank_id'] ?? '');
        $effectiveAccount = (string) ($values['bank_account_no'] ?? $current['bank_account_no'] ?? '');
        if ($bankChanged
            && $effectiveBankId !== ''
            && $effectiveAccount !== ''
            && (new \App\Services\PaymentService())->isBlockedBankAccount($effectiveBankId, $effectiveAccount)) {
            $errors['bank_account_no'] = 'Tài khoản này không được phép dùng để nhận chuyển khoản.';
        }

        $open = $values['open_time'] ?? ($current['open_time'] ?? '');
        $close = $values['close_time'] ?? ($current['close_time'] ?? '');
        if ($open !== '' && $close !== '' && $open >= $close) {
            $errors['close_time'] = 'Giờ đóng cửa phải sau giờ mở cửa.';
        }
        if ($errors !== []) {
            $oldPost = $this->request->getPost();
            if (is_array($oldPost)) {
                unset($oldPost['bank_account_no']);
                if (isset($oldPost['config']) && is_array($oldPost['config'])) {
                    unset($oldPost['config']['bank_account_no']);
                }
            }
            $this->session->setFlashdata('_ci_old_input', [
                'get' => $this->request->getGet(),
                'post' => $oldPost,
            ]);
            return redirect()->back()->with('errors', $errors);
        }

        $changed = $this->configModel->updateChangedValues($values);
        foreach ($changed as $key => $change) {
            $description = in_array($key, ['bank_id', 'bank_account_no', 'bank_account_name'], true)
                ? 'cập nhật thông tin thanh toán'
                : "Cập nhật {$key}: '{$change['old']}' → '{$change['new']}'";
            $this->logAction('UPDATE_CONFIG', 'system_configs', null, $description);
        }

        return redirect()->to(site_url('admin/config'))->with('success', 'Đã lưu các cấu hình thay đổi.');
    }

}

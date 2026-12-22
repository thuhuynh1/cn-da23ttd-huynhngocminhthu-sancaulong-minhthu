<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;
use CodeIgniter\Validation\StrictRules\CreditCardRules;
use CodeIgniter\Validation\StrictRules\FileRules;
use CodeIgniter\Validation\StrictRules\FormatRules;
use CodeIgniter\Validation\StrictRules\Rules;

class Validation extends BaseConfig
{
    // --------------------------------------------------------------------
    // Setup
    // --------------------------------------------------------------------

    /**
     * Stores the classes that contain the
     * rules that are available.
     *
     * @var list<string>
     */
    public array $ruleSets = [
        Rules::class,
        FormatRules::class,
        FileRules::class,
        CreditCardRules::class,
    ];

    /**
     * Specifies the views that are used to display the
     * errors.
     *
     * @var array<string, string>
     */
    public array $templates = [
        'list'   => 'CodeIgniter\Validation\Views\list',
        'single' => 'CodeIgniter\Validation\Views\single',
    ];

    // --------------------------------------------------------------------
    // Custom rules cho auth
    public array $signup = [
        'full_name'   => ['label' => 'Họ và tên', 'rules' => 'required|string|min_length[2]|max_length[150]'],
        'email'       => [
            'label' => 'Email',
            'rules' => 'required|valid_email|is_unique[users.email]',
            'errors' => ['is_unique' => 'Email này đã được đăng ký.'],
        ],
        'phone'       => [
            'label' => 'Số điện thoại',
            'rules' => 'required|regex_match[/^0\d{9}$/]|is_unique[users.phone]',
            'errors' => ['is_unique' => 'Số điện thoại này đã được đăng ký.'],
        ],
        'password'    => [
            'label' => 'Mật khẩu',
            'rules' => 'required|min_length[8]|max_length[255]',
            'errors' => ['min_length' => 'Mật khẩu phải có ít nhất 8 ký tự.'],
        ],
        'pass_confirm'=> [
            'label' => 'Nhập lại mật khẩu',
            'rules' => 'required|matches[password]',
            'errors' => ['matches' => 'Mật khẩu nhập lại không khớp.'],
        ],
    ];

    public array $login = [
        'email'    => ['label' => 'Email hoặc số điện thoại', 'rules' => 'required'],
        'password' => ['label' => 'Mật khẩu', 'rules' => 'required'],
    ];

    public array $change_password = [
        'old_password' => ['label' => 'Mật khẩu cũ', 'rules' => 'required|min_length[8]'],
        'password'     => [
            'label' => 'Mật khẩu mới',
            'rules' => 'required|min_length[8]|differs[old_password]',
            'errors' => ['min_length' => 'Mật khẩu phải có ít nhất 8 ký tự.'],
        ],
        'pass_confirm' => [
            'label' => 'Nhập lại mật khẩu mới',
            'rules' => 'required|matches[password]',
            'errors' => ['matches' => 'Mật khẩu nhập lại không khớp.'],
        ],
    ];

    public array $reset_password = [
        'password'     => [
            'label' => 'Mật khẩu mới',
            'rules' => 'required|min_length[8]|max_length[255]',
            'errors' => [
                'required' => 'Vui lòng nhập mật khẩu mới.',
                'min_length' => 'Mật khẩu mới phải có ít nhất 8 ký tự.',
                'max_length' => 'Mật khẩu mới không được vượt quá 255 ký tự.',
            ],
        ],
        'pass_confirm' => [
            'label' => 'Nhập lại mật khẩu mới',
            'rules' => 'required|matches[password]',
            'errors' => [
                'required' => 'Vui lòng nhập lại mật khẩu mới.',
                'matches' => 'Mật khẩu nhập lại không khớp.',
            ],
        ],
    ];

    // Pesan lỗi tiếng Việt
    public array $messages = [
        'email' => [
            'required'      => 'Email không được để trống.',
            'valid_email'   => 'Email không hợp lệ.',
            'is_unique'     => 'Email này đã được đăng ký.',
        ],
        'phone' => [
            'required'      => 'Số điện thoại không được để trống.',
            'regex_match'   => 'Số điện thoại phải bắt đầu 0 và có 10 chữ số.',
            'is_unique'     => 'Số điện thoại này đã được đăng ký.',
        ],
        'password' => [
            'required'      => 'Mật khẩu không được để trống.',
            'min_length'    => 'Mật khẩu phải có ít nhất 8 ký tự.',
        ],
        'pass_confirm' => [
            'required'      => 'Vui lòng nhập lại mật khẩu.',
            'matches'       => 'Mật khẩu nhập lại không khớp.',
        ],
        'full_name' => [
            'required'      => 'Họ tên không được để trống.',
            'min_length'    => 'Họ tên tối thiểu 2 ký tự.',
        ],
        'old_password' => [
            'required'      => 'Mật khẩu cũ không được để trống.',
            'min_length'    => 'Mật khẩu tối thiểu 8 ký tự.',
        ],
    ];
}

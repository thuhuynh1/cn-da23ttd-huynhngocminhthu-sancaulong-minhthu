<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddEmptyBankConfigDefaults extends Migration
{
    public function up()
    {
        $this->db->table('system_configs')->ignore(true)->insertBatch([
            ['config_key' => 'bank_id', 'config_value' => '', 'description' => 'Mã BIN ngân hàng nhận chuyển khoản, cần admin cấu hình'],
            ['config_key' => 'bank_account_no', 'config_value' => '', 'description' => 'Số tài khoản nhận chuyển khoản, cần admin cấu hình'],
            ['config_key' => 'bank_account_name', 'config_value' => '', 'description' => 'Tên chủ tài khoản nhận chuyển khoản, cần admin cấu hình'],
        ]);
    }

    public function down()
    {
    }
}

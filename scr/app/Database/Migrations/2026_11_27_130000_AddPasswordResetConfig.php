<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPasswordResetConfig extends Migration
{
    public function up()
    {
        $exists = $this->db->table('system_configs')
            ->where('config_key', 'password_reset_minutes')
            ->countAllResults();

        if ($exists === 0) {
            $this->db->table('system_configs')->insert([
                'config_key' => 'password_reset_minutes',
                'config_value' => '30',
                'description' => 'Thời hạn liên kết đặt lại mật khẩu (phút)',
            ]);
        }
    }

    public function down()
    {
    }
}

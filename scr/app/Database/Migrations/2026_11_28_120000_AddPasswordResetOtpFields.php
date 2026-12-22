<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPasswordResetOtpFields extends Migration
{
    public function up()
    {
        $columns = [];

        if (! $this->db->fieldExists('otp_code', 'password_reset_tokens')) {
            $columns['otp_code'] = [
                'type' => 'VARCHAR',
                'constraint' => 64,
                'default' => '',
                'null' => false,
                'after' => 'token_hash',
            ];
        }

        if (! $this->db->fieldExists('attempt_count', 'password_reset_tokens')) {
            $columns['attempt_count'] = [
                'type' => 'TINYINT',
                'default' => 0,
                'null' => false,
                'after' => 'otp_code',
            ];
        }

        if ($columns !== []) {
            $this->forge->addColumn('password_reset_tokens', $columns);
        }
    }

    public function down()
    {
        $columns = [];
        if ($this->db->fieldExists('attempt_count', 'password_reset_tokens')) {
            $columns[] = 'attempt_count';
        }
        if ($this->db->fieldExists('otp_code', 'password_reset_tokens')) {
            $columns[] = 'otp_code';
        }

        if ($columns !== []) {
            $this->forge->dropColumn('password_reset_tokens', $columns);
        }
    }
}

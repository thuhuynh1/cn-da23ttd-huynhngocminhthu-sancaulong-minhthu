<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddNotifyEmailToUsers extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('notify_email', 'users')) {
            $this->forge->addColumn('users', [
                'notify_email' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 190,
                    'null'       => true,
                    'after'      => 'email',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('notify_email', 'users')) {
            $this->forge->dropColumn('users', 'notify_email');
        }
    }
}

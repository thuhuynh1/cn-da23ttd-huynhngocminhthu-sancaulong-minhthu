<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddEmailNotificationDelivery extends Migration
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

        if (! $this->db->fieldExists('email_notifications', 'users')) {
            $this->forge->addColumn('users', [
                'email_notifications' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 1,
                    'null'       => false,
                    'after'      => 'notify_email',
                ],
            ]);
        }

        if ($this->db->tableExists('notifications') && ! $this->db->fieldExists('mailed_at', 'notifications')) {
            $this->forge->addColumn('notifications', [
                'mailed_at' => [
                    'type'  => 'DATETIME',
                    'null'  => true,
                    'after' => 'read_at',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('mailed_at', 'notifications')) {
            $this->forge->dropColumn('notifications', 'mailed_at');
        }

        if ($this->db->fieldExists('email_notifications', 'users')) {
            $this->forge->dropColumn('users', 'email_notifications');
        }
    }
}

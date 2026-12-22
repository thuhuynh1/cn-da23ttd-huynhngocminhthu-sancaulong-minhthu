<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddNotificationEmailConfig extends Migration
{
    public function up()
    {
        foreach ([
            'notify_email_enabled' => [
                'value' => '0',
                'description' => 'Bật gửi email thông báo cho nhân viên và quản trị viên',
            ],
            'notify_email_max_per_hour' => [
                'value' => '20',
                'description' => 'Số email thông báo tối đa mỗi người nhận trong một giờ',
            ],
        ] as $key => $config) {
            $exists = $this->db->table('system_configs')
                ->where('config_key', $key)
                ->countAllResults();

            if ($exists === 0) {
                $this->db->table('system_configs')->insert([
                    'config_key' => $key,
                    'config_value' => $config['value'],
                    'description' => $config['description'],
                ]);
            }
        }

        if (! $this->db->tableExists('notification_email_log')) {
            $this->forge->addField([
                'id' => [
                    'type' => 'INT',
                    'constraint' => 10,
                    'unsigned' => true,
                    'auto_increment' => true,
                ],
                'user_id' => [
                    'type' => 'INT',
                    'constraint' => 10,
                    'unsigned' => true,
                ],
                'notification_id' => [
                    'type' => 'INT',
                    'constraint' => 10,
                    'unsigned' => true,
                    'null' => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['user_id', 'created_at']);
            $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('notification_email_log');
        }
    }

    public function down()
    {
        $this->forge->dropTable('notification_email_log', true);
        $this->db->table('system_configs')
            ->whereIn('config_key', ['notify_email_enabled', 'notify_email_max_per_hour'])
            ->delete();
    }
}

<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddOnlineBookingHoldPolicy extends Migration
{
    private array $defaults = [
        'max_future_slots_per_customer' => ['8', 'Số khung giờ tương lai tối đa mỗi khách'],
        'cancel_block_threshold' => ['5', 'Ngưỡng hủy đơn trong thời gian cấu hình trước khi khóa'],
        'cancel_block_days' => ['7', 'Số ngày khóa đặt sân sau khi vượt ngưỡng hủy'],
        'burst_slots_threshold' => ['5', 'Số ô đặt trong 10 phút để cảnh báo bất thường'],
    ];

    public function up()
    {
        foreach ([
            'booking_blocked_until' => ['type' => 'DATETIME', 'null' => true],
            'booking_block_reason' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ] as $field => $definition) {
            if (! $this->db->fieldExists($field, 'users')) {
                $this->forge->addColumn('users', [$field => $definition]);
            }
        }

        foreach ([
            'is_large_order' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'null' => false],
            'expired_at' => ['type' => 'DATETIME', 'null' => true],
        ] as $field => $definition) {
            if (! $this->db->fieldExists($field, 'bookings')) {
                $this->forge->addColumn('bookings', [$field => $definition]);
            }
        }

        foreach ([
            'hold_minutes' => ['30', '15'],
            'hold_minutes_advance' => ['720', '60'],
            'transfer_report_extend_minutes' => ['720', '60'],
        ] as $key => [$old, $new]) {
            $this->db->table('system_configs')
                ->where('config_key', $key)
                ->where('config_value', $old)
                ->update(['config_value' => $new]);
        }

        foreach ($this->defaults as $key => [$value, $description]) {
            $exists = $this->db->table('system_configs')
                ->where('config_key', $key)
                ->countAllResults();
            if ($exists === 0) {
                $this->db->table('system_configs')->insert([
                    'config_key' => $key,
                    'config_value' => $value,
                    'description' => $description,
                ]);
            }
        }

        if (! $this->db->tableExists('booking_abuse_alerts')) {
            $this->forge->addField([
                'customer_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'last_notified_at' => ['type' => 'DATETIME', 'null' => false],
            ]);
            $this->forge->addKey('customer_id', true);
            $this->forge->addForeignKey('customer_id', 'users', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('booking_abuse_alerts');
        }
    }

    public function down()
    {
        if ($this->db->tableExists('booking_abuse_alerts')) {
            $this->forge->dropTable('booking_abuse_alerts', true);
        }
        foreach (['expired_at', 'is_large_order'] as $field) {
            if ($this->db->fieldExists($field, 'bookings')) {
                $this->forge->dropColumn('bookings', $field);
            }
        }
        foreach (['booking_blocked_until', 'booking_block_reason'] as $field) {
            if ($this->db->fieldExists($field, 'users')) {
                $this->forge->dropColumn('users', $field);
            }
        }
    }
}

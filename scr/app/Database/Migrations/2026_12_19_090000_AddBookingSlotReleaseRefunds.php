<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddBookingSlotReleaseRefunds extends Migration
{
    public function up()
    {
        $this->db->query(
            "ALTER TABLE booking_slots
             MODIFY status ENUM('active','cancelled','expired','released') NOT NULL DEFAULT 'active'"
        );

        $this->forge->addColumn('booking_slots', [
            'released_at' => ['type' => 'DATETIME', 'null' => true],
            'released_by' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'release_percent' => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'null' => true],
            'retained_amount' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0, 'null' => false],
            'release_reason' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'released_due_to_venue_fault' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'null' => false],
        ]);
        $this->db->query(
            'ALTER TABLE booking_slots
             ADD CONSTRAINT fk_booking_slots_released_by
             FOREIGN KEY (released_by) REFERENCES users(id)
             ON DELETE SET NULL ON UPDATE CASCADE'
        );

        $this->forge->addColumn('cancellations', [
            'venue_fault' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'null' => false],
            'customer_cancelled' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'null' => false],
        ]);

        foreach ([
            'free_cancel_quota' => ['3', 'Số lần hủy hoặc trả ô được miễn giảm hoàn tiền trong 30 ngày'],
        ] as $key => [$value, $description]) {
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
    }

    public function down()
    {
        $this->db->query('ALTER TABLE booking_slots DROP FOREIGN KEY fk_booking_slots_released_by');
        $this->forge->dropColumn('booking_slots', [
            'released_due_to_venue_fault',
            'release_reason',
            'retained_amount',
            'release_percent',
            'released_by',
            'released_at',
        ]);
        $this->forge->dropColumn('cancellations', ['customer_cancelled', 'venue_fault']);
        $this->db->query(
            "UPDATE booking_slots SET status = 'cancelled' WHERE status = 'released'"
        );
        $this->db->query(
            "ALTER TABLE booking_slots
             MODIFY status ENUM('active','cancelled','expired') NOT NULL DEFAULT 'active'"
        );
    }
}

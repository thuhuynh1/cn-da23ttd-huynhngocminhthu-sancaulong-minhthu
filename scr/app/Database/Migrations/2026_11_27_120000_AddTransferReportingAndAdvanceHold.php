<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTransferReportingAndAdvanceHold extends Migration
{
    public function up()
    {
        $this->forge->addColumn('bookings', [
            'transfer_reported_at' => [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'hold_expires_at',
            ],
            'transfer_ref' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'null'       => true,
                'after'      => 'transfer_reported_at',
            ],
        ]);

        $this->db->table('system_configs')->ignore(true)->insertBatch([
            [
                'config_key'   => 'hold_minutes_advance',
                'config_value' => '720',
                'description'  => 'Số phút giữ chỗ cho đơn đặt trước xa',
            ],
            [
                'config_key'   => 'advance_hours',
                'config_value' => '24',
                'description'  => 'Ngưỡng giờ để xác định đơn đặt trước xa',
            ],
            [
                'config_key'   => 'transfer_report_extend_minutes',
                'config_value' => '720',
                'description'  => 'Số phút gia hạn khi khách báo đã chuyển khoản',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('bookings', ['transfer_reported_at', 'transfer_ref']);
    }
}

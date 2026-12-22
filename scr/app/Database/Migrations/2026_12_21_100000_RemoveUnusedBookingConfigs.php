<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RemoveUnusedBookingConfigs extends Migration
{
    public function up()
    {
        $this->db->table('system_configs')
            ->whereIn('config_key', [
                'max_unpaid_orders',
                'max_slots_per_order',
                'max_courts_per_slot',
                'max_orders_per_hour',
                'large_order_slots',
                'large_order_courts',
                'large_order_deposit_percent',
                'max_expired_unpaid_24h',
                'expired_block_hours',
            ])
            ->delete();

        if ($this->db->fieldExists('is_large_order', 'bookings')) {
            $this->forge->dropColumn('bookings', 'is_large_order');
        }
    }

    public function down()
    {
    }
}

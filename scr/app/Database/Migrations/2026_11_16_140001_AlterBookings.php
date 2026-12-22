<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AlterBookings extends Migration
{
    public function up()
    {
        $this->forge->addColumn('bookings', [
            'source' => [
                'type'       => 'ENUM',
                'constraint' => ['online', 'counter', 'phone'],
                'default'    => 'online',
                'null'       => false,
                'after'      => 'status',
            ],
            'checked_in_at' => [
                'type'   => 'DATETIME',
                'null'   => true,
                'after'  => 'hold_expires_at',
            ],
            'completed_at' => [
                'type'   => 'DATETIME',
                'null'   => true,
                'after'  => 'checked_in_at',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('bookings', ['source', 'checked_in_at', 'completed_at']);
    }
}

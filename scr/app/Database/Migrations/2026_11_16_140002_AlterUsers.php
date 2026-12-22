<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AlterUsers extends Migration
{
    public function up()
    {
        $this->forge->addColumn('users', [
            'is_guest' => [
                'type'    => 'TINYINT',
                'constraint' => 1,
                'default' => 0,
                'null'    => false,
                'after'   => 'status',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('users', 'is_guest');
    }
}

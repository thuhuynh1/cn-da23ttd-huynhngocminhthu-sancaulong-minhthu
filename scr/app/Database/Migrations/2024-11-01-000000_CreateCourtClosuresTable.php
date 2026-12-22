<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCourtClosuresTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'           => [
                'type'           => 'INT',
                'constraint'     => 10,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'court_id'     => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'closure_date' => [
                'type' => 'DATE',
            ],
            'reason'       => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'created_at'   => [
                'type' => 'DATETIME',
                'null' => false,
                'default' => new \CodeIgniter\Database\RawSql('CURRENT_TIMESTAMP'),
            ],
            'updated_at'   => [
                'type' => 'DATETIME',
                'null' => false,
                'default' => new \CodeIgniter\Database\RawSql('CURRENT_TIMESTAMP'),
                'on_update' => new \CodeIgniter\Database\RawSql('CURRENT_TIMESTAMP'),
            ],
        ]);

        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['court_id', 'closure_date'], 'uk_closure_court_date');
        $this->forge->addForeignKey('court_id', 'courts', 'id', 'CASCADE', 'CASCADE', 'fk_closure_court');

        $this->forge->createTable('court_closures', true, ['ENGINE' => 'InnoDB', 'CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
    }

    public function down()
    {
        $this->forge->dropTable('court_closures', true);
    }
}

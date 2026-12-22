<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateEmailQueue extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('email_queue')) {
            return;
        }

        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'notification_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => false],
            'to_email' => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => false],
            'status' => ['type' => 'ENUM', 'constraint' => ['pending', 'sent', 'failed'], 'default' => 'pending', 'null' => false],
            'attempts' => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 0, 'null' => false],
            'created_at' => ['type' => 'DATETIME', 'null' => false],
            'sent_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['status', 'created_at']);
        $this->forge->addKey('notification_id');
        $this->forge->createTable('email_queue', true);
    }

    public function down()
    {
        $this->forge->dropTable('email_queue', true);
    }
}

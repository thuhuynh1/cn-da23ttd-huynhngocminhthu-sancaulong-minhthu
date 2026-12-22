<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AlterPayments extends Migration
{
    public function up()
    {
        // Thêm payment_type
        $this->forge->addColumn('payments', [
            'payment_type' => [
                'type'       => 'ENUM',
                'constraint' => ['deposit', 'payment', 'refund'],
                'default'    => 'payment',
                'null'       => false,
                'after'      => 'method',
            ],
        ]);

        // Thêm refund_of_payment_id
        $this->forge->addColumn('payments', [
            'refund_of_payment_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'reference_code',
            ],
        ]);

        // Add FK and CHECK
        $this->db->query('
            ALTER TABLE payments
            ADD CONSTRAINT fk_payments_refund_of_payment_id
            FOREIGN KEY (refund_of_payment_id) REFERENCES payments(id) ON DELETE RESTRICT,
            ADD CONSTRAINT chk_refund_payment_type
            CHECK (
                (payment_type = "refund" AND refund_of_payment_id IS NOT NULL)
                OR (payment_type != "refund" AND refund_of_payment_id IS NULL)
            )
        ');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE payments DROP CONSTRAINT chk_refund_payment_type');
        $this->db->query('ALTER TABLE payments DROP CONSTRAINT fk_payments_refund_of_payment_id');
        $this->forge->dropColumn('payments', 'refund_of_payment_id');
        $this->forge->dropColumn('payments', 'payment_type');
    }
}

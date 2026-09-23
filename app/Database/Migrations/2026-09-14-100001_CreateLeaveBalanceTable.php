<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLeaveBalanceTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'balance_id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'employee_id' => [
                // references ci_erp_users.user_id
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'leave_type_id' => [
                // references ci_erp_constants.constants_id where type = 'leave_type'
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'company_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'tahun' => [
                'type'       => 'SMALLINT',
                'constraint' => 4,
                'unsigned'   => true,
            ],
            'kuota' => [
                'type'       => 'INT',
                'constraint' => 5,
                'default'    => 0,
                'comment'    => 'Hasil generate cron: penuh atau prorata tahun pertama',
            ],
            'generated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('balance_id', true);
        // satu baris per karyawan per jenis cuti per tahun -> aman untuk upsert & idempoten
        $this->forge->addUniqueKey(['employee_id', 'leave_type_id', 'tahun']);
        $this->forge->createTable('leave_balance', true);
    }

    public function down()
    {
        $this->forge->dropTable('leave_balance', true);
    }
}

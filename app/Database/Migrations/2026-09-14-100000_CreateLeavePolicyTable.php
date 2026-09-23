<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLeavePolicyTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'policy_id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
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
            'min_masa_kerja_bulan' => [
                'type'       => 'INT',
                'constraint' => 5,
                'default'    => 0,
                'comment'    => 'Minimal masa kerja (bulan) sebelum karyawan eligible',
            ],
            'default_kuota_per_tahun' => [
                'type'       => 'INT',
                'constraint' => 5,
                'default'    => 12,
            ],
            'prorate_tahun_pertama' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'comment'    => '1 = kuota tahun pertama eligible dihitung prorata sisa bulan kalender',
            ],
            'reset_method' => [
                'type'       => 'ENUM',
                'constraint' => ['calendar', 'anniversary'],
                'default'    => 'calendar',
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('policy_id', true);
        $this->forge->addUniqueKey(['leave_type_id', 'company_id']);
        $this->forge->createTable('leave_policy', true);
    }

    public function down()
    {
        $this->forge->dropTable('leave_policy', true);
    }
}

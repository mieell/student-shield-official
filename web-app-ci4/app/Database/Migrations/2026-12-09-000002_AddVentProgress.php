<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class AddVentProgress extends Migration
{
    private const FIELDS = [
        'resolution_status' => ['type' => 'VARCHAR', 'constraint' => 12, 'null' => true],
        'student_update' => ['type' => 'TEXT', 'null' => true],
        'student_update_read_at' => ['type' => 'DATETIME', 'null' => true],
    ];

    public function up()
    {
        foreach (self::FIELDS as $name => $definition) {
            if (!$this->db->fieldExists($name, 'vent_logs')) {
                $this->forge->addColumn('vent_logs', [$name => $definition]);
            }
        }
    }

    public function down()
    {
        foreach (array_keys(self::FIELDS) as $name) {
            if ($this->db->fieldExists($name, 'vent_logs')) {
                $this->forge->dropColumn('vent_logs', $name);
            }
        }
    }
}

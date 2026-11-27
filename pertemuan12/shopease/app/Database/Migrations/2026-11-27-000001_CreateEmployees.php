<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateEmployees extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'employee_code' => ['type' => 'VARCHAR', 'constraint' => 32],
            'full_name'     => ['type' => 'VARCHAR', 'constraint' => 120],
            'email'         => ['type' => 'VARCHAR', 'constraint' => 191],
            'phone'         => ['type' => 'VARCHAR', 'constraint' => 25, 'null' => true],
            'job_title'     => ['type' => 'VARCHAR', 'constraint' => 100],
            'department'    => ['type' => 'VARCHAR', 'constraint' => 100],
            'joined_on'     => ['type' => 'DATE'],
            'status'        => ['type' => 'VARCHAR', 'constraint' => 8, 'default' => 'active'],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('employee_code');
        $this->forge->addUniqueKey('email');
        $this->forge->createTable('employees', true, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('employees', true);
    }
}

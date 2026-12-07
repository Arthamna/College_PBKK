<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tabel pengguna dan menu dari CI4-StarterPanel, disesuaikan untuk Tiketin:
 * users mendapat kolom phone dan status, dan email (kolom username) dibuat unik.
 */
class UserManagement extends Migration
{
    public function up()
    {
        $id = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true];

        $this->forge->addField(['id' => $id, 'menu_category' => ['type' => 'VARCHAR', 'constraint' => 100]]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('user_menu_category');

        $this->forge->addField([
            'id'            => $id,
            'menu_category' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'title'         => ['type' => 'VARCHAR', 'constraint' => 100],
            'url'           => ['type' => 'VARCHAR', 'constraint' => 100],
            'icon'          => ['type' => 'VARCHAR', 'constraint' => 50],
            'parent'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'sort'          => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('menu_category', 'user_menu_category', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('user_menu');

        $this->forge->addField([
            'id'    => $id,
            'menu'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'title' => ['type' => 'VARCHAR', 'constraint' => 100],
            'url'   => ['type' => 'VARCHAR', 'constraint' => 100],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('menu', 'user_menu', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('user_submenu');

        $this->forge->addField([
            'id'          => $id,
            'role_name'   => ['type' => 'VARCHAR', 'constraint' => 50],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('user_role');

        $this->forge->addField([
            'id'         => $id,
            'fullname'   => ['type' => 'VARCHAR', 'constraint' => 150],
            'username'   => ['type' => 'VARCHAR', 'constraint' => 191, 'comment' => 'Email login'],
            'password'   => ['type' => 'VARCHAR', 'constraint' => 255],
            'phone'      => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'role'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'status'     => ['type' => 'ENUM', 'constraint' => ['active', 'inactive'], 'default' => 'active'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('username');
        $this->forge->addForeignKey('role', 'user_role', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('users');

        $this->forge->addField([
            'id'               => $id,
            'role_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'menu_category_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'menu_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'submenu_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('role_id');
        $this->forge->createTable('user_access');
    }

    public function down()
    {
        $this->forge->dropTable('user_access', true);
        $this->forge->dropTable('users', true);
        $this->forge->dropTable('user_role', true);
        $this->forge->dropTable('user_submenu', true);
        $this->forge->dropTable('user_menu', true);
        $this->forge->dropTable('user_menu_category', true);
    }
}

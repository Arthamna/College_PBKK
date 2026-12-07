<?php

namespace App\Database\Seeds;

use App\Libraries\Roles;
use CodeIgniter\Database\Seeder;

/**
 * Peran dan menu sidebar (struktur tabel CI4-StarterPanel).
 * Hak akses sebenarnya dijaga filter peran pada rute; tabel ini mengatur menu yang tampil.
 */
class RoleMenuSeeder extends Seeder
{
    public function run()
    {
        $this->db->table('user_role')->insertBatch([
            ['id' => Roles::ADMIN, 'role_name' => 'Super Admin', 'description' => 'Mengelola akun, peran, semua acara, transaksi, dan laporan.'],
            ['id' => Roles::ORGANIZER, 'role_name' => 'Organizer', 'description' => 'Mengelola acara miliknya, tiket, petugas, peserta, dan laporan acara.'],
            ['id' => Roles::OFFICER, 'role_name' => 'Ticket Officer', 'description' => 'Memvalidasi tiket untuk acara yang ditugaskan.'],
            ['id' => Roles::CUSTOMER, 'role_name' => 'Customer', 'description' => 'Membeli tiket dan mengunduh e-ticket.'],
        ]);

        $categories = [1 => 'Utama', 2 => 'Belanja', 3 => 'Kelola Acara', 4 => 'Operasional', 5 => 'Administrasi'];
        foreach ($categories as $id => $name) {
            $this->db->table('user_menu_category')->insert(['id' => $id, 'menu_category' => $name]);
        }

        // [id, kategori, judul, url, ikon feather, urutan, peran]
        $A = Roles::ADMIN;
        $O = Roles::ORGANIZER;
        $T = Roles::OFFICER;
        $C = Roles::CUSTOMER;
        $menus = [
            [1, 1, 'Dashboard', 'dashboard', 'home', 1, [$A, $O, $T, $C]],
            [2, 2, 'Pesanan Saya', 'my-bookings', 'shopping-bag', 1, [$C]],
            [3, 2, 'Tiket Saya', 'my-tickets', 'credit-card', 2, [$C]],
            [4, 3, 'Acara', 'manage-events', 'calendar', 1, [$A, $O]],
            [5, 3, 'Transaksi', 'transactions', 'dollar-sign', 2, [$A, $O]],
            [6, 3, 'Peserta', 'attendees', 'users', 3, [$A, $O]],
            [7, 3, 'Laporan', 'reports', 'bar-chart-2', 4, [$A, $O]],
            [8, 4, 'Check-in', 'checkin', 'maximize', 1, [$T]],
            [9, 5, 'Tinjauan Pembayaran', 'payment-reviews', 'alert-triangle', 1, [$A]],
            [10, 5, 'Pengguna', 'users', 'user', 2, [$A]],
            [11, 5, 'Kategori Acara', 'event-categories', 'tag', 3, [$A]],
        ];

        $access = [];
        foreach ($menus as [$id, $cat, $title, $url, $icon, $sort, $roles]) {
            $this->db->table('user_menu')->insert([
                'id' => $id, 'menu_category' => $cat, 'title' => $title, 'url' => $url,
                'icon' => $icon, 'parent' => 0, 'sort' => $sort,
            ]);
            foreach ($roles as $role) {
                $access[$role]['menus'][]         = $id;
                $access[$role]['categories'][$cat] = $cat;
            }
        }

        foreach ($access as $role => $rows) {
            foreach ($rows['categories'] as $cat) {
                $this->db->table('user_access')->insert(['role_id' => $role, 'menu_category_id' => $cat]);
            }
            foreach ($rows['menus'] as $menu) {
                $this->db->table('user_access')->insert(['role_id' => $role, 'menu_id' => $menu]);
            }
        }
    }
}

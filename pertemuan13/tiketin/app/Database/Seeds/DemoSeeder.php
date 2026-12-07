<?php

namespace App\Database\Seeds;

use App\Libraries\Roles;
use CodeIgniter\Database\Seeder;

/**
 * Data demo: akun keempat peran, kategori acara, acara, kategori tiket, dan penugasan petugas.
 * Semua akun demo memakai password "password123". Jangan pakai seeder ini di produksi.
 */
class DemoSeeder extends Seeder
{
    public const DEMO_PASSWORD = 'password123';

    public function run()
    {
        $now  = date('Y-m-d H:i:s');
        $hash = password_hash(self::DEMO_PASSWORD, PASSWORD_DEFAULT);

        $users = [
            'admin'      => ['Super Admin Tiketin', 'admin@tiketin.test', Roles::ADMIN],
            'organizer'  => ['Nusantara Event Organizer', 'organizer@tiketin.test', Roles::ORGANIZER],
            'organizer2' => ['Kreasi Muda Organizer', 'organizer2@tiketin.test', Roles::ORGANIZER],
            'officer'    => ['Budi Petugas', 'officer@tiketin.test', Roles::OFFICER],
            'officer2'   => ['Sari Petugas', 'officer2@tiketin.test', Roles::OFFICER],
            'customer'   => ['Andi Pratama', 'customer@tiketin.test', Roles::CUSTOMER],
            'customer2'  => ['Citra Lestari', 'customer2@tiketin.test', Roles::CUSTOMER],
        ];

        $ids = [];
        foreach ($users as $key => [$name, $email, $role]) {
            $this->db->table('users')->insert([
                'fullname' => $name, 'username' => $email, 'password' => $hash, 'phone' => '0812' . random_int(10000000, 99999999),
                'role' => $role, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
            ]);
            $ids[$key] = (int) $this->db->insertID();
        }

        $categories = [
            'seminar'    => ['Seminar & Workshop', 'Kelas, seminar, dan pelatihan praktis.'],
            'konser'     => ['Konser & Pertunjukan', 'Musik, teater, dan pertunjukan panggung.'],
            'pendidikan' => ['Pendidikan', 'Kegiatan belajar dan kelas akademik.'],
            'festival'   => ['Festival & Pameran', 'Festival, bazar, dan pameran.'],
            'komunitas'  => ['Komunitas', 'Kegiatan komunitas dan olahraga bersama.'],
        ];
        $catIds = [];
        foreach ($categories as $slug => [$name, $desc]) {
            $this->db->table('event_categories')->insert(['category_name' => $name, 'slug' => $slug, 'description' => $desc]);
            $catIds[$slug] = (int) $this->db->insertID();
        }

        $day = static fn (int $offset, string $time = '00:00:00') => date('Y-m-d', strtotime(sprintf("%+d days", $offset))) . ' ' . $time;

        // [kunci, organizer, kategori, nama, poster, offset hari, mulai, selesai, venue, alamat, status, deskripsi, tiket[]]
        // tiket: [nama, harga, kuota, maks/order, offset mulai jual, offset selesai jual]
        $events = [
            ['devfest', 'organizer', 'seminar', 'DevFest Surabaya 2026', 'techconf', 18, '08:00', '17:00', 'Dyandra Convention Center', 'Jl. Basuki Rahmat No. 93-105, Surabaya', 'published',
                "Konferensi teknologi tahunan untuk developer, desainer, dan pegiat startup.\n\nSesi utama membahas web modern, AI terapan, dan praktik cloud. Tersedia booth komunitas dan sesi tanya jawab bersama pembicara.",
                [['Early Bird', 75000, 100, 4, -3, 5], ['Regular', 125000, 200, 4, -3, 17], ['VIP', 250000, 1, 2, -3, 17]]],
            ['akustik', 'organizer', 'konser', 'Malam Akustik Kota Lama', 'concert', 25, '19:00', '22:30', 'Gedung Oen Heritage', 'Jl. Kayun No. 2, Surabaya', 'published',
                "Pertunjukan musik akustik dengan tiga band lokal di gedung heritage.\n\nPintu dibuka pukul 18.30. Tiket berlaku untuk satu orang.",
                [['Festival', 90000, 150, 5, -3, 24], ['Presale 2', 110000, 100, 5, 5, 24]]],
            ['uiux', 'organizer', 'seminar', 'Workshop UI/UX untuk Pemula', 'workshop', 10, '09:00', '15:00', 'Koridor Coworking Space', 'Gedung Siola Lt. 3, Jl. Tunjungan No. 1, Surabaya', 'published',
                "Workshop satu hari tentang riset pengguna, wireframe, dan prototipe interaktif. Peserta membawa laptop sendiri.",
                [['Regular', 150000, 40, 2, -3, 9]]],
            ['kuliner', 'organizer2', 'festival', 'Festival Kuliner Nusantara', 'festival', 32, '10:00', '21:00', 'Lapangan Kodam V Brawijaya', 'Jl. Raya Hayam Wuruk, Surabaya', 'published',
                "Festival kuliner dengan lebih dari 80 tenant dari berbagai daerah, demo masak, dan panggung hiburan.",
                [['Harian', 25000, 500, 6, -3, 32], ['Terusan 3 Hari', 60000, 200, 4, -3, 31]]],
            ['lari', 'organizer2', 'komunitas', 'Lari Pagi Bareng Komunitas', 'community', 14, '05:30', '08:00', 'Taman Bungkul', 'Jl. Taman Bungkul, Darmo, Surabaya', 'published',
                "Lari santai 5K bersama komunitas. Termasuk kaos dan medali finisher.",
                [['Fun Run 5K', 50000, 300, 3, -3, 12]]],
            ['datasci', 'organizer', 'pendidikan', 'Kelas Data Science Dasar', 'education', 40, '13:00', '16:00', 'Online + Kampus ITS', 'Jl. Raya ITS, Sukolilo, Surabaya', 'draft',
                "Kelas pengantar Python, pandas, dan visualisasi data. Masih draft sehingga tidak tampil di katalog.",
                [['Regular', 80000, 60, 2, -1, 39]]],
            ['arsip', 'organizer', 'konser', 'Konser Nostalgia 2025', 'concert', -30, '19:00', '22:00', 'Grand City Hall', 'Jl. Walikota Mustajab No. 1, Surabaya', 'archived',
                "Acara lama yang sudah diarsipkan. Tidak tampil di katalog dan tidak dapat dipesan.",
                [['Regular', 100000, 100, 4, -60, -31]]],
        ];

        foreach ($events as [$key, $org, $cat, $name, $poster, $offset, $start, $end, $venue, $address, $status, $desc, $tickets]) {
            $this->db->table('events')->insert([
                'organizer_id' => $ids[$org], 'category_id' => $catIds[$cat], 'event_name' => $name,
                'slug'         => url_title($name, '-', true), 'description' => $desc, 'poster' => "assets/posters/{$poster}.svg",
                'event_date'   => date('Y-m-d', strtotime(sprintf("%+d days", $offset))), 'start_time' => $start . ':00', 'end_time' => $end . ':00',
                'venue'        => $venue, 'address' => $address, 'status' => $status,
                'published_at' => $status === 'draft' ? null : $now, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $eventId = (int) $this->db->insertID();

            foreach ($tickets as [$tName, $price, $quota, $max, $saleStart, $saleEnd]) {
                $this->db->table('ticket_categories')->insert([
                    'event_id'      => $eventId, 'ticket_name' => $tName, 'price' => $price,
                    'quota'         => $quota, 'sold_qty' => 0, 'reserved_qty' => 0,
                    'max_per_order' => $max, 'sale_start' => $day($saleStart), 'sale_end' => $day($saleEnd, '23:59:59'),
                    'status'        => 'active', 'created_at' => $now, 'updated_at' => $now,
                ]);
            }

            if (in_array($key, ['devfest', 'uiux', 'akustik'], true)) {
                $this->db->table('event_officers')->insert(['event_id' => $eventId, 'officer_id' => $ids['officer'], 'assigned_by' => $ids['organizer'], 'assigned_at' => $now]);
            }
            if ($key === 'kuliner') {
                $this->db->table('event_officers')->insert(['event_id' => $eventId, 'officer_id' => $ids['officer2'], 'assigned_by' => $ids['organizer2'], 'assigned_at' => $now]);
            }
        }
    }
}

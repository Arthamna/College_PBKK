# Tiketin · Pemesanan Tiket Online (Quiz)

Tiketin adalah aplikasi web untuk menemukan acara, memesan dan membayar tiket, mengunduh e-ticket, dan memvalidasi kehadiran dengan QR. Pengelola menerbitkan acara, mengatur kuota, dan mengunduh laporan penjualan serta kehadiran.

| Identitas | Keterangan |
|---|---|
| Nama | Hartmann Kanisius Galla' Massang |
| NRP | 5025241160 |
| Kelas | Pemrograman Berbasis Kerangka Kerja D |


![](./docs/landing-page.png)
![](./docs/admin.png)

![](./docs/eo.png)

## 1. Teknologi

| Lapisan | Teknologi |
| --- | --- |
| Template | [CI4-StarterPanel](https://github.com/gilangheavy/CI4-StarterPanel): auth sesi, tabel menu dan peran, layout AdminKit |
| Backend | PHP 8.2+, CodeIgniter 4.7 |
| Database | MySQL 8 atau MariaDB 10.4+ dengan InnoDB |
| Antarmuka | Bootstrap 5, Bootstrap Icons, Inter, Chart.js, html5-qrcode |
| Pembayaran | Midtrans Snap Sandbox, dengan simulator lokal untuk development |
| Dokumen | Dompdf (PDF), PhpSpreadsheet (Excel), chillerlan/php-qrcode (QR SVG) |



Template StarterPanel diperbarui dari CI 4.6.1 ke 4.7.6 karena versi 4.6.1 memiliki 17 advisory keamanan. File `app/Config` disinkronkan dengan versi 4.7.

## 2. Peran dan akun demo

Semua akun demo memakai password `password123` (dari `DemoSeeder`). Jangan jalankan seeder ini di produksi.

| Peran | Email | Akses |
| --- | --- | --- |
| Super Admin | admin@tiketin.test | Akun dan peran, semua acara, transaksi, laporan, tinjauan pembayaran |
| Organizer | organizer@tiketin.test | Acara milik sendiri: DevFest, Malam Akustik, Workshop UI/UX, dan dua acara draft/arsip |
| Organizer | organizer2@tiketin.test | Festival Kuliner dan Lari Pagi |
| Ticket Officer | officer@tiketin.test | Check-in DevFest, Malam Akustik, Workshop UI/UX |
| Ticket Officer | officer2@tiketin.test | Check-in Festival Kuliner |
| Customer | customer@tiketin.test, customer2@tiketin.test | Membeli tiket dan mengunduh e-ticket |

Registrasi publik selalu membuat akun Customer. Super Admin membuat akun Organizer dan Ticket Officer di menu Pengguna.

## 3. Cara menjalankan

Langkah di bawah memakai PowerShell di Windows dengan XAMPP. Jalankan dari folder `pertemuan13/tiketin`.

```
cd tiketin
```

1. Nyalakan MySQL dari XAMPP Control Panel.
2. Buat database kosong.

   ```powershell
   C:\xampp\mysql\bin\mysql.exe -uroot -e "CREATE DATABASE tiketin CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   ```

3. Pasang dependensi. XAMPP tidak mengaktifkan ekstensi GD, sedangkan PhpSpreadsheet memintanya. Tiketin tidak memakai fitur yang butuh GD, karena QR dibuat sebagai SVG.

   ```powershell
   composer install --ignore-platform-req=ext-gd
   ```

4. Salin konfigurasi lalu buat kunci enkripsi.

   ```powershell
   Copy-Item env.example .env
   ```

   ```powershell
   php spark key:generate
   ```

5. Jalankan migrasi dan seeder. Perintah ini menyiapkan database kosong sampai siap demo.

   ```powershell
   php spark migrate
   ```

   ```powershell
   php spark db:seed DatabaseSeeder
   ```

6. Jalankan server. Port pada perintah harus sama dengan `app.baseURL` di `.env`.

   ```powershell
   php spark serve --port 8081
   ```

7. Buka `http://localhost:8081`.

Untuk mengulang dari database baru, jalankan `php spark migrate:refresh -f` lalu `php spark db:seed DatabaseSeeder`.

## 4. Pembayaran Midtrans Snap Sandbox

### 4.1 Mode simulator (tanpa key)

Jika key Midtrans kosong dan `CI_ENVIRONMENT = development`, halaman pesanan menampilkan simulator. Simulator membuat notifikasi bertanda tangan SHA-512 dengan format Midtrans, lalu memprosesnya lewat fungsi yang sama dengan webhook. Tombolnya: berhasil, gagal, dan kedaluwarsa. Simulator tidak aktif di environment production.

### 4.2 Mode Midtrans Sandbox

1. Buat akun di dashboard sandbox Midtrans, lalu buka Settings > Access Keys.
2. Isi `.env`:

   ```ini
   tiketin.midtransServerKey = SB-Mid-server-xxxx
   tiketin.midtransClientKey = SB-Mid-client-xxxx
   tiketin.midtransIsProduction = false
   ```

3. Callback dari Midtrans butuh URL publik HTTPS. Jalankan tunnel ke port 8081, misalnya `cloudflared tunnel --url http://localhost:8081` atau `ngrok http 8081`.
4. Ubah `app.baseURL` di `.env` ke URL tunnel, lalu restart server.
5. Di dashboard sandbox, buka Settings > Payment > Notification URL, lalu isi `https://<host-tunnel>/webhooks/midtrans`.
6. Tanpa tunnel, customer tetap bisa menekan "Cek status pembayaran". Tombol ini mengambil status dari Midtrans Status API dan memprosesnya dengan verifikasi yang sama.

### 4.3 Aturan pemrosesan notifikasi

Setiap notifikasi dicatat di tabel `payment_logs` beserta hasilnya. Urutan pemeriksaan di `App\Services\PaymentService::handleNotification`:

1. Signature: `sha512(order_id + status_code + gross_amount + server_key)` harus sama. Jika berbeda, hasilnya `rejected_signature` dan webhook membalas 401.
2. Referensi: `order_id` harus ada di tabel `payments`.
3. Nominal: `gross_amount` harus sama dengan nominal percobaan pembayaran dan total booking. Jika berbeda, hasilnya `amount_mismatch` dan stok tidak berubah.
4. Status `settlement` atau `capture` dengan fraud `accept`: booking dikunci (`SELECT ... FOR UPDATE`), status booking menjadi `Paid`, dan `reserved_qty` dipindah ke `sold_qty` dalam satu transaksi. Callback berulang menghasilkan `duplicate` tanpa perubahan.
5. Jika booking sudah `Expired` atau `Cancelled` saat pembayaran sukses diterima, pembayaran dicatat, tiket tidak diterbitkan, dan baris `payment_reviews` dibuat. Super Admin memilih "Terbitkan tiket bila stok ada" atau "Tandai refund manual" di menu Tinjauan Pembayaran.
6. Status `deny`, `cancel`, `failure`, atau `expire` menandai percobaan sebagai gagal atau kedaluwarsa. Tidak ada tiket yang terbit.

## 5. Kedaluwarsa booking

Booking `Pending` berlaku 15 menit (`tiketin.paymentWindowMinutes`). Perintah berikut menandai booking yang lewat batas sebagai `Expired` dan melepas reservasi. UPDATE bersyarat `status = 'Pending'` menjamin stok dilepas tepat sekali.

```powershell
php spark bookings:expire
```

Jadwalkan perintah ini setiap menit dengan Task Scheduler Windows:

```powershell
schtasks /Create /SC MINUTE /MO 1 /TN "Tiketin Expire Bookings" /TR "C:\xampp\php\php.exe \"C:\path\ke\pertemuan13\tiketin\spark\" bookings:expire"
```

Di Linux, pakai cron: `* * * * * php /path/tiketin/spark bookings:expire`. Aplikasi juga menjalankan pemeriksaan yang sama sebelum checkout dan saat membuka halaman pesanan, sehingga demo tetap berjalan tanpa scheduler.

## 6. Check-in dengan kamera HP

Browser hanya mengizinkan kamera di HTTPS atau `localhost`. Untuk mencoba dari HP:

1. Jalankan tunnel HTTPS seperti pada bagian 4.2 dan ubah `app.baseURL` ke URL tunnel.
2. Buka URL tunnel di HP, masuk sebagai `officer@tiketin.test`, lalu pilih menu Check-in.
3. Pilih acara, tekan "Nyalakan kamera", dan izinkan akses kamera.
4. Arahkan kamera ke QR di e-ticket PDF atau halaman Tiket Saya.

Jika kamera tidak tersedia, petugas bisa mengetik kode tiket `TKT-...` di kolom di bawah kamera. Kamera HP belum diuji dalam pengembangan ini. Alur validasi diuji lewat input kode tiket dan perintah skenario.

## 7. Alur demo

Mulai dari database baru (bagian 3, langkah 5).

1. Super Admin masuk, membuka Pengguna, dan membuat atau mengubah akun Organizer dan Ticket Officer.
2. Organizer membuka Acara > Buat acara, mengisi data dan poster, lalu menambah kategori tiket (misalnya Early Bird dan Regular). Organizer menugaskan Ticket Officer, lalu menekan Terbitkan. Acara tanpa kategori tiket aktif tidak bisa diterbitkan.
3. Customer membuka katalog, mencari acara, memilih jumlah tiket, mengisi data peserta, lalu menekan Buat Pesanan.
4. Customer menekan Bayar Sekarang dan menyelesaikan pembayaran di Snap Sandbox atau simulator. Booking menjadi `Paid` dan e-ticket terbit.
5. Customer membuka Tiket Saya dan mengunduh PDF. Setiap peserta mendapat kode tiket dan QR sendiri.
6. Ticket Officer membuka Check-in, memilih acara, lalu memindai QR. Scan pertama diterima, scan ulang ditolak.
7. Organizer membuka Laporan, memilih acara dan periode, lalu mengunduh PDF atau Excel.

## 8. Uji skenario gagal

Perintah ini membuat database terpisah `tiketin_scenarios` dari migrasi dan seeder, lalu menjalankan 43 pemeriksaan. Database demo `tiketin` tidak diubah.

```powershell
php spark tiketin:scenarios
```

| Skenario PRD | Hasil yang diperiksa |
| --- | --- |
| Tiket terakhir diperebutkan | Dua proses PHP terpisah memesan VIP (kuota 1) pada saat yang sama. Tepat satu booking berhasil. |
| Booking kedaluwarsa | Stok dilepas sekali walaupun proses kedaluwarsa dijalankan dua kali. Customer lain lalu berhasil membeli. |
| Callback berulang | Notifikasi kedua menghasilkan `duplicate`. `sold_qty` dan jumlah tiket tidak berubah. |
| Nominal berbeda atau signature palsu | Ditolak. Booking tetap `Pending` dan stok tidak berubah. |
| Pembayaran gagal | Tidak ada e-ticket. |
| Pembayaran terlambat | Tiket ditahan dan tinjauan Admin dibuat. Setelah disetujui, tiket terbit. |
| E-ticket | Dua tiket punya kode dan token QR berbeda. QR tanpa data pribadi. Penerbitan ulang tidak membuat duplikat. |
| QR dipindai dua kali | Scan ulang ditolak, termasuk saat dua petugas memindai bersamaan dari dua proses. |
| QR salah | Tiket acara lain, tiket tidak dikenal, dan petugas tanpa penugasan ditolak. |
| Akses lintas akun | Organizer lain tidak bisa mengelola atau membaca laporan acara. Customer lain tidak bisa membuka booking atau tiket. |
| Laporan | Tiket terjual, pendapatan, dan check-in sama dengan hitungan langsung dari tabel. Ekspor PDF dan Excel berhasil. |

Hasilnya bisa diperiksa di database `tiketin_scenarios`: tabel `bookings`, `payments`, `payment_logs`, `payment_reviews`, `e_tickets`, dan `check_ins`.

## 9. Struktur kode

```text
tiketin/
├── app/
│   ├── Commands/        bookings:expire, tiketin:scenarios, tiketin:probe
│   ├── Config/          Routes.php (filter role:), Tiketin.php (biaya admin, Midtrans)
│   ├── Controllers/     satu controller per modul
│   ├── Database/        migrasi StarterPanel + skema Tiketin, RoleMenuSeeder, DemoSeeder
│   ├── Filters/         Authentication (isLoggedIn), RoleFilter (role:admin,organizer)
│   ├── Services/        BookingService, PaymentService, MidtransClient, TicketService,
│   │                    CheckinService, ReportService, EventAccess
│   └── Views/           layouts/ (public + StarterPanel), pages/, pdf/
└── public/assets/css/   tiketin.css (publik), panel.css (dashboard)
```

Logika transaksi berada di service, bukan di controller. Aturan stok yang utama:

- Stok tersedia = `quota - reserved_qty - sold_qty`.
- Reservasi memakai `UPDATE ... WHERE quota - reserved_qty - sold_qty >= jumlah`. Constraint `CHECK (reserved_qty + sold_qty <= quota)` menjadi pengaman kedua.
- Perubahan kuota hanya diterima jika kuota baru tidak lebih kecil dari `sold_qty + reserved_qty`, dan syarat ini dicek dalam UPDATE yang sama.
- Batas pembelian berlaku per akun, termasuk booking `Pending` dan `Paid` sebelumnya.
- Check-in memakai `UPDATE e_tickets SET status = 'Used' WHERE id = ? AND status = 'Valid'`.

## 10. Keamanan

- CSRF aktif untuk semua form. Webhook dikecualikan dan diverifikasi dengan signature.
- Semua output view memakai `esc()`, termasuk pesan flash.
- Poster diperiksa dengan `is_image`, MIME, ekstensi, dan ukuran. File disimpan dengan nama acak dan ekstensi dari tipe gambar yang terdeteksi. Folder `public/uploads` menolak eksekusi skrip di Apache.
- Unduhan PDF tiket hanya untuk pemilik booking. Organizer hanya membaca dan mengekspor data acaranya.



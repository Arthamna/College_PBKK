# ShopEase — CRUD Karyawan (PBKK Pertemuan 12)

## 1. Identitas Proyek

| Identitas | Keterangan |
|---|---|
| Nama | Hartmann Kanisius Galla' Massang |
| NRP | 5025241160 |
| Kelas | Pemrograman Berbasis Kerangka Kerja D |
| Materi | Create, Read, Update, Delete dengan CodeIgniter 4 |
| Proyek | ShopEase — direktori karyawan |

## 2. Pendahuluan dan Tujuan

Pertemuan 12 melanjutkan ShopEase pada [pertemuan 11](../pertemuan11/README.md). Aplikasi sebelumnya sudah menyediakan autentikasi customer, operator, dan administrator serta pengelolaan katalog dan transaksi. Pada pertemuan ini ditambahkan direktori karyawan agar administrator dapat menambah, melihat, mengubah, dan menghapus data melalui web.

Data karyawan disimpan pada tabel `employees`, terpisah dari `users`. Menambah karyawan tidak membuat akun login, dan menghapus karyawan tidak menghapus pengguna toko. Tampilan memakai layout administrator dan komponen form yang sudah digunakan pada pertemuan sebelumnya.

| Peran | Akses direktori karyawan |
|---|---|
| Pengunjung | Harus login terlebih dahulu |
| Customer | Ditolak dengan HTTP 403 |
| Operator | Ditolak dengan HTTP 403 |
| Administrator | Tambah, daftar, detail, ubah, dan hapus |

## 3. Teknologi dan Cara Menjalankan

### 3.1 Teknologi

| Lapisan | Teknologi |
|---|---|
| Backend | PHP sesuai batas versi pada `composer.json`, CodeIgniter 4.7 |
| Database | MySQL 8.0, InnoDB, migration CodeIgniter |
| Antarmuka | View PHP, Bootstrap 5.3, CSS ShopEase |
| Lingkungan | Docker Desktop dan Docker Compose |
| Dependensi dan tes | Composer dan PHPUnit 10 |

Proyek mempertahankan requirement PHP dari pertemuan 11: `>=8.4.27 <8.5.0` atau `>=8.5.12`. PHP 8.2 bawaan XAMPP tidak memenuhi requirement ini. Gunakan lingkungan Docker yang disediakan. Bootstrap dimuat dari CDN.

### 3.2 Persiapan aplikasi

Jalankan Docker Desktop dengan Linux containers. Dari root repository, gunakan PowerShell:

```powershell
cd pertemuan12/shopease
Copy-Item .env.example .env
docker compose build
docker compose run --rm --no-deps --entrypoint php app -d disable_functions= /usr/bin/composer install --no-interaction
docker compose up -d
```

Salin konfigurasi hanya pada instalasi baru; bila `.env` sudah ada, pertahankan konfigurasi lokal. Container menjalankan migration dan `DatabaseSeeder` saat startup. Seeder awal menyediakan akun, katalog, dan alamat; direktori karyawan mulai dalam keadaan kosong.

Override `disable_functions` pada perintah instalasi hanya berlaku pada proses CLI Composer, yang memerlukan subprocess untuk mengekstrak dependensi. Konfigurasi PHP server tetap mengikuti `docker/php.ini`.

Konfigurasi contoh aplikasi:

```ini
app.baseURL = 'http://localhost:8082/'
database.default.hostname = db
database.default.database = db_shopease
database.default.DBDriver = MySQLi
database.default.port = 3306
```

Gunakan username dan password database sesuai konfigurasi Compose lokal. Jangan commit `.env`.

Buka [http://localhost:8082/](http://localhost:8082/). Nama proyek Compose adalah `shopease-week12`, sehingga jaringan dan volume database terpisah dari pertemuan 11. Data tetap tersedia setelah container dihentikan dengan `docker compose down`; perintah tersebut tidak menghapus volume.

| Akun demo lokal | Email | Password demo |
|---|---|---|
| Administrator | `admin@shopease.test` | `Admin#12345` |
| Operator | `operator@shopease.test` | `Operator#12345` |
| Customer | `customer@shopease.test` | `Customer#12345` |

### 3.3 Pengujian

Buat database khusus tes sebelum menjalankan PHPUnit. Contoh berikut menggunakan kredensial demo Compose:

```powershell
docker compose exec -T db mysql -uroot -proot_dev_pw -e "CREATE DATABASE IF NOT EXISTS db_shopease_test CHARACTER SET utf8mb4;"
docker compose exec -T app php -d disable_functions= vendor/bin/phpunit --no-coverage
docker compose exec -T app php spark routes
```

Tes membuat ulang tabel pada koneksi `tests`. Jangan arahkan koneksi tersebut ke database aplikasi. Host database tes adalah `db`; konfigurasinya mengikuti `app/Config/Database.php` dan `.env` lokal.

## 4. Struktur MVC dan Database

```text
pertemuan12/
├── README.md
├── imgs/
└── shopease/
    ├── app/
    │   ├── Controllers/Admin/EmployeeController.php
    │   ├── Database/Migrations/2026-11-27-000001_CreateEmployees.php
    │   ├── Models/EmployeeModel.php
    │   ├── Config/Routes.php
    │   └── Views/admin/employees/
    │       ├── index.php
    │       ├── form.php
    │       └── show.php
    ├── tests/integration/EmployeeTest.php
    └── docker-compose.yml
```

Request diterima route, diperiksa filter autentikasi, lalu diteruskan ke `EmployeeController`. Controller mengambil input form dan memakai `EmployeeModel` untuk validasi serta akses MySQL. View menampilkan data atau pesan hasil operasi.

Migration baru menambahkan satu tabel tanpa mengubah skema katalog, pengguna, maupun transaksi:

| Kolom | Tipe / aturan |
|---|---|
| `id` | INT unsigned, primary key, auto increment |
| `employee_code` | VARCHAR(32), wajib, unik |
| `full_name` | VARCHAR(120), wajib |
| `email` | VARCHAR(191), email valid, unik |
| `phone` | VARCHAR(25), opsional |
| `job_title` | VARCHAR(100), wajib |
| `department` | VARCHAR(100), wajib |
| `joined_on` | DATE, tanggal valid berformat YYYY-MM-DD |
| `status` | VARCHAR(8), `active` atau `inactive` |
| `created_at`, `updated_at` | DATETIME, dikelola model |

`EmployeeModel` membatasi field yang dapat disimpan melalui `allowedFields`. Kode karyawan dinormalisasi menjadi huruf besar, email menjadi huruf kecil, dan telepon kosong disimpan sebagai NULL.

## 5. Panduan CRUD Karyawan

### 5.1 Login sebagai administrator

Masuk dengan akun administrator, lalu pilih **Karyawan** pada navigasi admin. Operator dan customer tidak memiliki menu ini, dan akses langsung ke URL juga ditolak oleh filter di server.

Screenshot berikut diambil dari aplikasi yang berjalan di `http://localhost:8082/`. Nama dan kontak pada contoh adalah data fiktif yang dibuat melalui form selama pengujian.

### 5.2 Read — daftar karyawan

Buka `/admin/employees`. Daftar menampilkan kode, nama, jabatan, departemen, status, serta aksi ubah dan hapus. Nama karyawan dapat diklik untuk membuka detail. Jika belum ada data, aplikasi menampilkan petunjuk menambahkan karyawan pertama.

![Daftar karyawan ShopEase](imgs/01-karyawan-daftar.png)

[EmployeeController::index()](shopease/app/Controllers/Admin/EmployeeController.php) mengambil data berdasarkan nama dan ID, dengan 15 record per halaman:

```php
$employees = model(EmployeeModel::class);

return view('admin/employees/index', [
    'employees' => $employees->orderBy('full_name')->orderBy('id')->paginate(15),
    'pager'     => $employees->pager,
]);
```

### 5.3 Create — tambah karyawan

1. Pilih **Tambah karyawan**.
2. Isi kode, nama lengkap, email kantor, jabatan, departemen, tanggal bergabung, dan status. Telepon boleh kosong.
3. Tekan **Simpan karyawan**. Setelah berhasil, aplikasi kembali ke daftar dengan pesan konfirmasi.

![Form tambah karyawan](imgs/02-karyawan-tambah.png)

Controller menyerahkan validasi kepada model. Bila gagal, input dikembalikan agar pengguna dapat memperbaikinya:

```php
if (! $employees->insert($this->payload())) {
    return redirect()->to(site_url('admin/employees/new'))
        ->withInput()->with('errors', $employees->errors());
}

return $this->back('admin/employees', 'Karyawan ditambahkan.');
```

### 5.4 Read — detail karyawan

Klik nama pada daftar untuk melihat nama, jabatan, departemen, kode, email, telepon, tanggal bergabung, serta status. Tombol **Ubah karyawan**, **Hapus karyawan**, dan **Kembali ke daftar** tersedia pada halaman ini.

![Detail karyawan](imgs/03-karyawan-detail.png)

Pencarian berdasarkan ID mengembalikan HTTP 404 bila data tidak tersedia:

```php
return model(EmployeeModel::class)->find($id)
    ?? throw PageNotFoundException::forPageNotFound();
```

### 5.5 Update — ubah karyawan

Pilih **Ubah**, perbarui data, lalu simpan. Form yang sama digunakan untuk tambah dan edit, dengan nilai awal dari database. Kode dan email record itu sendiri tetap boleh digunakan, sedangkan nilai milik karyawan lain ditolak.

![Form ubah karyawan](imgs/04-karyawan-ubah.png)

Aturan unik pada [EmployeeModel](shopease/app/Models/EmployeeModel.php) mengecualikan ID record yang sedang diperbarui:

```php
'email' => 'required|valid_email|max_length[191]|is_unique[employees.email,id,{id}]',
```

ID berasal dari route numerik, bukan field form. Controller juga memeriksa keberadaan record sebelum memperbaruinya.

### 5.6 Delete — hapus karyawan

Tekan **Hapus** pada daftar atau **Hapus karyawan** pada detail. Konfirmasi browser meminta persetujuan penghapusan permanen. Membatalkan konfirmasi mempertahankan data. Setelah disetujui dan berhasil diproses, record dihapus dari tabel `employees`.

![Daftar setelah penghapusan karyawan](imgs/06-karyawan-hapus.png)

```php
$this->find($id);
model(EmployeeModel::class)->delete($id);

return $this->back('admin/employees', 'Karyawan dihapus.');
```

Penghapusan memakai POST dengan token CSRF; URL GET tidak melakukan perubahan data.

### 5.7 Tampilan ponsel

Pada lebar 390 piksel, form tersusun satu kolom. Tabel daftar dapat digeser ke samping untuk mengakses seluruh kolom dan tombol aksi.

<details>
<summary>Lihat daftar dan form pada ponsel</summary>

![Daftar karyawan pada lebar layar 390 piksel](imgs/07-karyawan-mobile.png)

![Form karyawan satu kolom pada ponsel](imgs/08-karyawan-form-mobile.png)

</details>

## 6. Validasi dan Pembatasan Akses

![Pesan validasi saat kode atau email sudah digunakan](imgs/05-karyawan-validasi.png)

| Pemeriksaan | Perilaku |
|---|---|
| Field wajib kosong / panjang berlebih | Penyimpanan ditolak dan input dikembalikan |
| Kode karyawan | 2–32 karakter, huruf/angka/tanda hubung/garis bawah, unik |
| Email | Format valid dan unik |
| Telepon | Opsional, maksimal 25 karakter, angka serta pemisah telepon |
| Tanggal bergabung | Tanggal kalender valid dalam format YYYY-MM-DD |
| Status | Hanya `active` atau `inactive` |
| Record tidak ditemukan | HTTP 404 |
| Customer/operator membuka atau mengirim form karyawan | HTTP 403 |
| Token CSRF tidak valid | Request perubahan ditolak |
| Teks berisi HTML | Di-escape dengan `esc()` saat ditampilkan |

Seluruh route baru ditempatkan pada grup administrator yang sudah tersedia:

```php
// Di dalam grup admin dengan filter auth:administrator:
$routes->get('employees', 'EmployeeController::index');
$routes->get('employees/new', 'EmployeeController::new');
$routes->post('employees', 'EmployeeController::create');
$routes->get('employees/(:num)', 'EmployeeController::show/$1');
$routes->get('employees/(:num)/edit', 'EmployeeController::edit/$1');
$routes->post('employees/(:num)', 'EmployeeController::update/$1');
$routes->post('employees/(:num)/delete', 'EmployeeController::delete/$1');
```

# PBKK D - Week 13: Instalasi Laravel 13 dan Implementasi Program Hello World

| Identitas | Keterangan |
|---|---|
| Nama | Hartmann Kanisius Galla' Massang |
| NRP | 5025241160 |
| Kelas | Pemrograman Berbasis Kerangka Kerja D |

Latihan minggu ke-13 ini memasang Laravel 13 di Ubuntu Linux dan membuat program Hello World dengan dua cara:

- `/hello` mengembalikan teks biasa (plain text) langsung dari *closure* di route.
- `/halo-juga` mengembalikan halaman HTML melalui controller dan Blade view.

Aplikasi dijalankan secara lokal dengan `php artisan serve`.

![](./docs/home.png)

![](./docs/hello.png)

![](./docs/halo-juga.png)


## 1. Pengecekan lingkungan dan pembuatan proyek

Versi yang dipakai:

| Komponen | Versi |
|---|---|
| Sistem operasi | Ubuntu Linux |
| PHP | 8.3.6 |
| Composer | 2.7.1 |
| Laravel | 13.45.0 |

Perintah yang dijalankan:

```bash
php -v
composer --version
mkdir -p pertemuan13_2 && cd pertemuan13_2
composer create-project laravel/laravel hello-app
cd hello-app
php artisan --version
```

`composer create-project` mengunduh dependensi ke folder `vendor/`, menyalin `.env.example` menjadi `.env`, dan membuat `APP_KEY` secara otomatis.

Setelah itu, beberapa nilai di `.env` disesuaikan:

```dotenv
APP_URL=http://127.0.0.1:8000
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
```

> **Catatan:** PHP di mesin ini belum memiliki ekstensi `pdo_sqlite`, jadi `php artisan migrate` ke SQLite gagal (`could not find driver`). Karena itu session, cache, dan queue dipindah ke driver `file`/`sync` agar aplikasi tidak membutuhkan database. Latihan ini memang tidak memakai database. Jika ingin menjalankan migrasi, pasang ekstensinya dengan `sudo apt install php8.3-sqlite3`, lalu jalankan `php artisan migrate`.

![Pengecekan versi dan daftar route](./docs/terminal-setup.png)

## 2. Route: `routes/web.php`

Route `/` tetap menampilkan halaman bawaan Laravel. Dua route baru ditambahkan: `/hello` dengan *closure* yang mengembalikan teks biasa, dan `/halo-juga` yang diarahkan ke `HelloController`. Setiap route diberi nama agar bisa dipanggil dengan helper `route()`.

```php
<?php

use App\Http\Controllers\HelloController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('welcome');

Route::get('/hello', function () {
    return response('Hello World', 200, ['Content-Type' => 'text/plain']);
})->name('hello');

Route::get('/halo-juga', [HelloController::class, 'show'])->name('hello.blade');
```

## 3. Controller: `app/Http/Controllers/HelloController.php`

Controller dibuat dengan Artisan:

```bash
php artisan make:controller HelloController
```

Method `show()` mengirim variabel `message` ke view `site.halo-juga`.

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class HelloController extends Controller
{
    public function show(): View
    {
        return view('site.halo-juga', [
            'message' => 'Hello World',
        ]);
    }
}
```

## 4. Blade view: `resources/views/site/halo-juga.blade.php`

View ini berupa dokumen HTML5 lengkap. Nilai `$message` ditampilkan dengan sintaks `{{ }}` (otomatis di-*escape*), dan tautan navigasi memakai helper `route()` sehingga tidak ada URL yang ditulis manual.

```blade
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $message }} | Laravel</title>
    <style>
        body {
            margin: 0;
            padding: 2rem 1rem;
            font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
            background: #faf7f4;
            color: #241b17;
        }
        main {
            max-width: 40rem;
            margin: 0 auto;
        }
        h1 {
            font-size: clamp(2rem, 6vw, 3.5rem);
            margin: 0 0 1.5rem;
        }
        nav {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
        }
        a {
            color: #9f2419;
        }
    </style>
</head>
<body>
    <main>
        <h1 lang="en">{{ $message }}</h1>
        <nav aria-label="Halaman latihan">
            <a href="{{ route('hello') }}">Versi teks</a>
            <a href="{{ route('welcome') }}">Beranda Laravel</a>
        </nav>
    </main>
</body>
</html>
```

## 5. Feature test: `tests/Feature/HelloTest.php`

Test dibuat dengan Artisan:

```bash
php artisan make:test HelloTest
```

Test pertama memastikan `/hello` mengembalikan status 200, header `text/plain`, dan isi `Hello World`. Test kedua memastikan `/halo-juga` merender view `site.halo-juga` dengan data `message` yang benar dan elemen `<h1>` yang diharapkan.

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;

class HelloTest extends TestCase
{
    public function test_hello_returns_plain_text(): void
    {
        $response = $this->get('/hello');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        $response->assertContent('Hello World');
    }

    public function test_controller_renders_the_hello_blade_view(): void
    {
        $response = $this->get('/halo-juga');

        $response->assertOk();
        $response->assertViewIs('site.halo-juga');
        $response->assertViewHas('message', 'Hello World');
        $response->assertSee('<h1 lang="en">Hello World</h1>', false);
    }
}
```

## 6. Eksekusi dan hasil

```bash
php artisan route:list --except-vendor
php artisan test
php artisan serve --host=127.0.0.1 --port=8000
```

Hasilnya:

- `route:list` menampilkan 3 route: `welcome`, `hello`, dan `hello.blade`.
- `php artisan test` lulus 4 test (2 bawaan Laravel dan 2 dari `HelloTest`) dengan 10 assertion.
- Server lokal berjalan di `http://127.0.0.1:8000` dan ketiga halaman merespons dengan status 200.

### Hasil test dan respons `/hello` di terminal

![Hasil php artisan test dan curl /hello](./docs/terminal-test.png)

### Halaman `/` (beranda bawaan Laravel 13)

![Halaman beranda Laravel](./docs/home.png)

### Halaman `/hello` (teks biasa)

![Halaman /hello](./docs/hello.png)

### Halaman `/halo-juga` (controller dan Blade)

![Halaman /halo-juga](./docs/halo-juga.png)

## Cara menjalankan

```bash
cd pertemuan13_2/hello-app
composer install          # jika folder vendor belum ada
cp .env.example .env      # jika .env belum ada, lalu sesuaikan seperti bagian 1
php artisan key:generate
php artisan serve --host=127.0.0.1 --port=8000
```

Buka `http://127.0.0.1:8000/hello` dan `http://127.0.0.1:8000/halo-juga` di browser.

Referensi: [PBKK D - Week 13: Instalasi Laravel 13 dan Implementasi Program Hello World](https://kebojuara.blogspot.com/2026/12/pbkk-d-week-13-instalasi-laravel-13-dan.html)

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <title><?= esc($this->renderSection('title') ?: 'Tiketin') ?> · Tiketin</title>
    <link rel="icon" href="<?= base_url('favicon.ico') ?>">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/tiketin.css') ?>" rel="stylesheet">
</head>
<body class="tk-public">
<?php $role = (int) session()->get('role'); ?>
<nav class="navbar navbar-expand-lg tk-nav sticky-top">
    <div class="container">
        <a class="navbar-brand tk-brand" href="<?= base_url() ?>"><span class="tk-brand-mark"><i class="bi bi-ticket-perforated-fill"></i></span>Tiketin<span class="tk-brand-dot">.</span></a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav mx-auto gap-lg-3">
                <li class="nav-item"><a class="nav-link <?= url_is('events*') ? 'active' : '' ?>" href="<?= base_url('events') ?>">Jelajahi Acara</a></li>
                <?php if ($role === \App\Libraries\Roles::CUSTOMER) : ?>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('my-bookings') ?>">Pesanan Saya</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= base_url('my-tickets') ?>">Tiket Saya</a></li>
                <?php endif ?>
            </ul>
            <div class="d-flex gap-2 align-items-center">
                <?php if (session()->get('isLoggedIn')) : ?>
                    <a href="<?= base_url('dashboard') ?>" class="btn btn-light-outline"><i class="bi bi-grid me-1"></i>Dashboard</a>
                    <a href="<?= base_url('logout') ?>" class="btn btn-link text-muted">Keluar</a>
                <?php else : ?>
                    <a href="<?= base_url('login') ?>" class="btn btn-link fw-semibold text-dark">Masuk</a>
                    <a href="<?= base_url('register') ?>" class="btn btn-primary">Daftar</a>
                <?php endif ?>
            </div>
        </div>
    </div>
</nav>

<main>
    <?= $this->renderSection('content') ?>
</main>

<footer class="tk-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-5">
                <a class="tk-brand mb-2" href="<?= base_url() ?>"><span class="tk-brand-mark"><i class="bi bi-ticket-perforated-fill"></i></span>Tiketin<span class="tk-brand-dot">.</span></a>
                <p class="text-muted mt-2 mb-0">Temukan acara, pesan tiket, dan masuk dengan QR. Aplikasi demo PBKK, pembayaran memakai Midtrans Sandbox.</p>
            </div>
            <div class="col-6 col-md-3">
                <h6>Jelajahi</h6>
                <ul class="list-unstyled d-grid gap-1 mb-0">
                    <li><a href="<?= base_url('events') ?>">Semua acara</a></li>
                    <li><a href="<?= base_url('events?when=week') ?>">Minggu ini</a></li>
                    <li><a href="<?= base_url('events?when=month') ?>">Bulan ini</a></li>
                </ul>
            </div>
            <div class="col-6 col-md-4">
                <h6>Akun</h6>
                <ul class="list-unstyled d-grid gap-1 mb-0">
                    <li><a href="<?= base_url('my-tickets') ?>">Tiket saya</a></li>
                    <li><a href="<?= base_url('login') ?>">Masuk penyelenggara</a></li>
                </ul>
            </div>
        </div>
        <hr class="my-4">
        <div class="text-muted small">&copy; <?= date('Y') ?> Tiketin · Dibangun dengan CodeIgniter 4 dan CI4-StarterPanel</div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>

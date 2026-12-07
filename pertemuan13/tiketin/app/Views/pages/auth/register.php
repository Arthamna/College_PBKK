<?= $this->extend('layouts/public') ?>
<?= $this->section('title') ?>Daftar<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container tk-auth">
    <div class="row w-100 justify-content-center">
        <div class="col-lg-6 col-xl-5">
            <div class="tk-auth-card">
                <h1 class="h3 fw-bold mb-1">Buat akun Customer</h1>
                <p class="text-muted mb-4">Akun ini dipakai untuk membeli dan menyimpan e-ticket.</p>
                <?= $this->include('components/alerts') ?>
                <form action="<?= base_url('register') ?>" method="post" class="row g-3">
                    <?= csrf_field() ?>
                    <div class="col-12"><label class="form-label" for="fullname">Nama lengkap</label><input class="form-control" id="fullname" name="fullname" value="<?= esc(old('fullname')) ?>" required></div>
                    <div class="col-md-7"><label class="form-label" for="email">Email</label><input class="form-control" type="email" id="email" name="email" value="<?= esc(old('email')) ?>" autocomplete="username" required></div>
                    <div class="col-md-5"><label class="form-label" for="phone">Nomor HP</label><input class="form-control" id="phone" name="phone" inputmode="tel" value="<?= esc(old('phone')) ?>" required></div>
                    <div class="col-md-6"><label class="form-label" for="password">Password</label><input class="form-control" type="password" id="password" name="password" minlength="8" autocomplete="new-password" required></div>
                    <div class="col-md-6"><label class="form-label" for="password_confirm">Ulangi password</label><input class="form-control" type="password" id="password_confirm" name="password_confirm" minlength="8" autocomplete="new-password" required></div>
                    <div class="col-12"><button type="submit" class="btn btn-primary btn-lg w-100">Daftar</button></div>
                </form>
                <p class="text-center text-muted mt-4 mb-0">Sudah punya akun? <a href="<?= base_url('login') ?>" class="fw-semibold">Masuk</a></p>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

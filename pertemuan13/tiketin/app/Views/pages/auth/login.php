<?= $this->extend('layouts/public') ?>
<?= $this->section('title') ?>Masuk<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container tk-auth">
    <div class="row g-4 w-100 justify-content-center align-items-stretch">
        <div class="col-lg-5">
            <div class="tk-auth-card">
                <h1 class="h3 fw-bold mb-1">Masuk ke Tiketin</h1>
                <p class="text-muted mb-4">Gunakan email dan password akun Anda.</p>
                <?= $this->include('components/alerts') ?>
                <form action="<?= base_url('login') ?>" method="post" class="d-grid gap-3">
                    <?= csrf_field() ?>
                    <div><label class="form-label" for="email">Email</label><input class="form-control form-control-lg" type="email" id="email" name="email" value="<?= esc(old('email')) ?>" autocomplete="username" required autofocus></div>
                    <div><label class="form-label" for="password">Password</label><input class="form-control form-control-lg" type="password" id="password" name="password" autocomplete="current-password" required></div>
                    <button type="submit" class="btn btn-primary btn-lg">Masuk</button>
                </form>
                <p class="text-center text-muted mt-4 mb-0">Belum punya akun? <a href="<?= base_url('register') ?>" class="fw-semibold">Daftar sebagai Customer</a></p>
            </div>
        </div>
        <?php if (ENVIRONMENT === 'development') : ?>
        <div class="col-lg-4">
            <div class="tk-auth-aside">
                <h2 class="h5 fw-bold">Akun demo</h2>
                <p class="small opacity-75">Data dari DemoSeeder. Password semua akun tercatat di README.</p>
                <ul class="list-unstyled small d-grid gap-2 mb-0">
                    <li><i class="bi bi-shield-lock me-2"></i>admin@tiketin.test <span class="opacity-75">Super Admin</span></li>
                    <li><i class="bi bi-briefcase me-2"></i>organizer@tiketin.test <span class="opacity-75">Organizer</span></li>
                    <li><i class="bi bi-briefcase me-2"></i>organizer2@tiketin.test <span class="opacity-75">Organizer</span></li>
                    <li><i class="bi bi-upc-scan me-2"></i>officer@tiketin.test <span class="opacity-75">Ticket Officer</span></li>
                    <li><i class="bi bi-person me-2"></i>customer@tiketin.test <span class="opacity-75">Customer</span></li>
                    <li><i class="bi bi-person me-2"></i>customer2@tiketin.test <span class="opacity-75">Customer</span></li>
                </ul>
            </div>
        </div>
        <?php endif ?>
    </div>
</div>
<?= $this->endSection() ?>

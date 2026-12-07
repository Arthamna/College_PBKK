<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="tk-page-head"><h1>Profil</h1></div>
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card mb-3"><div class="card-header"><h5 class="card-title">Data akun</h5></div>
            <form class="card-body d-grid gap-3" method="post" action="<?= base_url('profile') ?>"><?= csrf_field() ?>
                <div><label class="form-label">Email</label><input class="form-control" value="<?= esc($user['username']) ?>" disabled></div>
                <div><label class="form-label">Peran</label><input class="form-control" value="<?= esc($user['role_name']) ?>" disabled></div>
                <div><label class="form-label" for="fullname">Nama</label><input class="form-control" id="fullname" name="fullname" value="<?= esc($user['fullname']) ?>" required></div>
                <div><label class="form-label" for="phone">Nomor HP</label><input class="form-control" id="phone" name="phone" value="<?= esc($user['phone'] ?? '') ?>"></div>
                <div><button class="btn btn-primary">Simpan</button></div>
            </form>
        </div>
        <div class="card"><div class="card-header"><h5 class="card-title">Ubah password</h5></div>
            <form class="card-body d-grid gap-3" method="post" action="<?= base_url('profile/password') ?>"><?= csrf_field() ?>
                <div><label class="form-label">Password lama</label><input type="password" class="form-control" name="current_password" required autocomplete="current-password"></div>
                <div><label class="form-label">Password baru</label><input type="password" class="form-control" name="new_password" minlength="8" required autocomplete="new-password"></div>
                <div><label class="form-label">Ulangi password baru</label><input type="password" class="form-control" name="confirm_password" minlength="8" required autocomplete="new-password"></div>
                <div><button class="btn btn-primary">Ubah password</button></div>
            </form>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card"><div class="card-header"><h5 class="card-title">Aktivitas terakhir</h5></div>
            <ul class="list-group list-group-flush">
                <?php if ($activities === []) : ?><li class="list-group-item empty">Belum ada aktivitas.</li><?php endif ?>
                <?php foreach ($activities as $a) : ?>
                    <li class="list-group-item"><div class="d-flex justify-content-between"><span class="tk-code small"><?= esc($a['activity']) ?></span><span class="small text-muted"><?= tgl_jam($a['created_at']) ?></span></div><div class="small"><?= esc($a['description']) ?></div></li>
                <?php endforeach ?>
            </ul>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

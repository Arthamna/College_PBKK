<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="tk-page-head"><div><h1>Pengguna</h1><div class="text-muted">Kelola akun dan peran. Registrasi publik selalu membuat akun Customer.</div></div>
    <button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#newUser"><i class="bi bi-person-plus me-1"></i>Tambah akun</button></div>

<div class="collapse <?= session()->getFlashdata('errors') ? 'show' : '' ?> mb-3" id="newUser">
    <form class="card card-body row g-2 flex-row align-items-end" method="post" action="<?= base_url('users') ?>"><?= csrf_field() ?>
        <div class="col-md-3"><label class="form-label">Nama</label><input class="form-control" name="fullname" value="<?= esc(old('fullname')) ?>" required></div>
        <div class="col-md-3"><label class="form-label">Email</label><input type="email" class="form-control" name="email" value="<?= esc(old('email')) ?>" required></div>
        <div class="col-md-2"><label class="form-label">Nomor HP</label><input class="form-control" name="phone" value="<?= esc(old('phone')) ?>"></div>
        <div class="col-md-2"><label class="form-label">Peran</label><select class="form-select" name="role"><?php foreach ($roles as $r) : ?><option value="<?= $r['id'] ?>" <?= (int) old('role', 2) === (int) $r['id'] ? 'selected' : '' ?>><?= esc($r['role_name']) ?></option><?php endforeach ?></select></div>
        <div class="col-md-2"><label class="form-label">Password awal</label><input type="password" class="form-control" name="password" minlength="8" required autocomplete="new-password"></div>
        <div class="col-12"><button class="btn btn-primary">Simpan akun</button></div>
    </form>
</div>

<form class="tk-filter" method="get" action="<?= base_url('users') ?>">
    <div><label class="form-label">Cari</label><input class="form-control" name="q" value="<?= esc($q) ?>" placeholder="Nama atau email"></div>
    <div><label class="form-label">Peran</label><select class="form-select" name="role"><option value="">Semua peran</option><?php foreach ($roles as $r) : ?><option value="<?= $r['id'] ?>" <?= $role === (int) $r['id'] ? 'selected' : '' ?>><?= esc($r['role_name']) ?></option><?php endforeach ?></select></div>
    <div><button class="btn btn-primary">Terapkan</button></div>
</form>

<div class="tk-table-wrap">
    <table class="tk-table">
        <thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Status</th><th>Terdaftar</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u) : ?>
            <tr>
                <td class="fw-semibold tk-ink"><?= esc($u['fullname']) ?></td>
                <td><?= esc($u['username']) ?></td>
                <td><?= esc($u['role_name']) ?></td>
                <td><?= status_badge($u['status']) ?></td>
                <td class="small text-muted"><?= tgl($u['created_at'], false) ?></td>
                <td class="text-end"><button class="btn btn-sm btn-light-outline" data-bs-toggle="collapse" data-bs-target="#u-<?= $u['id'] ?>">Ubah</button></td>
            </tr>
            <tr class="collapse" id="u-<?= $u['id'] ?>"><td colspan="6" style="background:#F8FAFC">
                <form class="row g-2 align-items-end" method="post" action="<?= base_url('users/' . $u['id']) ?>"><?= csrf_field() ?>
                    <div class="col-md-3"><label class="form-label">Nama</label><input class="form-control" name="fullname" value="<?= esc($u['fullname']) ?>" required></div>
                    <div class="col-md-2"><label class="form-label">Peran</label><select class="form-select" name="role"><?php foreach ($roles as $r) : ?><option value="<?= $r['id'] ?>" <?= (int) $u['role'] === (int) $r['id'] ? 'selected' : '' ?>><?= esc($r['role_name']) ?></option><?php endforeach ?></select></div>
                    <div class="col-md-2"><label class="form-label">Status</label><select class="form-select" name="status"><option value="active" <?= $u['status'] === 'active' ? 'selected' : '' ?>>Aktif</option><option value="inactive" <?= $u['status'] === 'inactive' ? 'selected' : '' ?>>Nonaktif</option></select></div>
                    <div class="col-md-3"><label class="form-label">Password baru</label><input type="password" class="form-control" name="password" minlength="8" placeholder="Kosongkan bila tetap" autocomplete="new-password"></div>
                    <div class="col-md-2"><button class="btn btn-primary w-100">Simpan</button></div>
                </form>
            </td></tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
<?= $this->endSection() ?>

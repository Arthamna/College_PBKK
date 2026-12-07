<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="tk-page-head"><div><h1>Kategori Acara</h1><div class="text-muted">Dipakai untuk filter kategori di katalog.</div></div></div>
<form class="tk-filter" method="post" action="<?= base_url('event-categories') ?>"><?= csrf_field() ?>
    <div><label class="form-label">Nama kategori</label><input class="form-control" name="category_name" required></div>
    <div class="flex-grow-1"><label class="form-label">Deskripsi</label><input class="form-control" name="description"></div>
    <div><button class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Tambah</button></div>
</form>
<div class="tk-table-wrap">
    <table class="tk-table">
        <thead><tr><th>Nama</th><th>Slug</th><th>Deskripsi</th><th class="num">Acara</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($categories as $c) : ?>
            <tr>
                <td class="fw-semibold tk-ink"><?= esc($c['category_name']) ?></td><td class="tk-code"><?= esc($c['slug']) ?></td><td><?= esc($c['description'] ?? '') ?></td><td class="num"><?= (int) $c['events'] ?></td>
                <td class="text-end"><button class="btn btn-sm btn-light-outline" data-bs-toggle="collapse" data-bs-target="#c-<?= $c['id'] ?>">Ubah</button></td>
            </tr>
            <tr class="collapse" id="c-<?= $c['id'] ?>"><td colspan="5" style="background:#F8FAFC">
                <form class="row g-2 align-items-end" method="post" action="<?= base_url('event-categories/' . $c['id']) ?>"><?= csrf_field() ?>
                    <div class="col-md-4"><input class="form-control" name="category_name" value="<?= esc($c['category_name']) ?>" required></div>
                    <div class="col-md-6"><input class="form-control" name="description" value="<?= esc($c['description'] ?? '') ?>"></div>
                    <div class="col-md-2"><button class="btn btn-primary w-100">Simpan</button></div>
                </form>
            </td></tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
<?= $this->endSection() ?>

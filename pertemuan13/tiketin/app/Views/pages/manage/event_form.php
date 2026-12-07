<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $e = $event ?? []; $v = static fn ($k, $d = '') => old($k, $e[$k] ?? $d); ?>
<div class="tk-page-head">
    <div><a href="<?= base_url($event ? 'manage-events/' . $e['id'] : 'manage-events') ?>" class="small text-muted"><i class="bi bi-arrow-left"></i> Kembali</a><h1 class="mt-1"><?= esc($title) ?></h1></div>
</div>
<form method="post" enctype="multipart/form-data" action="<?= base_url($event ? 'manage-events/' . $e['id'] : 'manage-events') ?>" class="row g-3">
    <?= csrf_field() ?>
    <div class="col-lg-8">
        <div class="card"><div class="card-body row g-3">
            <div class="col-12"><label class="form-label" for="event_name">Nama acara</label><input class="form-control" id="event_name" name="event_name" value="<?= esc($v('event_name')) ?>" required maxlength="200"></div>
            <div class="col-md-6"><label class="form-label" for="category_id">Kategori acara</label>
                <select class="form-select" id="category_id" name="category_id" required>
                    <option value="">Pilih kategori</option>
                    <?php foreach ($categories as $c) : ?><option value="<?= $c['id'] ?>" <?= (string) $v('category_id') === (string) $c['id'] ? 'selected' : '' ?>><?= esc($c['category_name']) ?></option><?php endforeach ?>
                </select>
            </div>
            <?php if ($organizers !== []) : ?>
                <div class="col-md-6"><label class="form-label" for="organizer_id">Organizer pemilik</label>
                    <select class="form-select" id="organizer_id" name="organizer_id" required>
                        <option value="">Pilih organizer</option>
                        <?php foreach ($organizers as $o) : ?><option value="<?= $o['id'] ?>" <?= (string) $v('organizer_id') === (string) $o['id'] ? 'selected' : '' ?>><?= esc($o['fullname']) ?></option><?php endforeach ?>
                    </select>
                </div>
            <?php endif ?>
            <div class="col-md-4"><label class="form-label" for="event_date">Tanggal</label><input type="date" class="form-control" id="event_date" name="event_date" value="<?= esc($v('event_date')) ?>" required></div>
            <div class="col-md-4"><label class="form-label" for="start_time">Jam mulai</label><input type="time" class="form-control" id="start_time" name="start_time" value="<?= esc(substr((string) $v('start_time'), 0, 5)) ?>" required></div>
            <div class="col-md-4"><label class="form-label" for="end_time">Jam selesai</label><input type="time" class="form-control" id="end_time" name="end_time" value="<?= esc(substr((string) $v('end_time'), 0, 5)) ?>" required></div>
            <div class="col-md-5"><label class="form-label" for="venue">Nama lokasi</label><input class="form-control" id="venue" name="venue" value="<?= esc($v('venue')) ?>" required></div>
            <div class="col-md-7"><label class="form-label" for="address">Alamat</label><input class="form-control" id="address" name="address" value="<?= esc($v('address')) ?>" required></div>
            <div class="col-12"><label class="form-label" for="description">Deskripsi</label><textarea class="form-control" id="description" name="description" rows="7" required><?= esc($v('description')) ?></textarea></div>
        </div></div>
    </div>
    <div class="col-lg-4">
        <div class="card"><div class="card-body">
            <label class="form-label" for="poster">Poster</label>
            <img src="<?= poster_url($e['poster'] ?? null) ?>" id="posterPreview" alt="" class="w-100 mb-2" style="aspect-ratio:4/3;object-fit:cover;border-radius:10px">
            <input type="file" class="form-control" id="poster" name="poster" accept="image/jpeg,image/png,image/webp">
            <div class="small text-muted mt-1">JPG, PNG, atau WEBP, maksimal <?= config(\Config\Tiketin::class)->posterMaxKb / 1024 ?> MB. Nama file diacak saat disimpan.</div>
        </div></div>
        <button class="btn btn-primary btn-lg w-100 mt-3"><?= $event ? 'Simpan perubahan' : 'Simpan sebagai draft' ?></button>
    </div>
</form>
<?= $this->endSection() ?>
<?= $this->section('javascript') ?>
<script>
document.getElementById('poster').addEventListener('change', e => {
    const f = e.target.files[0];
    if (f) document.getElementById('posterPreview').src = URL.createObjectURL(f);
});
</script>
<?= $this->endSection() ?>

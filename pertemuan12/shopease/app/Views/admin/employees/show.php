<?php $this->setVar('title', 'Detail karyawan'); ?>
<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="utility-card" style="max-width:760px">
    <h1 class="h3"><?= esc($employee['full_name']) ?></h1>
    <p class="text-muted"><?= esc($employee['job_title']) ?> · <?= esc($employee['department']) ?></p>
    <dl class="row gy-2">
        <?php foreach (['employee_code' => 'Kode karyawan', 'email' => 'Email kantor', 'phone' => 'Nomor telepon', 'joined_on' => 'Tanggal bergabung'] as $field => $label): ?>
            <dt class="col-sm-4"><?= $label ?></dt><dd class="col-sm-8"><?= esc($employee[$field] ?? '—') ?></dd>
        <?php endforeach ?>
        <dt class="col-sm-4">Status kepegawaian</dt><dd class="col-sm-8"><?= $employee['status'] === 'active' ? 'Aktif' : 'Nonaktif' ?></dd>
    </dl>
    <div class="inline-form flex-wrap gap-3">
        <a class="btn-pill" href="<?= site_url('admin/employees/' . $employee['id'] . '/edit') ?>">Ubah karyawan</a>
        <form action="<?= site_url('admin/employees/' . $employee['id'] . '/delete') ?>" method="post" onsubmit="return confirm('Hapus data karyawan ini secara permanen?')">
            <?= csrf_field() ?><button class="btn-pearl" type="submit">Hapus karyawan</button>
        </form>
        <a href="<?= site_url('admin/employees') ?>">Kembali ke daftar</a>
    </div>
</div>
<?= $this->endSection() ?>

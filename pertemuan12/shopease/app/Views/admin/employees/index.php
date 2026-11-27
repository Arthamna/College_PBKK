<?php $this->setVar('title', 'Karyawan'); ?>
<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="page-head">
    <p class="mb-0">Kelola data dan kontak karyawan ShopEase.</p>
    <a class="btn-pill btn-sm-pill" href="<?= site_url('admin/employees/new') ?>">Tambah karyawan</a>
</div>
<div class="table-wrap">
    <table class="table mb-0">
        <thead><tr><th>Kode</th><th>Nama</th><th>Jabatan</th><th>Departemen</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php if ($employees === []): ?>
            <tr><td colspan="6" class="text-center py-5">Belum ada karyawan. Pilih Tambah karyawan untuk memulai.</td></tr>
        <?php endif ?>
        <?php foreach ($employees as $employee): ?>
            <tr>
                <td><?= esc($employee['employee_code']) ?></td>
                <td><a href="<?= site_url('admin/employees/' . $employee['id']) ?>"><?= esc($employee['full_name']) ?></a></td>
                <td><?= esc($employee['job_title']) ?></td>
                <td><?= esc($employee['department']) ?></td>
                <td><span class="badge <?= $employee['status'] === 'active' ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $employee['status'] === 'active' ? 'Aktif' : 'Nonaktif' ?></span></td>
                <td class="text-end">
                    <a href="<?= site_url('admin/employees/' . $employee['id'] . '/edit') ?>">Ubah</a>
                    <form class="inline-form" action="<?= site_url('admin/employees/' . $employee['id'] . '/delete') ?>" method="post" onsubmit="return confirm('Hapus data karyawan ini secara permanen?')">
                        <?= csrf_field() ?>
                        <button class="btn-pearl" type="submit">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
<?= $pager->links('default', 'shop') ?>
<?= $this->endSection() ?>

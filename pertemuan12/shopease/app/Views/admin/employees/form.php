<?php
$this->setVar('title', $employee === null ? 'Tambah karyawan' : 'Ubah karyawan');
$action = $employee === null ? site_url('admin/employees') : site_url('admin/employees/' . $employee['id']);
$fields = [
    'employee_code' => ['Kode karyawan', 'text', 32],
    'full_name'     => ['Nama lengkap', 'text', 120],
    'email'         => ['Email kantor', 'email', 191],
    'phone'         => ['Nomor telepon (opsional)', 'tel', 25],
    'job_title'     => ['Jabatan', 'text', 100],
    'department'    => ['Departemen', 'text', 100],
    'joined_on'     => ['Tanggal bergabung', 'date', 10],
];
?>
<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<div class="utility-card" style="max-width:760px">
    <form action="<?= $action ?>" method="post" class="stack">
        <?= csrf_field() ?>
        <div class="row g-3">
            <?php foreach ($fields as $field => [$label, $type, $maxLength]): ?>
                <div class="col-12 col-md-6">
                    <label class="field-label" for="<?= $field ?>"><?= $label ?></label>
                    <input class="form-control" id="<?= $field ?>" name="<?= $field ?>" type="<?= $type ?>" maxlength="<?= $maxLength ?>" value="<?= esc(old($field, $employee[$field] ?? '')) ?>" <?= $field !== 'phone' ? 'required' : '' ?>>
                    <?php if ($field === 'employee_code'): ?><small class="text-muted">2–32 karakter: huruf, angka, tanda hubung, atau garis bawah.</small><?php endif ?>
                </div>
            <?php endforeach ?>
            <div class="col-12 col-md-6">
                <label class="field-label" for="status">Status kepegawaian</label>
                <select class="form-select" id="status" name="status" required>
                    <?php foreach (['active' => 'Aktif', 'inactive' => 'Nonaktif'] as $value => $label): ?>
                        <option value="<?= $value ?>" <?= old('status', $employee['status'] ?? 'active') === $value ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach ?>
                </select>
            </div>
        </div>
        <div class="inline-form"><button class="btn-pill" type="submit">Simpan karyawan</button><a href="<?= site_url('admin/employees') ?>">Batal</a></div>
    </form>
</div>
<?= $this->endSection() ?>

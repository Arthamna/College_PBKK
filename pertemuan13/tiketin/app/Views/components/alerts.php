<?php
/** Notifikasi flash. Semua isi di-escape karena bisa memuat input pengguna. */
$alerts = [
    'notif_success' => ['success', 'check-circle'],
    'notif_error'   => ['danger', 'alert-octagon'],
    'notif_warning' => ['warning', 'alert-triangle'],
    'notif_primary' => ['primary', 'info'],
];
$errors = session()->getFlashdata('errors');
?>
<?php foreach ($alerts as $key => [$tone, $icon]) : ?>
    <?php if ($msg = session()->getFlashdata($key)) : ?>
        <div class="alert alert-<?= $tone ?> alert-dismissible d-flex align-items-start gap-2" role="alert">
            <i class="bi bi-<?= $tone === 'success' ? 'check-circle' : ($tone === 'danger' ? 'x-octagon' : 'info-circle') ?> mt-1"></i>
            <div><?= esc($msg) ?></div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif ?>
<?php endforeach ?>
<?php if ($errors) : ?>
    <div class="alert alert-danger alert-dismissible" role="alert">
        <div class="fw-semibold mb-1">Periksa kembali isian berikut:</div>
        <ul class="mb-0 ps-3">
            <?php foreach ((array) $errors as $e) : ?><li><?= esc($e) ?></li><?php endforeach ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
<?php endif ?>

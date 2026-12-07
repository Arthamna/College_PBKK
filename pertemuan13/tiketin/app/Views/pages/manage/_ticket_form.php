<?php
/** Form kategori tiket. $t null berarti tambah baru. */
$t   = $t ?? null;
$dt  = static fn ($v) => $v ? date('Y-m-d\TH:i', strtotime($v)) : '';
$val = static fn ($k, $d = '') => $t[$k] ?? $d;
?>
<form method="post" action="<?= base_url('manage-events/' . $eventId . '/tickets' . ($t ? '/' . $t['id'] : '')) ?>" class="row g-2 align-items-end">
    <?= csrf_field() ?>
    <div class="col-md-3"><label class="form-label">Nama kategori</label><input class="form-control" name="ticket_name" value="<?= esc($val('ticket_name')) ?>" placeholder="Early Bird" required></div>
    <div class="col-md-2"><label class="form-label">Harga (Rp)</label><input type="number" class="form-control" name="price" min="0" step="1000" value="<?= esc((string) $val('price')) ?>" required></div>
    <div class="col-md-2"><label class="form-label">Kuota</label><input type="number" class="form-control" name="quota" min="<?= $t ? max(1, (int) $t['sold_qty'] + (int) $t['reserved_qty']) : 1 ?>" value="<?= esc((string) $val('quota')) ?>" required></div>
    <div class="col-md-2"><label class="form-label">Maks per akun</label><input type="number" class="form-control" name="max_per_order" min="1" max="20" value="<?= esc((string) $val('max_per_order', 4)) ?>" required></div>
    <div class="col-md-3"><label class="form-label">Status</label>
        <select class="form-select" name="status"><option value="active" <?= $val('status', 'active') === 'active' ? 'selected' : '' ?>>Aktif</option><option value="inactive" <?= $val('status') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option></select></div>
    <div class="col-md-3"><label class="form-label">Mulai jual</label><input type="datetime-local" class="form-control" name="sale_start" value="<?= $dt($val('sale_start', date('Y-m-d H:i'))) ?>" required></div>
    <div class="col-md-3"><label class="form-label">Akhir jual</label><input type="datetime-local" class="form-control" name="sale_end" value="<?= $dt($val('sale_end', $eventDate . ' 23:59')) ?>" required></div>
    <div class="col-md-4"><label class="form-label">Keterangan</label><input class="form-control" name="description" value="<?= esc((string) $val('description')) ?>" placeholder="Opsional"></div>
    <div class="col-md-2"><button class="btn btn-primary w-100"><?= $t ? 'Simpan' : 'Tambah' ?></button></div>
</form>

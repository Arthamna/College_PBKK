<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $b = $booking; ?>
<div class="tk-page-head"><div><a href="<?= base_url('transactions') ?>" class="small text-muted"><i class="bi bi-arrow-left"></i> Transaksi</a><h1 class="mt-1">Booking <span class="tk-code"><?= esc($b['booking_code']) ?></span> <?= status_badge($b['status']) ?></h1></div></div>
<div class="row g-3">
    <div class="col-lg-5">
        <div class="card mb-3"><div class="card-header"><h5 class="card-title">Booking</h5></div>
            <div class="card-body small">
                <div class="fw-bold tk-ink mb-2"><?= esc($b['event_name']) ?> · <?= tgl($b['event_date']) ?></div>
                <div>Pemesan: <?= esc($b['customer_name']) ?> · <?= esc($b['customer_email']) ?> · <?= esc($b['customer_phone']) ?></div>
                <div>Dibuat: <?= tgl_jam($b['booking_date']) ?> · Batas bayar: <?= tgl_jam($b['expired_at']) ?></div>
                <div>Dibayar: <?= tgl_jam($b['paid_at']) ?> · Status tiket: <?= status_badge($b['ticket_status']) ?></div>
                <hr>
                <?php foreach ($b['items'] as $i) : ?><div class="d-flex justify-content-between tk-num"><span><?= esc($i['ticket_name']) ?> × <?= $i['quantity'] ?> @ <?= rupiah($i['unit_price']) ?></span><span><?= rupiah($i['subtotal']) ?></span></div><?php endforeach ?>
                <div class="d-flex justify-content-between tk-num text-muted"><span>Biaya admin</span><span><?= rupiah($b['admin_fee']) ?></span></div>
                <div class="d-flex justify-content-between tk-num fw-bold tk-ink mt-1"><span>Total</span><span><?= rupiah($b['total_amount']) ?></span></div>
            </div>
        </div>
        <div class="card"><div class="card-header"><h5 class="card-title">Percobaan pembayaran</h5></div>
            <ul class="list-group list-group-flush">
                <?php if ($payments === []) : ?><li class="list-group-item small text-muted">Belum ada percobaan pembayaran.</li><?php endif ?>
                <?php foreach ($payments as $p) : ?>
                    <li class="list-group-item small d-flex justify-content-between"><div><span class="tk-code"><?= esc($p['payment_reference']) ?></span><div class="text-muted"><?= esc($p['gateway']) ?> · <?= esc($p['payment_method'] ?? '-') ?> · <?= rupiah($p['amount']) ?></div></div><?= status_badge($p['payment_status']) ?></li>
                <?php endforeach ?>
            </ul>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card mb-3"><div class="card-header"><h5 class="card-title">Log notifikasi pembayaran</h5></div>
            <div class="table-responsive"><table class="tk-table">
                <thead><tr><th>Waktu</th><th>Sumber</th><th>Status gateway</th><th>Signature</th><th>Hasil</th></tr></thead>
                <tbody>
                <?php if ($logs === []) : ?><tr><td colspan="5" class="empty">Belum ada notifikasi.</td></tr><?php endif ?>
                <?php foreach ($logs as $l) : ?>
                    <tr><td class="small"><?= tgl_jam($l['processed_at']) ?></td><td><?= esc($l['source']) ?></td><td><?= esc($l['transaction_status'] ?? '-') ?></td><td><?= $l['signature_valid'] ? status_badge('valid') : status_badge('rejected') ?></td><td class="small"><span class="tk-code"><?= esc($l['result']) ?></span><div class="text-muted"><?= esc($l['message']) ?></div></td></tr>
                <?php endforeach ?>
                </tbody>
            </table></div>
        </div>
        <div class="card"><div class="card-header"><h5 class="card-title">E-ticket</h5></div>
            <div class="table-responsive"><table class="tk-table">
                <thead><tr><th>Kode</th><th>Peserta</th><th>Kategori</th><th>Status</th><th>Check-in</th></tr></thead>
                <tbody>
                <?php if ($tickets === []) : ?><tr><td colspan="5" class="empty">Belum ada e-ticket.</td></tr><?php endif ?>
                <?php foreach ($tickets as $t) : ?><tr><td class="tk-code"><?= esc($t['ticket_code']) ?></td><td><?= esc($t['attendee_name']) ?></td><td><?= esc($t['ticket_name']) ?></td><td><?= status_badge($t['status']) ?></td><td class="small"><?= tgl_jam($t['used_at']) ?></td></tr><?php endforeach ?>
                </tbody>
            </table></div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

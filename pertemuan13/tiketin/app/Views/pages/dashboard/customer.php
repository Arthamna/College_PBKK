<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="tk-page-head">
    <div><h1>Halo, <?= esc($user['fullname']) ?></h1><div class="text-muted">Pesanan dan tiket Anda.</div></div>
    <a href="<?= base_url('events') ?>" class="btn btn-accent"><i class="bi bi-search me-1"></i>Cari acara</a>
</div>
<?php if ($pending !== []) : ?>
    <div class="card mb-4">
        <div class="card-header"><h5 class="card-title">Menunggu pembayaran</h5></div>
        <div class="list-group list-group-flush">
            <?php foreach ($pending as $b) : ?>
                <a href="<?= base_url('my-bookings/' . $b['booking_code']) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                    <div><div class="fw-semibold tk-ink"><?= esc($b['event_name']) ?></div><div class="small text-muted"><?= esc($b['booking_code']) ?> · bayar sebelum <?= tgl_jam($b['expired_at']) ?></div></div>
                    <div class="text-end"><div class="fw-bold tk-num"><?= rupiah($b['total_amount']) ?></div><span class="small text-primary">Bayar sekarang <i class="bi bi-arrow-right"></i></span></div>
                </a>
            <?php endforeach ?>
        </div>
    </div>
<?php endif ?>
<div class="card">
    <div class="card-header d-flex justify-content-between"><h5 class="card-title">Tiket acara mendatang</h5><a href="<?= base_url('my-tickets') ?>" class="small fw-semibold">Semua tiket</a></div>
    <div class="table-responsive">
        <table class="tk-table">
            <thead><tr><th>Acara</th><th>Peserta</th><th>Tanggal</th><th>Kode tiket</th><th>Status</th></tr></thead>
            <tbody>
            <?php if ($upcoming === []) : ?><tr><td colspan="5" class="empty"><i class="bi bi-ticket-perforated"></i>Belum ada tiket. Pilih acara di katalog.</td></tr><?php endif ?>
            <?php foreach ($upcoming as $t) : ?>
                <tr><td class="fw-semibold tk-ink"><?= esc($t['event_name']) ?></td><td><?= esc($t['attendee_name']) ?></td><td><?= tgl($t['event_date']) ?> · <?= jam($t['start_time']) ?></td><td class="tk-code"><?= esc($t['ticket_code']) ?></td><td><?= status_badge($t['status']) ?></td></tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

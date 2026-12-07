<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="tk-page-head"><div><h1>Tiket Saya</h1><div class="text-muted">Tunjukkan QR kepada petugas saat masuk. Satu QR untuk satu peserta.</div></div></div>
<?php if ($tickets === []) : ?>
    <div class="card"><div class="empty"><i class="bi bi-ticket-perforated"></i>Belum ada e-ticket. Tiket terbit setelah pembayaran terverifikasi.</div></div>
<?php endif ?>
<div class="row g-3">
    <?php foreach ($tickets as $t) : ?>
        <div class="col-xl-6">
            <div class="tk-eticket">
                <div class="info">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1"><div class="fw-bold tk-ink"><?= esc($t['event_name']) ?></div><?= status_badge($t['status']) ?></div>
                    <div class="small text-muted mb-3"><i class="bi bi-calendar3 me-1"></i><?= tgl($t['event_date']) ?> · <?= jam($t['start_time']) ?> WIB<br><i class="bi bi-geo-alt me-1"></i><?= esc($t['venue']) ?></div>
                    <div class="row small g-2">
                        <div class="col-6"><div class="text-muted">Peserta</div><div class="fw-semibold tk-ink"><?= esc($t['attendee_name']) ?></div></div>
                        <div class="col-6"><div class="text-muted">Kategori</div><div class="fw-semibold tk-ink"><?= esc($t['ticket_name']) ?></div></div>
                        <div class="col-6"><div class="text-muted">Kode tiket</div><div class="tk-code fw-semibold"><?= esc($t['ticket_code']) ?></div></div>
                        <div class="col-6"><div class="text-muted">Booking</div><a class="tk-code" href="<?= base_url('my-bookings/' . $t['booking_code']) ?>"><?= esc($t['booking_code']) ?></a></div>
                    </div>
                    <a href="<?= base_url('my-tickets/' . $t['ticket_code'] . '/pdf') ?>" class="btn btn-sm btn-primary mt-3"><i class="bi bi-download me-1"></i>Unduh PDF</a>
                </div>
                <div class="qr">
                    <img src="<?= $t['qr'] ?>" alt="QR tiket <?= esc($t['ticket_code']) ?>">
                    <div class="small text-muted mt-1"><?= $t['status'] === 'Used' ? 'Sudah check-in ' . tgl_jam($t['used_at']) : 'Tunjukkan saat masuk' ?></div>
                </div>
            </div>
        </div>
    <?php endforeach ?>
</div>
<?= $this->endSection() ?>

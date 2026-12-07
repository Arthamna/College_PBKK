<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="tk-page-head"><div><h1>Pesanan Saya</h1><div class="text-muted">Riwayat booking dan status pembayaran.</div></div><a href="<?= base_url('events') ?>" class="btn btn-light-outline">Pesan tiket lain</a></div>
<div class="tk-table-wrap">
    <table class="tk-table">
        <thead><tr><th>Kode booking</th><th>Acara</th><th>Tanggal acara</th><th class="num">Tiket</th><th class="num">Total</th><th>Status</th><th>Batas bayar</th><th></th></tr></thead>
        <tbody>
        <?php if ($bookings === []) : ?><tr><td colspan="8" class="empty"><i class="bi bi-bag"></i>Belum ada pesanan.</td></tr><?php endif ?>
        <?php foreach ($bookings as $b) : ?>
            <tr>
                <td class="tk-code"><?= esc($b['booking_code']) ?></td>
                <td class="fw-semibold tk-ink"><?= esc($b['event_name']) ?></td>
                <td><?= tgl($b['event_date']) ?></td>
                <td class="num"><?= (int) $b['qty'] ?></td>
                <td class="num"><?= rupiah($b['total_amount']) ?></td>
                <td><?= status_badge($b['status']) ?></td>
                <td class="text-muted small"><?= $b['status'] === 'Pending' ? tgl_jam($b['expired_at']) : '-' ?></td>
                <td class="text-end"><a href="<?= base_url('my-bookings/' . $b['booking_code']) ?>" class="btn btn-sm <?= $b['status'] === 'Pending' ? 'btn-accent' : 'btn-light-outline' ?>"><?= $b['status'] === 'Pending' ? 'Bayar' : 'Detail' ?></a></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
<?= $this->endSection() ?>

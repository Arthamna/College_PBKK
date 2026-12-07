<?= $this->extend('layouts/main') ?>
<?= $this->section('head') ?>
<?php if ($booking['status'] === 'Pending' && $gateway === 'midtrans') : ?>
    <script src="<?= esc($snapJs) ?>" data-client-key="<?= esc($clientKey) ?>"></script>
<?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $b = $booking; $pending = $b['status'] === 'Pending'; ?>
<div class="tk-page-head">
    <div>
        <a href="<?= base_url('my-bookings') ?>" class="small text-muted"><i class="bi bi-arrow-left"></i> Pesanan Saya</a>
        <h1 class="mt-1">Booking <span class="tk-code"><?= esc($b['booking_code']) ?></span> <?= status_badge($b['status']) ?></h1>
    </div>
    <?php if ($tickets !== []) : ?>
        <a href="<?= base_url('my-tickets/booking/' . $b['booking_code'] . '/pdf') ?>" class="btn btn-primary"><i class="bi bi-download me-1"></i>Unduh semua e-ticket (PDF)</a>
    <?php endif ?>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-body d-flex gap-3">
                <img src="<?= poster_url($b['poster']) ?>" alt="" style="width:120px;height:90px;object-fit:cover;border-radius:10px">
                <div>
                    <div class="h5 fw-bold mb-1"><?= esc($b['event_name']) ?></div>
                    <div class="small text-muted"><i class="bi bi-calendar3 me-1"></i><?= tgl($b['event_date']) ?> · <?= jam($b['start_time']) ?> - <?= jam($b['end_time']) ?> WIB</div>
                    <div class="small text-muted"><i class="bi bi-geo-alt me-1"></i><?= esc($b['venue']) ?>, <?= esc($b['address']) ?></div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><h5 class="card-title">Rincian pesanan</h5></div>
            <div class="card-body">
                <?php foreach ($b['items'] as $item) : ?>
                    <div class="d-flex justify-content-between tk-num"><span><?= esc($item['ticket_name']) ?> × <?= $item['quantity'] ?> <span class="text-muted">@ <?= rupiah($item['unit_price']) ?></span></span><span><?= rupiah($item['subtotal']) ?></span></div>
                    <ul class="small text-muted mb-2 ps-3"><?php foreach ($item['attendees'] as $p) : ?><li><?= esc($p['name']) ?><?= ! empty($p['email']) ? ' · ' . esc($p['email']) : '' ?></li><?php endforeach ?></ul>
                <?php endforeach ?>
                <hr>
                <div class="d-flex justify-content-between text-muted tk-num"><span>Subtotal</span><span><?= rupiah($b['subtotal']) ?></span></div>
                <div class="d-flex justify-content-between text-muted tk-num"><span>Biaya admin</span><span><?= rupiah($b['admin_fee']) ?></span></div>
                <div class="d-flex justify-content-between align-items-baseline mt-2"><span class="fw-semibold tk-ink">Total</span><span class="h3 fw-bold mb-0 tk-num"><?= rupiah($b['total_amount']) ?></span></div>
                <div class="small text-muted mt-2">Pemesan: <?= esc($b['customer_name']) ?> · <?= esc($b['customer_email']) ?> · <?= esc($b['customer_phone']) ?></div>
            </div>
        </div>

        <?php if ($tickets !== []) : ?>
            <div class="card">
                <div class="card-header"><h5 class="card-title">E-ticket (<?= count($tickets) ?>)</h5></div>
                <div class="table-responsive">
                    <table class="tk-table">
                        <thead><tr><th>Kode tiket</th><th>Peserta</th><th>Kategori</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($tickets as $t) : ?>
                            <tr><td class="tk-code"><?= esc($t['ticket_code']) ?></td><td><?= esc($t['attendee_name']) ?></td><td><?= esc($t['ticket_name']) ?></td><td><?= status_badge($t['status']) ?></td>
                                <td class="text-end"><a class="btn btn-sm btn-light-outline" href="<?= base_url('my-tickets/' . $t['ticket_code'] . '/pdf') ?>"><i class="bi bi-file-earmark-pdf"></i> PDF</a></td></tr>
                        <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php elseif ($b['status'] === 'Paid') : ?>
            <div class="alert alert-warning d-flex justify-content-between align-items-center">
                <span>Pembayaran sudah diterima, tetapi e-ticket belum terbit.</span>
                <form method="post" action="<?= base_url('my-bookings/' . $b['booking_code'] . '/issue') ?>"><?= csrf_field() ?><button class="btn btn-sm btn-primary">Coba terbitkan ulang</button></form>
            </div>
        <?php endif ?>
    </div>

    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header"><h5 class="card-title">Pembayaran</h5></div>
            <div class="card-body">
                <?php if ($pending) : ?>
                    <div class="mb-3">
                        <div class="small text-muted">Selesaikan pembayaran sebelum</div>
                        <div class="h5 fw-bold mb-0"><?= tgl_jam($b['expired_at']) ?> WIB</div>
                        <div class="small text-muted" id="countdown" data-expire="<?= strtotime($b['expired_at']) * 1000 ?>"></div>
                    </div>

                    <?php if ($gateway === 'midtrans') : ?>
                        <button class="btn btn-accent btn-lg w-100" id="payBtn" data-url="<?= base_url('my-bookings/' . $b['booking_code'] . '/pay') ?>"><i class="bi bi-credit-card me-1"></i>Bayar Sekarang</button>
                        <form method="post" action="<?= base_url('my-bookings/' . $b['booking_code'] . '/sync') ?>" class="mt-2"><?= csrf_field() ?><button class="btn btn-light-outline w-100"><i class="bi bi-arrow-repeat me-1"></i>Cek status pembayaran</button></form>
                        <p class="small text-muted mt-2 mb-0">Pembayaran memakai Midtrans Snap Sandbox. Status berubah setelah notifikasi diverifikasi server.</p>
                    <?php elseif ($gateway === 'simulator') : ?>
                        <?php $sim = array_values(array_filter($payments, static fn ($p) => $p['gateway'] === 'simulator' && $p['payment_status'] === 'pending')); ?>
                        <div class="alert alert-primary small">Key Midtrans belum diisi, jadi aplikasi memakai simulator lokal. Simulator membuat notifikasi bertanda tangan dan memprosesnya lewat jalur yang sama dengan webhook.</div>
                        <?php if ($sim === []) : ?>
                            <form method="post" action="<?= base_url('my-bookings/' . $b['booking_code'] . '/pay') ?>"><?= csrf_field() ?><button class="btn btn-accent btn-lg w-100"><i class="bi bi-credit-card me-1"></i>Bayar Sekarang</button></form>
                        <?php else : ?>
                            <div class="small mb-2">Percobaan <span class="tk-code"><?= esc($sim[0]['payment_reference']) ?></span> menunggu hasil:</div>
                            <form method="post" action="<?= base_url('my-bookings/' . $b['booking_code'] . '/simulate') ?>" class="d-grid gap-2"><?= csrf_field() ?>
                                <button name="outcome" value="success" class="btn btn-accent btn-lg">Simulasikan pembayaran berhasil</button>
                                <div class="d-flex gap-2"><button name="outcome" value="failed" class="btn btn-light-outline flex-fill">Gagal</button><button name="outcome" value="expire" class="btn btn-light-outline flex-fill">Kedaluwarsa</button></div>
                            </form>
                        <?php endif ?>
                    <?php else : ?>
                        <div class="alert alert-warning small mb-0">Pembayaran belum dikonfigurasi. Hubungi Admin.</div>
                    <?php endif ?>

                    <form method="post" action="<?= base_url('my-bookings/' . $b['booking_code'] . '/cancel') ?>" class="mt-3 text-center" onsubmit="return confirm('Batalkan booking ini? Tiket akan dilepas untuk pembeli lain.')">
                        <?= csrf_field() ?><button class="btn btn-link btn-sm text-danger">Batalkan booking</button>
                    </form>
                <?php elseif ($b['status'] === 'Paid') : ?>
                    <div class="d-flex align-items-center gap-2"><i class="bi bi-check-circle-fill text-success fs-3"></i><div><div class="fw-bold">Lunas</div><div class="small text-muted">Dibayar <?= tgl_jam($b['paid_at']) ?></div></div></div>
                <?php elseif ($b['status'] === 'Expired') : ?>
                    <p class="mb-0">Batas waktu pembayaran terlewati dan tiket dilepas. <a href="<?= base_url('events/' . $b['event_slug']) ?>">Pesan ulang</a>.</p>
                <?php else : ?>
                    <p class="mb-0">Booking berstatus <?= esc($b['status']) ?>.</p>
                <?php endif ?>

                <?php if ($review) : ?>
                    <div class="alert alert-warning small mt-3 mb-0">Pembayaran Anda diterima setelah booking <?= esc(strtolower($b['status'])) ?> dan sedang ditinjau Admin (status tinjauan: <?= esc($review['status']) ?>).</div>
                <?php endif ?>
            </div>
        </div>

        <?php if ($payments !== []) : ?>
            <div class="card">
                <div class="card-header"><h5 class="card-title">Riwayat percobaan pembayaran</h5></div>
                <ul class="list-group list-group-flush">
                    <?php foreach ($payments as $p) : ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div><div class="tk-code small"><?= esc($p['payment_reference']) ?></div><div class="small text-muted"><?= esc($p['gateway']) ?><?= $p['payment_method'] ? ' · ' . esc($p['payment_method']) : '' ?> · <?= tgl_jam($p['created_at']) ?></div></div>
                            <?= status_badge($p['payment_status']) ?>
                        </li>
                    <?php endforeach ?>
                </ul>
            </div>
        <?php endif ?>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('javascript') ?>
<script>
(() => {
    const cd = document.getElementById('countdown');
    if (cd) {
        const tick = () => {
            const left = Math.max(0, cd.dataset.expire - Date.now());
            const m = Math.floor(left / 60000), s = Math.floor(left % 60000 / 1000);
            cd.textContent = left > 0 ? `Sisa waktu ${m}:${String(s).padStart(2, '0')}` : 'Waktu habis. Muat ulang halaman.';
        };
        tick(); setInterval(tick, 1000);
    }

    const btn = document.getElementById('payBtn');
    if (!btn) return;
    const meta = document.querySelector('meta[name="csrf-token"]');
    btn.addEventListener('click', async () => {
        btn.disabled = true;
        try {
            const body = new FormData();
            body.append('<?= csrf_token() ?>', meta.content);
            const res = await fetch(btn.dataset.url, { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            const data = await res.json();
            if (data.csrf) meta.content = data.csrf;
            if (!data.ok) { alert(data.message); btn.disabled = false; return; }
            const back = () => window.location.reload();
            if (window.snap && data.token) {
                window.snap.pay(data.token, { onSuccess: back, onPending: back, onError: back, onClose: () => { btn.disabled = false; } });
            } else if (data.redirect_url) {
                window.location.href = data.redirect_url;
            }
        } catch (e) {
            alert('Gagal memulai pembayaran. Coba lagi.');
            btn.disabled = false;
        }
    });
})();
</script>
<?= $this->endSection() ?>

<?= $this->extend('layouts/public') ?>
<?= $this->section('title') ?><?= esc($event['event_name']) ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$role       = (int) session()->get('role');
$canBuy     = ! session()->get('isLoggedIn') || $role === \App\Libraries\Roles::CUSTOMER;
$buyable    = array_filter($tickets, static fn ($t) => $t['state'] === 'available');
$stateLabel = ['sold_out' => 'Habis', 'not_started' => 'Belum dibuka', 'ended' => 'Penjualan ditutup', 'inactive' => 'Tidak aktif'];
?>
<div class="container pt-4">
    <nav class="small mb-3"><a href="<?= base_url('events') ?>" class="text-muted"><i class="bi bi-arrow-left"></i> Semua acara</a></nav>
    <?= $this->include('components/alerts') ?>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="tk-detail-poster mb-4"><img src="<?= poster_url($event['poster']) ?>" alt="Poster <?= esc($event['event_name']) ?>"></div>
            <span class="tk-badge tk-badge-info mb-2"><?= esc($event['category_name']) ?></span>
            <h1 class="h2 fw-bold mb-1"><?= esc($event['event_name']) ?></h1>
            <div class="text-muted mb-4">Diselenggarakan oleh <span class="fw-semibold tk-ink"><?= esc($event['organizer_name']) ?></span></div>

            <div class="tk-panel mb-4">
                <div class="tk-fact"><i class="bi bi-calendar-event"></i><div><strong><?= tgl($event['event_date']) ?></strong><span class="text-muted"><?= jam($event['start_time']) ?> - <?= jam($event['end_time']) ?> WIB</span></div></div>
                <div class="tk-fact"><i class="bi bi-geo-alt"></i><div><strong><?= esc($event['venue']) ?></strong><span class="text-muted"><?= esc($event['address']) ?></span></div></div>
                <div class="tk-fact"><i class="bi bi-qr-code"></i><div><strong>E-ticket dengan QR</strong><span class="text-muted">Tiket terbit otomatis setelah pembayaran terverifikasi.</span></div></div>
            </div>

            <h2 class="h5 fw-bold">Tentang acara</h2>
            <div class="text-body" style="white-space:pre-line"><?= esc($event['description']) ?></div>
        </div>

        <div class="col-lg-5">
            <div class="tk-summary" id="tiket">
                <form class="tk-panel" method="get" action="<?= base_url('checkout/' . esc($event['slug'], 'url')) ?>" id="buyForm">
                    <h2 class="h5 fw-bold mb-3">Pilih tiket</h2>
                    <?php if ($tickets === []) : ?><p class="text-muted mb-0">Belum ada kategori tiket.</p><?php endif ?>
                    <?php foreach ($tickets as $t) : $on = $t['state'] === 'available'; $max = min((int) $t['max_per_order'], $t['available']); ?>
                        <div class="tk-ticket <?= $on ? '' : 'is-off' ?>">
                            <div class="flex-grow-1">
                                <div class="tk-ticket-name"><?= esc($t['ticket_name']) ?></div>
                                <div class="tk-ticket-price" data-price="<?= (int) $t['price'] ?>"><?= rupiah($t['price']) ?></div>
                                <div class="small text-muted">
                                    <?php if ($on) : ?>
                                        Sisa <?= $t['available'] ?> · maks <?= (int) $t['max_per_order'] ?> per akun
                                    <?php elseif ($t['state'] === 'not_started') : ?>
                                        Dibuka <?= tgl_jam($t['sale_start']) ?>
                                    <?php else : ?>
                                        <span class="tk-badge tk-badge-secondary"><?= $stateLabel[$t['state']] ?></span>
                                    <?php endif ?>
                                </div>
                            </div>
                            <?php if ($on) : ?>
                                <div class="tk-qty" data-max="<?= $max ?>">
                                    <button type="button" data-step="-1" aria-label="Kurangi">&minus;</button>
                                    <input type="number" name="qty[<?= (int) $t['id'] ?>]" value="0" min="0" max="<?= $max ?>" aria-label="Jumlah <?= esc($t['ticket_name']) ?>">
                                    <button type="button" data-step="1" aria-label="Tambah">+</button>
                                </div>
                            <?php else : ?>
                                <span class="tk-badge tk-badge-secondary"><?= $stateLabel[$t['state']] ?></span>
                            <?php endif ?>
                        </div>
                    <?php endforeach ?>

                    <div class="tk-total">
                        <div><div class="small text-muted">Estimasi subtotal</div><div class="small text-muted">Biaya admin dihitung saat checkout</div></div>
                        <div class="amount" id="estimate">Rp0</div>
                    </div>
                    <?php if (! $canBuy) : ?>
                        <div class="alert alert-warning small mt-3 mb-0">Pembelian hanya untuk akun Customer. Anda masuk sebagai <?= esc(\App\Libraries\Roles::label($role)) ?>.</div>
                    <?php elseif ($buyable === []) : ?>
                        <button class="btn btn-light-outline w-100 btn-lg mt-3" disabled>Tiket belum tersedia</button>
                    <?php else : ?>
                        <button class="btn btn-accent w-100 btn-lg mt-3" id="buyBtn" disabled>Beli Tiket</button>
                        <?php if (! session()->get('isLoggedIn')) : ?><div class="small text-muted text-center mt-2">Anda akan diminta masuk sebelum checkout.</div><?php endif ?>
                    <?php endif ?>
                </form>
            </div>
        </div>
    </div>

    <?php if ($related !== []) : ?>
        <section class="tk-section">
            <div class="tk-section-head"><h2>Acara serupa</h2></div>
            <div class="row g-4">
                <?php foreach ($related as $e) : ?><div class="col-12 col-sm-6 col-lg-4"><?= view('partials/event_card', ['e' => $e]) ?></div><?php endforeach ?>
            </div>
        </section>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(() => {
    const form = document.getElementById('buyForm');
    const fmt = n => 'Rp' + n.toLocaleString('id-ID');
    const update = () => {
        let total = 0, count = 0;
        form.querySelectorAll('.tk-qty').forEach(q => {
            const input = q.querySelector('input');
            const price = +q.closest('.tk-ticket').querySelector('[data-price]').dataset.price;
            const max = +q.dataset.max;
            let v = Math.max(0, Math.min(max, parseInt(input.value || 0, 10)));
            input.value = v;
            q.querySelector('[data-step="-1"]').disabled = v <= 0;
            q.querySelector('[data-step="1"]').disabled = v >= max;
            total += v * price; count += v;
        });
        document.getElementById('estimate').textContent = fmt(total);
        const btn = document.getElementById('buyBtn');
        if (btn) { btn.disabled = count === 0; btn.textContent = count ? `Beli ${count} Tiket` : 'Beli Tiket'; }
    };
    form.addEventListener('click', e => {
        const b = e.target.closest('[data-step]');
        if (!b) return;
        const input = b.parentElement.querySelector('input');
        input.value = (+input.value || 0) + (+b.dataset.step);
        update();
    });
    form.addEventListener('input', update);
    form.addEventListener('submit', () => form.querySelectorAll('.tk-qty input').forEach(i => { if (+i.value === 0) i.disabled = true; }));
    update();
})();
</script>
<?= $this->endSection() ?>

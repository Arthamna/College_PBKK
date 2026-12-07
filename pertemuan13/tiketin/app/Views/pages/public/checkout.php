<?= $this->extend('layouts/public') ?>
<?= $this->section('title') ?>Checkout<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $cfg = config(\Config\Tiketin::class); ?>
<div class="container pt-4">
    <nav class="small mb-3"><a href="<?= base_url('events/' . esc($event['slug'], 'url')) ?>" class="text-muted"><i class="bi bi-arrow-left"></i> Ubah pilihan tiket</a></nav>
    <h1 class="h3 fw-bold mb-1">Checkout</h1>
    <p class="text-muted">Lengkapi data pemesan dan peserta. Setelah booking dibuat, tiket direservasi selama <?= $cfg->paymentWindowMinutes ?> menit untuk pembayaran.</p>
    <?= $this->include('components/alerts') ?>

    <form method="post" action="<?= base_url('checkout/' . esc($event['slug'], 'url')) ?>" class="row g-4">
        <?= csrf_field() ?>
        <?php foreach ($quote['lines'] as $l) : ?><input type="hidden" name="qty[<?= $l['ticket_category_id'] ?>]" value="<?= $l['quantity'] ?>"><?php endforeach ?>
        <div class="col-lg-7">
            <div class="tk-panel mb-4">
                <h2 class="h5 fw-bold mb-3">Data pemesan</h2>
                <div class="row g-3">
                    <div class="col-12"><label class="form-label" for="buyer_name">Nama lengkap</label><input class="form-control" id="buyer_name" name="buyer_name" value="<?= esc(old('buyer_name', $buyer['fullname'] ?? '')) ?>" required></div>
                    <div class="col-md-7"><label class="form-label" for="buyer_email">Email</label><input class="form-control" type="email" id="buyer_email" name="buyer_email" value="<?= esc(old('buyer_email', $buyer['username'] ?? '')) ?>" required></div>
                    <div class="col-md-5"><label class="form-label" for="buyer_phone">Nomor HP</label><input class="form-control" id="buyer_phone" name="buyer_phone" inputmode="tel" value="<?= esc(old('buyer_phone', $buyer['phone'] ?? '')) ?>" required></div>
                </div>
            </div>

            <div class="tk-panel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 fw-bold mb-0">Data peserta</h2>
                    <button type="button" class="btn btn-sm btn-light-outline" id="copyBuyer">Isi peserta 1 dengan data pemesan</button>
                </div>
                <p class="small text-muted">Satu e-ticket diterbitkan untuk setiap peserta. Nama peserta dicetak pada tiket.</p>
                <?php $n = 0; foreach ($quote['lines'] as $l) : ?>
                    <?php for ($i = 0; $i < $l['quantity']; $i++) : $n++; ?>
                        <div class="border rounded-3 p-3 mb-3">
                            <div class="small fw-semibold mb-2 tk-ink">Peserta <?= $n ?> · <?= esc($l['ticket_name']) ?></div>
                            <div class="row g-2">
                                <div class="col-md-6"><input class="form-control attendee-name" name="attendees[<?= $l['ticket_category_id'] ?>][<?= $i ?>][name]" placeholder="Nama peserta" value="<?= esc(old("attendees.{$l['ticket_category_id']}.{$i}.name")) ?>" required></div>
                                <div class="col-md-6"><input class="form-control attendee-email" type="email" name="attendees[<?= $l['ticket_category_id'] ?>][<?= $i ?>][email]" placeholder="Email peserta (opsional)" value="<?= esc(old("attendees.{$l['ticket_category_id']}.{$i}.email")) ?>"></div>
                            </div>
                        </div>
                    <?php endfor ?>
                <?php endforeach ?>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="tk-panel tk-summary">
                <div class="d-flex gap-3 mb-3">
                    <img src="<?= poster_url($event['poster']) ?>" alt="" style="width:84px;height:64px;object-fit:cover;border-radius:10px">
                    <div>
                        <div class="fw-bold tk-ink"><?= esc($event['event_name']) ?></div>
                        <div class="small text-muted"><?= tgl($event['event_date']) ?> · <?= jam($event['start_time']) ?></div>
                        <div class="small text-muted"><?= esc($event['venue']) ?></div>
                    </div>
                </div>
                <h2 class="h6 fw-bold text-uppercase text-muted small mb-2">Ringkasan biaya</h2>
                <?php foreach ($quote['lines'] as $l) : ?>
                    <div class="tk-line"><span><?= esc($l['ticket_name']) ?> <span class="text-muted">× <?= $l['quantity'] ?></span></span><span><?= rupiah($l['subtotal']) ?></span></div>
                <?php endforeach ?>
                <div class="tk-line text-muted border-top mt-2 pt-2"><span>Subtotal</span><span><?= rupiah($quote['subtotal']) ?></span></div>
                <div class="tk-line text-muted"><span>Biaya admin</span><span><?= rupiah($quote['admin_fee']) ?></span></div>
                <?php if ($quote['discount']) : ?><div class="tk-line text-muted"><span>Diskon</span><span>-<?= rupiah($quote['discount']) ?></span></div><?php endif ?>
                <div class="tk-total"><span class="fw-semibold tk-ink">Total bayar</span><span class="amount"><?= rupiah($quote['total']) ?></span></div>
                <p class="small text-muted mt-2 mb-3">Harga dihitung ulang oleh server saat booking dibuat.</p>
                <button class="btn btn-accent btn-lg w-100" type="submit">Buat Pesanan</button>
            </div>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
document.getElementById('copyBuyer').addEventListener('click', () => {
    document.querySelector('.attendee-name').value = document.getElementById('buyer_name').value;
    document.querySelector('.attendee-email').value = document.getElementById('buyer_email').value;
});
</script>
<?= $this->endSection() ?>

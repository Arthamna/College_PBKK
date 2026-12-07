<?= $this->extend('layouts/public') ?>
<?= $this->section('title') ?>Pesan tiket acara favoritmu<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $icons = ['seminar' => 'easel2', 'konser' => 'music-note-beamed', 'pendidikan' => 'mortarboard', 'festival' => 'stars', 'komunitas' => 'people']; ?>
<div class="container pt-4">
    <?= $this->include('components/alerts') ?>
    <section class="tk-hero">
        <span class="tk-eyebrow mb-3"><i class="bi bi-lightning-charge-fill text-warning me-1"></i>Tiket resmi, QR langsung di akunmu</span>
        <h1 class="mb-3">Temukan acara seru dan amankan tiketmu dalam hitungan menit.</h1>
        <p class="lead mb-4">Seminar, konser, festival, dan kegiatan komunitas di sekitarmu. Pesan, bayar, lalu tunjukkan QR saat masuk.</p>
        <form class="tk-search" action="<?= base_url('events') ?>" method="get" role="search">
            <div class="seg">
                <label for="q">Cari acara</label>
                <input id="q" name="q" type="search" placeholder="Nama acara atau lokasi">
            </div>
            <div class="seg">
                <label for="category">Kategori</label>
                <select id="category" name="category">
                    <option value="">Semua kategori</option>
                    <?php foreach ($categories as $c) : ?><option value="<?= esc($c['slug']) ?>"><?= esc($c['category_name']) ?></option><?php endforeach ?>
                </select>
            </div>
            <div class="seg">
                <label for="when">Waktu</label>
                <select id="when" name="when">
                    <option value="">Kapan saja</option>
                    <option value="week">7 hari ke depan</option>
                    <option value="month">30 hari ke depan</option>
                </select>
            </div>
            <button class="tk-search-orb" type="submit" aria-label="Cari"><i class="bi bi-search"></i></button>
        </form>
    </section>

    <section class="tk-section" style="margin-top:32px">
        <div class="tk-chips">
            <a class="tk-chip active" href="<?= base_url('events') ?>"><i class="bi bi-grid"></i>Semua</a>
            <?php foreach ($categories as $c) : ?>
                <a class="tk-chip" href="<?= base_url('events?category=' . esc($c['slug'], 'url')) ?>"><i class="bi bi-<?= $icons[$c['slug']] ?? 'tag' ?>"></i><?= esc($c['category_name']) ?></a>
            <?php endforeach ?>
        </div>
    </section>

    <section class="tk-section" style="margin-top:32px">
        <div class="tk-section-head">
            <div>
                <h2>Acara terdekat</h2>
                <div class="text-muted">Jadwal paling dekat dari hari ini</div>
            </div>
            <a href="<?= base_url('events') ?>" class="fw-semibold">Lihat semua <i class="bi bi-arrow-right"></i></a>
        </div>
        <?php if ($upcoming === []) : ?>
            <div class="tk-empty"><i class="bi bi-calendar-x"></i><p class="mt-2 mb-0">Belum ada acara yang diterbitkan.</p></div>
        <?php endif ?>
        <div class="row g-4">
            <?php foreach ($upcoming as $e) : ?>
                <div class="col-12 col-sm-6 col-lg-3"><?= view('partials/event_card', ['e' => $e]) ?></div>
            <?php endforeach ?>
        </div>
    </section>

    <?php if ($popular !== []) : ?>
    <section class="tk-section">
        <div class="tk-section-head">
            <div>
                <h2>Paling diminati</h2>
                <div class="text-muted">Berdasarkan jumlah tiket terjual</div>
            </div>
        </div>
        <div class="row g-4">
            <?php foreach ($popular as $e) : ?>
                <div class="col-12 col-sm-6 col-lg-3"><?= view('partials/event_card', ['e' => $e]) ?></div>
            <?php endforeach ?>
        </div>
    </section>
    <?php endif ?>

    <section class="tk-section">
        <div class="row g-4">
            <?php foreach ([['search', 'Pilih acara', 'Cari berdasarkan nama, kategori, atau waktu.'], ['credit-card-2-front', 'Bayar aman', 'Pembayaran lewat Midtrans: VA, QRIS, atau e-wallet.'], ['qr-code', 'Masuk dengan QR', 'E-ticket PDF langsung tersedia di akunmu.']] as [$i, $t, $d]) : ?>
                <div class="col-md-4">
                    <div class="tk-panel h-100 d-flex gap-3">
                        <div class="tk-brand-mark flex-shrink-0" style="width:44px;height:44px;background:var(--tk-primary-soft);color:var(--tk-primary)"><i class="bi bi-<?= $i ?>"></i></div>
                        <div><div class="fw-bold tk-ink"><?= $t ?></div><div class="text-muted small"><?= $d ?></div></div>
                    </div>
                </div>
            <?php endforeach ?>
        </div>
    </section>
</div>
<?= $this->endSection() ?>

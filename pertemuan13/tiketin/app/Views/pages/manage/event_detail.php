<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $e = $event; $archived = $e['status'] === 'archived'; ?>
<div class="tk-page-head">
    <div>
        <a href="<?= base_url('manage-events') ?>" class="small text-muted"><i class="bi bi-arrow-left"></i> Acara</a>
        <h1 class="mt-1"><?= esc($e['event_name']) ?> <?= status_badge($e['status']) ?></h1>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if ($e['status'] === 'published') : ?><a class="btn btn-light-outline" target="_blank" href="<?= base_url('events/' . $e['slug']) ?>"><i class="bi bi-box-arrow-up-right me-1"></i>Lihat halaman publik</a><?php endif ?>
        <?php if (! $archived) : ?><a class="btn btn-light-outline" href="<?= base_url('manage-events/' . $e['id'] . '/edit') ?>"><i class="bi bi-pencil me-1"></i>Ubah</a><?php endif ?>
        <form method="post" action="<?= base_url('manage-events/' . $e['id'] . '/status') ?>" class="d-flex gap-2"><?= csrf_field() ?>
            <?php if ($e['status'] === 'draft') : ?><button name="status" value="published" class="btn btn-accent"><i class="bi bi-megaphone me-1"></i>Terbitkan</button><?php endif ?>
            <?php if ($e['status'] === 'published') : ?><button name="status" value="draft" class="btn btn-light-outline">Jadikan draft</button><?php endif ?>
            <?php if (! $archived) : ?><button name="status" value="archived" class="btn btn-light-outline text-danger" onclick="return confirm('Arsipkan acara ini? Acara arsip tidak tampil di katalog dan tidak bisa diubah.')"><i class="bi bi-archive me-1"></i>Arsipkan</button><?php endif ?>
        </form>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <div class="card h-100">
            <img src="<?= poster_url($e['poster']) ?>" alt="" class="card-img-top" style="aspect-ratio:4/3;object-fit:cover;border-radius:14px 14px 0 0">
            <div class="card-body small">
                <div class="mb-2"><i class="bi bi-tag me-2 text-primary"></i><?= esc($e['category_name']) ?></div>
                <div class="mb-2"><i class="bi bi-calendar3 me-2 text-primary"></i><?= tgl($e['event_date']) ?> · <?= jam($e['start_time']) ?> - <?= jam($e['end_time']) ?></div>
                <div class="mb-2"><i class="bi bi-geo-alt me-2 text-primary"></i><?= esc($e['venue']) ?>, <?= esc($e['address']) ?></div>
                <div class="text-muted">Slug: <span class="tk-code"><?= esc($e['slug']) ?></span></div>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card h-100" id="tiket">
            <div class="card-header"><h5 class="card-title">Kategori tiket</h5></div>
            <div class="table-responsive">
                <table class="tk-table">
                    <thead><tr><th>Kategori</th><th class="num">Harga</th><th class="num">Kuota</th><th class="num">Terjual</th><th class="num">Reservasi</th><th class="num">Sisa</th><th>Periode jual</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php if ($tickets === []) : ?><tr><td colspan="9" class="empty">Belum ada kategori tiket. Tambahkan minimal satu sebelum menerbitkan.</td></tr><?php endif ?>
                    <?php foreach ($tickets as $t) : ?>
                        <tr>
                            <td class="fw-semibold tk-ink"><?= esc($t['ticket_name']) ?><div class="small text-muted fw-normal">maks <?= $t['max_per_order'] ?> per akun</div></td>
                            <td class="num"><?= rupiah($t['price']) ?></td>
                            <td class="num"><?= $t['quota'] ?></td>
                            <td class="num"><?= $t['sold_qty'] ?></td>
                            <td class="num"><?= $t['reserved_qty'] ?></td>
                            <td class="num"><?= $t['available'] ?></td>
                            <td class="small text-muted"><?= tgl_jam($t['sale_start']) ?><br><?= tgl_jam($t['sale_end']) ?></td>
                            <td><?= status_badge($t['status']) ?></td>
                            <td><?php if (! $archived) : ?><button class="btn btn-sm btn-light-outline" type="button" data-bs-toggle="collapse" data-bs-target="#edit-<?= $t['id'] ?>">Ubah</button><?php endif ?></td>
                        </tr>
                        <?php if (! $archived) : ?>
                            <tr class="collapse" id="edit-<?= $t['id'] ?>"><td colspan="9" style="background:#F8FAFC">
                                <?= view('pages/manage/_ticket_form', ['t' => $t, 'eventId' => $e['id'], 'eventDate' => $e['event_date']]) ?>
                                <div class="small text-muted mt-2">Kuota tidak bisa lebih kecil dari <?= (int) $t['sold_qty'] + (int) $t['reserved_qty'] ?> (terjual ditambah sedang direservasi).</div>
                            </td></tr>
                        <?php endif ?>
                    <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <?php if (! $archived) : ?>
                <div class="card-body border-top">
                    <div class="fw-semibold tk-ink mb-2">Tambah kategori tiket</div>
                    <?= view('pages/manage/_ticket_form', ['t' => null, 'eventId' => $e['id'], 'eventDate' => $e['event_date']]) ?>
                </div>
            <?php endif ?>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card" id="petugas">
            <div class="card-header"><h5 class="card-title">Ticket Officer yang ditugaskan</h5></div>
            <ul class="list-group list-group-flush">
                <?php if ($officers === []) : ?><li class="list-group-item text-muted small">Belum ada petugas. Petugas tanpa penugasan tidak bisa memindai tiket acara ini.</li><?php endif ?>
                <?php foreach ($officers as $o) : ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <div><div class="fw-semibold tk-ink"><?= esc($o['fullname']) ?></div><div class="small text-muted"><?= esc($o['username']) ?> · sejak <?= tgl_jam($o['assigned_at']) ?></div></div>
                        <form method="post" action="<?= base_url('manage-events/' . $e['id'] . '/officers/' . $o['officer_id'] . '/delete') ?>"><?= csrf_field() ?><button class="btn btn-sm btn-light-outline text-danger">Lepas</button></form>
                    </li>
                <?php endforeach ?>
            </ul>
            <?php if ($available !== []) : ?>
                <form class="card-body border-top d-flex gap-2" method="post" action="<?= base_url('manage-events/' . $e['id'] . '/officers') ?>"><?= csrf_field() ?>
                    <select class="form-select" name="officer_id" required><option value="">Pilih Ticket Officer</option><?php foreach ($available as $o) : ?><option value="<?= $o['id'] ?>"><?= esc($o['fullname']) ?> (<?= esc($o['username']) ?>)</option><?php endforeach ?></select>
                    <button class="btn btn-primary">Tugaskan</button>
                </form>
            <?php endif ?>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h5 class="card-title">Pintasan</h5></div>
            <div class="list-group list-group-flush">
                <a class="list-group-item list-group-item-action" href="<?= base_url('transactions?event_id=' . $e['id']) ?>"><i class="bi bi-receipt me-2"></i>Transaksi acara ini</a>
                <a class="list-group-item list-group-item-action" href="<?= base_url('attendees?event_id=' . $e['id']) ?>"><i class="bi bi-people me-2"></i>Daftar peserta</a>
                <a class="list-group-item list-group-item-action" href="<?= base_url('reports?event_id=' . $e['id']) ?>"><i class="bi bi-bar-chart me-2"></i>Laporan penjualan dan kehadiran</a>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

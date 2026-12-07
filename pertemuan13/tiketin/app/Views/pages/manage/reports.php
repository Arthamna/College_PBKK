<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $q = array_filter(['event_id' => $filters['event_id'], 'from' => $filters['from'], 'to' => $filters['to']]); ?>
<div class="tk-page-head">
    <div><h1>Laporan</h1><div class="text-muted"><?= esc($label) ?></div></div>
    <div class="d-flex gap-2">
        <a class="btn btn-light-outline" href="<?= base_url('reports/export/' . $type . '/pdf?' . http_build_query($q)) ?>"><i class="bi bi-file-earmark-pdf me-1"></i>Unduh PDF</a>
        <a class="btn btn-primary" href="<?= base_url('reports/export/' . $type . '/xlsx?' . http_build_query($q)) ?>"><i class="bi bi-file-earmark-excel me-1"></i>Unduh Excel</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <?php foreach ([['Tiket terjual', number_format($summary['tickets_sold'], 0, ',', '.'), 'Periode pembayaran'], ['Pendapatan terverifikasi', rupiah($summary['revenue']), $summary['paid_bookings'] . ' booking Paid'], ['Peserta check-in', $summary['checked_in'] . ' / ' . $summary['tickets_issued'], 'Hadir dari e-ticket terbit']] as [$l, $v, $h]) : ?>
        <div class="col-md-4"><div class="tk-stat"><div class="label"><?= $l ?></div><div class="value"><?= $v ?></div><div class="hint"><?= esc($h) ?></div></div></div>
    <?php endforeach ?>
</div>

<ul class="nav nav-pills mb-3 gap-1">
    <?php foreach ($types as $k => $v) : ?>
        <li class="nav-item"><a class="nav-link <?= $k === $type ? 'active' : '' ?>" style="<?= $k === $type ? 'background:#123B72' : '' ?>" href="<?= base_url('reports?' . http_build_query($q + ['type' => $k])) ?>"><?= esc($v) ?></a></li>
    <?php endforeach ?>
</ul>
<?= view('pages/manage/_filter', ['action' => 'reports', 'events' => $events, 'filters' => $filters, 'hidden' => ['type' => $type]]) ?>
<div class="small text-muted mb-2">
    <?= ['sales' => 'Penjualan dihitung dari booking Paid. Periode memakai waktu pembayaran.', 'attendance' => 'Kehadiran dari e-ticket terbit. Periode memakai tanggal acara.', 'transactions' => 'Semua booking. Periode memakai tanggal booking.', 'attendees' => 'Semua e-ticket. Periode memakai tanggal acara.'][$type] ?>
</div>
<?= view('pages/manage/_report_table', ['report' => $report, 'linkCol' => $type === 'transactions' ? 0 : ($type === 'attendees' ? 6 : null)]) ?>
<?= $this->endSection() ?>

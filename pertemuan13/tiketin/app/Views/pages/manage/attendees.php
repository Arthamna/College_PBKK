<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="tk-page-head"><div><h1>Peserta</h1><div class="text-muted">E-ticket yang sudah terbit. Periode memakai tanggal acara.</div></div>
    <a class="btn btn-light-outline" href="<?= base_url('reports/export/attendees/xlsx?' . http_build_query(array_filter($filters))) ?>"><i class="bi bi-file-earmark-excel me-1"></i>Ekspor Excel</a></div>
<?= view('pages/manage/_filter', ['action' => 'attendees', 'events' => $events, 'filters' => $filters]) ?>
<?= view('pages/manage/_report_table', ['report' => $report, 'linkCol' => 6]) ?>
<?= $this->endSection() ?>

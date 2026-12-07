<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="tk-page-head"><div><h1>Transaksi</h1><div class="text-muted">Periode memakai tanggal booking.</div></div>
    <a class="btn btn-light-outline" href="<?= base_url('reports/export/transactions/xlsx?' . http_build_query(array_filter(['event_id' => $filters['event_id'], 'from' => $filters['from'], 'to' => $filters['to']]))) ?>"><i class="bi bi-file-earmark-excel me-1"></i>Ekspor Excel</a></div>
<?php ob_start(); ?>
<div><label class="form-label" for="f-status">Status</label>
    <select class="form-select" id="f-status" name="status"><option value="">Semua status</option>
        <?php foreach (['Pending', 'Paid', 'Expired', 'Cancelled', 'Refunded'] as $s) : ?><option <?= $filters['status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach ?>
    </select></div>
<?php $extra = ob_get_clean(); ?>
<?= view('pages/manage/_filter', ['action' => 'transactions', 'events' => $events, 'filters' => $filters, 'extra' => $extra]) ?>
<?= view('pages/manage/_report_table', ['report' => $report, 'linkCol' => 0]) ?>
<?= $this->endSection() ?>

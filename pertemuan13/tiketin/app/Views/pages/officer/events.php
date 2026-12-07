<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="tk-page-head"><div><h1>Check-in</h1><div class="text-muted">Pilih acara yang ditugaskan untuk mulai memindai.</div></div></div>
<?= view('pages/officer/_event_list', ['events' => $events]) ?>
<?= $this->endSection() ?>

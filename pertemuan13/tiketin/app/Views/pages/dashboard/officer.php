<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="tk-page-head">
    <div><h1>Halo, <?= esc($user['fullname']) ?></h1><div class="text-muted">Acara yang ditugaskan kepada Anda.</div></div>
    <a href="<?= base_url('checkin') ?>" class="btn btn-accent btn-lg"><i class="bi bi-qr-code-scan me-1"></i>Mulai check-in</a>
</div>
<?= view('pages/officer/_event_list', ['events' => $events]) ?>
<?= $this->endSection() ?>

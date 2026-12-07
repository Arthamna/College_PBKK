<?php if ($events === []) : ?>
    <div class="card"><div class="empty"><i class="bi bi-calendar-x"></i>Belum ada acara terbit yang ditugaskan kepada Anda. Hubungi Organizer.</div></div>
<?php endif ?>
<div class="row g-3">
    <?php foreach ($events as $e) : $pct = $e['stats']['issued'] ? round($e['stats']['used'] / $e['stats']['issued'] * 100) : 0; ?>
        <div class="col-md-6 col-xl-4">
            <a href="<?= base_url('checkin/' . $e['id']) ?>" class="card h-100 text-reset">
                <div class="card-body">
                    <div class="fw-bold tk-ink mb-1"><?= esc($e['event_name']) ?></div>
                    <div class="small text-muted mb-3"><i class="bi bi-calendar3 me-1"></i><?= tgl($e['event_date']) ?> · <?= jam($e['start_time']) ?> · <?= esc($e['venue']) ?></div>
                    <div class="d-flex justify-content-between small mb-1"><span>Kehadiran</span><span class="tk-num fw-semibold"><?= $e['stats']['used'] ?>/<?= $e['stats']['issued'] ?></span></div>
                    <div class="tk-progress"><span style="width:<?= $pct ?>%"></span></div>
                    <div class="btn btn-primary w-100 mt-3"><i class="bi bi-qr-code-scan me-1"></i>Buka pemindai</div>
                </div>
            </a>
        </div>
    <?php endforeach ?>
</div>

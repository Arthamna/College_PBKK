<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $isAdmin = is_role('admin'); ?>
<div class="tk-page-head">
    <div>
        <h1>Halo, <?= esc($user['fullname']) ?></h1>
        <div class="text-muted"><?= $isAdmin ? 'Ringkasan seluruh acara di Tiketin.' : 'Ringkasan acara yang Anda kelola.' ?></div>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= base_url('reports') ?>" class="btn btn-light-outline"><i class="bi bi-file-earmark-bar-graph me-1"></i>Laporan</a>
        <a href="<?= base_url('manage-events/new') ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Buat acara</a>
    </div>
</div>

<?php if ($reviews > 0) : ?>
    <div class="alert alert-warning d-flex justify-content-between align-items-center">
        <span><i class="bi bi-exclamation-triangle me-2"></i><?= $reviews ?> pembayaran menunggu tinjauan Admin.</span>
        <a href="<?= base_url('payment-reviews') ?>" class="btn btn-sm btn-accent">Tinjau</a>
    </div>
<?php endif ?>

<div class="row g-3 mb-4">
    <?php foreach ([
        ['ticket-perforated', 'Tiket terjual', number_format($summary['tickets_sold'], 0, ',', '.'), $summary['paid_bookings'] . ' transaksi lunas'],
        ['cash-stack', 'Pendapatan terverifikasi', rupiah($summary['revenue']), 'Dari booking berstatus Paid'],
        ['person-check', 'Peserta check-in', number_format($summary['checked_in'], 0, ',', '.'), 'dari ' . $summary['tickets_issued'] . ' e-ticket terbit'],
        ['calendar-event', 'Acara terbit', $summary['events_published'], $summary['events_total'] . ' acara total · ' . $summary['pending_bookings'] . ' booking pending'],
    ] as [$icon, $label, $value, $hint]) : ?>
        <div class="col-sm-6 col-xl-3">
            <div class="tk-stat">
                <div class="d-flex justify-content-between"><div class="label"><?= $label ?></div><span class="icon"><i class="bi bi-<?= $icon ?>"></i></span></div>
                <div class="value"><?= $value ?></div>
                <div class="hint"><?= esc($hint) ?></div>
            </div>
        </div>
    <?php endforeach ?>
</div>

<div class="row g-3">
    <div class="col-xl-7">
        <div class="card h-100">
            <div class="card-header"><h5 class="card-title">Pendapatan 14 hari terakhir</h5></div>
            <div class="card-body"><canvas id="salesChart" height="120" aria-label="Grafik pendapatan harian"></canvas></div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card h-100">
            <div class="card-header"><h5 class="card-title">Acara terbit</h5></div>
            <div class="card-body">
                <?php if ($events === []) : ?><div class="empty"><i class="bi bi-calendar-x"></i>Belum ada acara terbit.</div><?php endif ?>
                <?php foreach ($events as $e) : $pct = $e['quota'] ? round($e['sold'] / $e['quota'] * 100) : 0; ?>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small"><a class="fw-semibold tk-ink" href="<?= base_url('manage-events/' . $e['id']) ?>"><?= esc($e['event_name']) ?></a><span class="tk-num text-muted"><?= $e['sold'] ?>/<?= $e['quota'] ?> · <?= $e['checked_in'] ?> hadir</span></div>
                        <div class="tk-progress mt-1"><span style="width:<?= $pct ?>%"></span></div>
                    </div>
                <?php endforeach ?>
            </div>
        </div>
    </div>
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center"><h5 class="card-title">Transaksi terbaru</h5><a href="<?= base_url('transactions') ?>" class="small fw-semibold">Lihat semua</a></div>
            <div class="table-responsive">
                <table class="tk-table">
                    <thead><tr><th>Kode</th><th>Acara</th><th>Pemesan</th><th>Tanggal</th><th>Status</th><th class="num">Total</th></tr></thead>
                    <tbody>
                    <?php if ($recent === []) : ?><tr><td colspan="6" class="empty">Belum ada transaksi.</td></tr><?php endif ?>
                    <?php foreach ($recent as $b) : ?>
                        <tr>
                            <td><a href="<?= base_url('transactions/' . $b['booking_code']) ?>" class="tk-code"><?= esc($b['booking_code']) ?></a></td>
                            <td><?= esc($b['event_name']) ?></td>
                            <td><?= esc($b['customer_name']) ?></td>
                            <td class="text-muted"><?= tgl_jam($b['booking_date']) ?></td>
                            <td><?= status_badge($b['status']) ?></td>
                            <td class="num"><?= rupiah($b['total_amount']) ?></td>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('javascript') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(() => {
    const data = <?= json_encode($daily) ?>;
    new Chart(document.getElementById('salesChart'), {
        type: 'bar',
        data: {
            labels: data.map(d => new Date(d.date).toLocaleDateString('id-ID', { day: 'numeric', month: 'short' })),
            datasets: [{ label: 'Pendapatan', data: data.map(d => d.revenue), backgroundColor: '#2563EB', borderRadius: 6, maxBarThickness: 28 }]
        },
        options: {
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => 'Rp' + c.parsed.y.toLocaleString('id-ID') } } },
            scales: { y: { beginAtZero: true, ticks: { callback: v => 'Rp' + (v / 1000).toLocaleString('id-ID') + 'rb' }, grid: { color: '#E2E8F0' } }, x: { grid: { display: false } } }
        }
    });
})();
</script>
<?= $this->endSection() ?>

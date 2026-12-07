<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="tk-page-head">
    <div><h1>Acara</h1><div class="text-muted"><?= is_role('admin') ? 'Semua acara di Tiketin.' : 'Acara milik Anda.' ?></div></div>
    <a href="<?= base_url('manage-events/new') ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Buat acara</a>
</div>
<div class="d-flex gap-2 mb-3 flex-wrap">
    <?php foreach (['' => 'Semua', 'draft' => 'Draft', 'published' => 'Terbit', 'archived' => 'Arsip'] as $k => $v) : ?>
        <a href="<?= base_url('manage-events' . ($k ? '?status=' . $k : '')) ?>" class="btn btn-sm <?= $status === $k ? 'btn-primary' : 'btn-light-outline' ?>"><?= $v ?></a>
    <?php endforeach ?>
</div>
<div class="tk-table-wrap">
    <table class="tk-table">
        <thead><tr><th>Acara</th><th>Kategori</th><th>Tanggal</th><?php if (is_role('admin')) : ?><th>Organizer</th><?php endif ?><th class="num">Terjual / Kuota</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php if ($events === []) : ?><tr><td colspan="7" class="empty"><i class="bi bi-calendar-plus"></i>Belum ada acara.</td></tr><?php endif ?>
        <?php foreach ($events as $e) : ?>
            <tr>
                <td><div class="d-flex align-items-center gap-2"><img src="<?= poster_url($e['poster']) ?>" alt="" style="width:52px;height:40px;object-fit:cover;border-radius:6px"><a class="fw-semibold tk-ink" href="<?= base_url('manage-events/' . $e['id']) ?>"><?= esc($e['event_name']) ?></a></div></td>
                <td><?= esc($e['category_name']) ?></td>
                <td><?= tgl($e['event_date']) ?></td>
                <?php if (is_role('admin')) : ?><td><?= esc($e['organizer_name']) ?></td><?php endif ?>
                <td class="num"><?= (int) $e['sold'] ?> / <?= (int) $e['quota'] ?></td>
                <td><?= status_badge($e['status']) ?></td>
                <td class="text-end"><a class="btn btn-sm btn-light-outline" href="<?= base_url('manage-events/' . $e['id']) ?>">Kelola</a></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
<?= $this->endSection() ?>

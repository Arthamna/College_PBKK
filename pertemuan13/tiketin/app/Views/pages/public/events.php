<?= $this->extend('layouts/public') ?>
<?= $this->section('title') ?>Jelajahi acara<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container pt-4">
    <?= $this->include('components/alerts') ?>
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
            <h1 class="h3 fw-bold mb-1">Jelajahi acara</h1>
            <div class="text-muted"><?= count($events) ?> acara ditemukan<?= $filters['q'] !== '' ? ' untuk "' . esc($filters['q']) . '"' : '' ?></div>
        </div>
        <form class="d-flex gap-2 flex-grow-1 flex-md-grow-0" method="get" action="<?= base_url('events') ?>">
            <?php if ($filters['category']) : ?><input type="hidden" name="category" value="<?= esc($filters['category']) ?>"><?php endif ?>
            <input class="form-control" type="search" name="q" value="<?= esc($filters['q']) ?>" placeholder="Cari nama acara atau lokasi" style="min-width:260px">
            <select class="form-select" name="when" style="max-width:180px" onchange="this.form.submit()">
                <option value="">Kapan saja</option>
                <option value="week" <?= $filters['when'] === 'week' ? 'selected' : '' ?>>7 hari ke depan</option>
                <option value="month" <?= $filters['when'] === 'month' ? 'selected' : '' ?>>30 hari ke depan</option>
            </select>
            <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i></button>
        </form>
    </div>

    <div class="tk-chips mb-4">
        <?php $base = array_filter(['q' => $filters['q'], 'when' => $filters['when']]); ?>
        <a class="tk-chip <?= $filters['category'] === '' ? 'active' : '' ?>" href="<?= base_url('events') . ($base ? '?' . http_build_query($base) : '') ?>">Semua</a>
        <?php foreach ($categories as $c) : ?>
            <a class="tk-chip <?= $filters['category'] === $c['slug'] ? 'active' : '' ?>" href="<?= base_url('events?' . http_build_query($base + ['category' => $c['slug']])) ?>"><?= esc($c['category_name']) ?></a>
        <?php endforeach ?>
    </div>

    <?php if ($events === []) : ?>
        <div class="tk-empty"><i class="bi bi-search"></i><p class="mt-2 mb-1 fw-semibold tk-ink">Acara tidak ditemukan</p><p class="text-muted mb-3">Coba kata kunci atau kategori lain.</p><a href="<?= base_url('events') ?>" class="btn btn-light-outline">Reset filter</a></div>
    <?php endif ?>
    <div class="row g-4">
        <?php foreach ($events as $e) : ?>
            <div class="col-12 col-sm-6 col-lg-4 col-xl-3"><?= view('partials/event_card', ['e' => $e]) ?></div>
        <?php endforeach ?>
    </div>
</div>
<?= $this->endSection() ?>

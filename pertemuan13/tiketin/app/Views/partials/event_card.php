<?php
/** @var array $e */
$months = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$ts     = strtotime($e['event_date']);
$soldOut = $e['min_price'] === null || (int) $e['available'] <= 0;
?>
<a href="<?= base_url('events/' . esc($e['slug'], 'url')) ?>" class="tk-card">
    <div class="tk-card-photo">
        <img src="<?= poster_url($e['poster']) ?>" alt="Poster <?= esc($e['event_name']) ?>" loading="lazy">
        <div class="tk-date"><span class="d"><?= date('j', $ts) ?></span><span class="m"><?= $months[(int) date('n', $ts)] ?></span></div>
        <span class="tk-cat"><?= esc($e['category_name']) ?></span>
        <?php if ($soldOut) : ?><div class="tk-soldout">Tiket tidak tersedia</div><?php endif ?>
    </div>
    <div class="tk-card-body">
        <h3 class="tk-card-title"><?= esc($e['event_name']) ?></h3>
        <div class="tk-meta"><i class="bi bi-calendar3"></i><?= tgl($e['event_date']) ?> · <?= jam($e['start_time']) ?></div>
        <div class="tk-meta"><i class="bi bi-geo-alt"></i><span class="text-truncate"><?= esc($e['venue']) ?></span></div>
        <div class="tk-card-foot">
            <div>
                <span class="tk-from">Mulai dari</span>
                <span class="tk-price"><?= $e['min_price'] !== null ? rupiah($e['min_price']) : '-' ?></span>
            </div>
            <span class="btn btn-sm <?= $soldOut ? 'btn-light-outline' : 'btn-primary' ?>"><?= $soldOut ? 'Lihat' : 'Beli Tiket' ?></span>
        </div>
    </div>
</a>

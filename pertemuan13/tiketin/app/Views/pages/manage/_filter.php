<?php
/** Filter acara dan periode. $action = path, $extra = HTML tambahan di dalam form. */
?>
<form class="tk-filter" method="get" action="<?= base_url($action) ?>">
    <?php foreach (($hidden ?? []) as $k => $v) : ?><input type="hidden" name="<?= esc($k) ?>" value="<?= esc($v) ?>"><?php endforeach ?>
    <div><label class="form-label" for="f-event">Acara</label>
        <select class="form-select" id="f-event" name="event_id">
            <option value="">Semua acara</option>
            <?php foreach ($events as $ev) : ?><option value="<?= $ev['id'] ?>" <?= (int) $filters['event_id'] === (int) $ev['id'] ? 'selected' : '' ?>><?= esc($ev['event_name']) ?></option><?php endforeach ?>
        </select></div>
    <div><label class="form-label" for="f-from">Dari tanggal</label><input type="date" class="form-control" id="f-from" name="from" value="<?= esc($filters['from'] ?? '') ?>"></div>
    <div><label class="form-label" for="f-to">Sampai tanggal</label><input type="date" class="form-control" id="f-to" name="to" value="<?= esc($filters['to'] ?? '') ?>"></div>
    <?= $extra ?? '' ?>
    <div class="d-flex gap-2"><button class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Terapkan</button><a class="btn btn-light-outline" href="<?= base_url($action) . (isset($hidden['type']) ? '?type=' . esc($hidden['type'], 'url') : '') ?>">Reset</a></div>
</form>

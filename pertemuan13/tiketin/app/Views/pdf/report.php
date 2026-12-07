<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title><?= esc($title) ?></title>
<style>
    @page { margin: 24px 26px; }
    body { font-family: 'DejaVu Sans', sans-serif; color: #0F172A; font-size: 9px; }
    h1 { font-size: 16px; color: #123B72; margin: 0; }
    .brand { color: #123B72; font-weight: bold; font-size: 11px; letter-spacing: .5px; }
    .brand span { color: #F59E0B; }
    .meta { color: #64748B; margin: 3px 0 12px; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #123B72; color: #fff; text-align: left; padding: 6px; font-size: 8.5px; }
    td { padding: 5px 6px; border-bottom: 1px solid #E2E8F0; }
    tr:nth-child(even) td { background: #F8FAFC; }
    .num { text-align: right; }
    .totals { margin-top: 12px; }
    .totals td { border: 0; padding: 2px 6px; font-weight: bold; }
</style>
</head>
<body>
    <div class="brand">TIKETIN<span>.</span></div>
    <h1><?= esc($title) ?></h1>
    <div class="meta"><?= esc($filter) ?> &middot; Dibuat <?= date('d/m/Y H:i') ?></div>
    <table>
        <thead><tr><?php foreach ($report['columns'] as $i => $c) : ?><th class="<?= in_array($i, $report['money'], true) ? 'num' : '' ?>"><?= esc($c) ?></th><?php endforeach ?></tr></thead>
        <tbody>
        <?php if ($report['rows'] === []) : ?>
            <tr><td colspan="<?= count($report['columns']) ?>">Tidak ada data untuk filter ini.</td></tr>
        <?php endif ?>
        <?php foreach ($report['rows'] as $row) : ?>
            <tr><?php foreach ($row as $i => $v) : ?><td class="<?= in_array($i, $report['money'], true) || is_int($v) ? 'num' : '' ?>"><?= in_array($i, $report['money'], true) ? rupiah($v) : esc((string) $v) ?></td><?php endforeach ?></tr>
        <?php endforeach ?>
        </tbody>
    </table>
    <table class="totals" style="width:auto">
        <?php foreach ($report['totals'] as $label => $value) : ?>
            <tr><td><?= esc($label) ?></td><td class="num"><?= str_contains(strtolower($label), 'pendapatan') || str_contains(strtolower($label), 'total') ? rupiah($value) : esc((string) $value) ?></td></tr>
        <?php endforeach ?>
    </table>
</body>
</html>

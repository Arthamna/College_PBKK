<div class="tk-table-wrap">
    <table class="tk-table">
        <thead><tr><?php foreach ($report['columns'] as $i => $c) : ?><th class="<?= in_array($i, $report['money'], true) ? 'num' : '' ?>"><?= esc($c) ?></th><?php endforeach ?></tr></thead>
        <tbody>
        <?php if ($report['rows'] === []) : ?><tr><td colspan="<?= count($report['columns']) ?>" class="empty"><i class="bi bi-inbox"></i>Tidak ada data untuk filter ini.</td></tr><?php endif ?>
        <?php foreach ($report['rows'] as $row) : ?>
            <tr>
                <?php foreach ($row as $i => $v) : ?>
                    <?php if (in_array($i, $report['money'], true)) : ?>
                        <td class="num"><?= rupiah($v) ?></td>
                    <?php elseif (in_array((string) $v, ['Pending', 'Paid', 'Expired', 'Cancelled', 'Refunded', 'Valid', 'Used'], true)) : ?>
                        <td><?= status_badge((string) $v) ?></td>
                    <?php elseif (($linkCol ?? null) === $i) : ?>
                        <td><a class="tk-code" href="<?= base_url('transactions/' . esc($v, 'url')) ?>"><?= esc($v) ?></a></td>
                    <?php else : ?>
                        <td class="<?= is_int($v) ? 'num' : '' ?>"><?= esc((string) $v) ?></td>
                    <?php endif ?>
                <?php endforeach ?>
            </tr>
        <?php endforeach ?>
        </tbody>
        <?php if ($report['totals'] !== []) : ?>
            <tfoot><tr><td colspan="<?= count($report['columns']) ?>">
                <?php foreach ($report['totals'] as $label => $value) : ?>
                    <span class="me-4"><?= esc($label) ?>: <span class="tk-num"><?= str_contains(strtolower($label), 'pendapatan') || str_contains(strtolower($label), 'total') ? rupiah($value) : number_format((int) $value, 0, ',', '.') ?></span></span>
                <?php endforeach ?>
            </td></tr></tfoot>
        <?php endif ?>
    </table>
</div>

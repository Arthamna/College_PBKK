<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="tk-page-head"><div><h1>Tinjauan Pembayaran</h1><div class="text-muted">Pembayaran sukses yang datang setelah booking kedaluwarsa atau dibayar ganda. Penerbitan tiket ditahan sampai ada keputusan.</div></div></div>
<div class="tk-table-wrap">
    <table class="tk-table">
        <thead><tr><th>Booking</th><th>Acara</th><th>Pembayaran</th><th class="num">Nominal</th><th>Alasan</th><th>Status</th><th>Tindakan</th></tr></thead>
        <tbody>
        <?php if ($reviews === []) : ?><tr><td colspan="7" class="empty"><i class="bi bi-check2-circle"></i>Tidak ada pembayaran yang perlu ditinjau.</td></tr><?php endif ?>
        <?php foreach ($reviews as $r) : ?>
            <tr>
                <td><a class="tk-code" href="<?= base_url('transactions/' . $r['booking_code']) ?>"><?= esc($r['booking_code']) ?></a><div class="small text-muted"><?= esc($r['customer_name']) ?> · <?= status_badge($r['booking_status']) ?></div></td>
                <td><?= esc($r['event_name']) ?></td>
                <td class="small"><span class="tk-code"><?= esc($r['payment_reference']) ?></span><div class="text-muted">dibayar <?= tgl_jam($r['paid_at']) ?></div></td>
                <td class="num"><?= rupiah($r['total_amount']) ?></td>
                <td class="small" style="max-width:280px"><?= esc($r['reason']) ?></td>
                <td><?= status_badge($r['status']) ?><?php if ($r['resolver']) : ?><div class="small text-muted"><?= esc($r['resolver']) ?></div><?php endif ?></td>
                <td>
                    <?php if ($r['status'] === 'open') : ?>
                        <form method="post" action="<?= base_url('payment-reviews/' . $r['id']) ?>" class="d-grid gap-1" style="min-width:200px"><?= csrf_field() ?>
                            <input class="form-control form-control-sm" name="note" placeholder="Catatan (opsional)">
                            <?php if ($r['booking_status'] !== 'Paid') : ?><button name="action" value="approve" class="btn btn-sm btn-primary">Terbitkan tiket bila stok ada</button><?php endif ?>
                            <button name="action" value="refund" class="btn btn-sm btn-light-outline">Tandai refund manual</button>
                        </form>
                    <?php else : ?><span class="small text-muted"><?= esc($r['resolution_note'] ?? '') ?></span><?php endif ?>
                </td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
<?= $this->endSection() ?>

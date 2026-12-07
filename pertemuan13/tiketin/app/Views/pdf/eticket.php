<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>E-Ticket Tiketin</title>
<style>
    @page { margin: 28px 32px; }
    body { font-family: 'DejaVu Sans', sans-serif; color: #0F172A; font-size: 11px; }
    .ticket { border: 1px solid #CBD5E1; border-radius: 12px; margin-bottom: 22px; page-break-inside: avoid; }
    .head { background: #123B72; color: #fff; padding: 14px 18px; border-radius: 12px 12px 0 0; }
    .brand { font-size: 16px; font-weight: bold; letter-spacing: .5px; }
    .brand span { color: #F59E0B; }
    .head .code { float: right; font-size: 11px; margin-top: 3px; }
    .body { padding: 16px 18px; }
    table { width: 100%; border-collapse: collapse; }
    td { vertical-align: top; }
    .event { font-size: 17px; font-weight: bold; margin: 0 0 4px; color: #123B72; }
    .muted { color: #64748B; }
    .label { color: #64748B; font-size: 9px; text-transform: uppercase; letter-spacing: .6px; margin-top: 10px; }
    .value { font-size: 12px; font-weight: bold; }
    .qr { text-align: center; width: 190px; border-left: 1px dashed #CBD5E1; padding-left: 14px; }
    .qr img { width: 170px; height: 170px; }
    .tcode { font-family: 'DejaVu Sans Mono', monospace; font-size: 13px; font-weight: bold; letter-spacing: 1px; }
    .status { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 9px; font-weight: bold; background: #DBEAFE; color: #1E40AF; }
    .status.used { background: #DCFCE7; color: #166534; }
    .foot { border-top: 1px solid #E2E8F0; padding: 9px 18px; font-size: 9px; color: #64748B; }
</style>
</head>
<body>
<?php foreach ($tickets as $t) : ?>
    <div class="ticket">
        <div class="head">
            <span class="code">Booking <?= esc($t['booking_code']) ?></span>
            <div class="brand">TIKETIN<span>.</span></div>
        </div>
        <div class="body">
            <table>
                <tr>
                    <td>
                        <p class="event"><?= esc($t['event_name']) ?></p>
                        <div class="muted"><?= esc($t['venue']) ?> &middot; <?= esc($t['address']) ?></div>

                        <table style="margin-top:6px">
                            <tr>
                                <td style="width:50%">
                                    <div class="label">Peserta</div>
                                    <div class="value"><?= esc($t['attendee_name']) ?></div>
                                </td>
                                <td>
                                    <div class="label">Kategori</div>
                                    <div class="value"><?= esc($t['ticket_name']) ?></div>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <div class="label">Tanggal</div>
                                    <div class="value"><?= tgl($t['event_date']) ?></div>
                                </td>
                                <td>
                                    <div class="label">Waktu</div>
                                    <div class="value"><?= jam($t['start_time']) ?> - <?= jam($t['end_time']) ?> WIB</div>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <div class="label">Nomor Tiket</div>
                                    <div class="tcode"><?= esc($t['ticket_code']) ?></div>
                                </td>
                                <td>
                                    <div class="label">Status</div>
                                    <span class="status <?= $t['status'] === 'Used' ? 'used' : '' ?>"><?= esc($t['status']) ?></span>
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td class="qr">
                        <img src="<?= $t['qr'] ?>" alt="QR">
                        <div class="muted" style="font-size:9px">Tunjukkan QR ini kepada petugas</div>
                    </td>
                </tr>
            </table>
        </div>
        <div class="foot">Satu tiket berlaku untuk satu peserta dan satu kali check-in. Jangan bagikan QR ini. Dicetak <?= date('d/m/Y H:i') ?>.</div>
    </div>
<?php endforeach ?>
</body>
</html>

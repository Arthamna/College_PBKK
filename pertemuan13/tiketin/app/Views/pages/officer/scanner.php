<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="tk-scanner">
    <a href="<?= base_url('checkin') ?>" class="small text-muted"><i class="bi bi-arrow-left"></i> Ganti acara</a>
    <h1 class="h4 fw-bold mt-1 mb-0"><?= esc($event['event_name']) ?></h1>
    <div class="small text-muted mb-3"><?= tgl($event['event_date']) ?> · <?= esc($event['venue']) ?></div>

    <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="small fw-semibold">Kehadiran <span class="tk-num" id="statText"><?= $stats['used'] ?>/<?= $stats['issued'] ?></span></span>
        <button class="btn btn-sm btn-light-outline" id="toggleCam" type="button"><i class="bi bi-camera-video me-1"></i>Nyalakan kamera</button>
    </div>
    <div id="reader" class="mb-3"></div>
    <div class="small text-muted mb-3" id="camHint">Kamera butuh HTTPS atau localhost. Bila kamera tidak tersedia, ketik kode tiket di bawah.</div>

    <div id="result" class="tk-result mb-3" role="status" aria-live="polite"></div>

    <form id="manualForm" class="d-flex gap-2 mb-4" autocomplete="off">
        <input class="form-control form-control-lg" id="manualToken" placeholder="Kode tiket (TKT-...) atau token QR" aria-label="Kode tiket">
        <button class="btn btn-primary btn-lg">Cek</button>
    </form>

    <div class="card">
        <div class="card-header"><h5 class="card-title">Riwayat pemindaian</h5></div>
        <ul class="list-group list-group-flush" id="history">
            <?php if ($history === []) : ?><li class="list-group-item small text-muted">Belum ada pemindaian.</li><?php endif ?>
            <?php foreach ($history as $h) : ?>
                <li class="list-group-item d-flex justify-content-between small">
                    <div><div class="fw-semibold"><?= esc($h['attendee_name'] ?? 'Tidak dikenal') ?></div><div class="text-muted"><?= esc($h['ticket_code'] ?? $h['scanned_value']) ?> · <?= esc($h['officer_name']) ?></div></div>
                    <div class="text-end"><?= status_badge($h['status']) ?><div class="text-muted"><?= date('H:i:s', strtotime($h['checkin_time'])) ?></div></div>
                </li>
            <?php endforeach ?>
        </ul>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('javascript') ?>
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
(() => {
    const validateUrl = <?= json_encode(base_url('checkin/' . $event['id'] . '/validate')) ?>;
    const historyUrl = <?= json_encode(base_url('checkin/' . $event['id'] . '/history')) ?>;
    const meta = document.querySelector('meta[name="csrf-token"]');
    const csrfName = <?= json_encode(csrf_token()) ?>;
    const csrfHeader = <?= json_encode(csrf_header()) ?>;
    const result = document.getElementById('result');
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    let busy = false, last = '', lastAt = 0, scanner = null;

    async function check(token) {
        token = token.trim();
        if (!token || busy) return;
        if (token === last && Date.now() - lastAt < 3000) return; // abaikan frame berulang dari QR yang sama
        busy = true; last = token; lastAt = Date.now();
        try {
            const res = await fetch(validateUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', [csrfHeader]: meta.content },
                body: JSON.stringify({ token, [csrfName]: meta.content })
            });
            const data = await res.json();
            if (data.csrf) meta.content = data.csrf;
            show(data);
            if (data.stats) document.getElementById('statText').textContent = `${data.stats.used}/${data.stats.issued}`;
            refreshHistory();
        } catch (e) {
            show({ ok: false, message: 'Koneksi gagal. Pindai ulang.' });
        } finally {
            busy = false;
        }
    }

    function show(data) {
        const t = data.ticket;
        result.className = 'tk-result ' + (data.ok ? 'ok' : 'bad');
        result.innerHTML = `<div class="big"><i class="bi bi-${data.ok ? 'check-circle-fill' : 'x-octagon-fill'} me-2"></i>${data.ok ? 'DITERIMA' : 'DITOLAK'}</div>
            <div class="fw-semibold">${esc(data.message)}</div>
            ${t ? `<div class="mt-2">${esc(t.attendee_name)} · ${esc(t.ticket_name)}<br><span class="tk-code">${esc(t.ticket_code)}</span></div>` : ''}`;
        if (navigator.vibrate) navigator.vibrate(data.ok ? 80 : [60, 60, 60]);
    }

    async function refreshHistory() {
        const res = await fetch(historyUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const data = await res.json();
        document.getElementById('history').innerHTML = data.history.map(h => `
            <li class="list-group-item d-flex justify-content-between small">
                <div><div class="fw-semibold">${esc(h.attendee_name || 'Tidak dikenal')}</div><div class="text-muted">${esc(h.ticket_code || h.scanned_value)} · ${esc(h.officer_name)} ${h.reason ? '· ' + esc(h.reason) : ''}</div></div>
                <div class="text-end"><span class="tk-badge tk-badge-${h.status === 'accepted' ? 'success' : 'danger'}">${h.status === 'accepted' ? 'Diterima' : 'Ditolak'}</span><div class="text-muted">${esc(h.checkin_time.slice(11))}</div></div>
            </li>`).join('') || '<li class="list-group-item small text-muted">Belum ada pemindaian.</li>';
    }

    document.getElementById('manualForm').addEventListener('submit', e => {
        e.preventDefault();
        last = '';
        check(document.getElementById('manualToken').value);
        document.getElementById('manualToken').value = '';
    });

    const toggle = document.getElementById('toggleCam');
    toggle.addEventListener('click', async () => {
        if (scanner) {
            await scanner.stop(); scanner = null;
            toggle.innerHTML = '<i class="bi bi-camera-video me-1"></i>Nyalakan kamera';
            return;
        }
        if (!window.Html5Qrcode) { show({ ok: false, message: 'Library pemindai gagal dimuat.' }); return; }
        scanner = new Html5Qrcode('reader');
        try {
            await scanner.start({ facingMode: 'environment' }, { fps: 10, qrbox: { width: 240, height: 240 } }, text => check(text));
            toggle.innerHTML = '<i class="bi bi-camera-video-off me-1"></i>Matikan kamera';
            document.getElementById('camHint').textContent = 'Arahkan kamera ke QR pada e-ticket.';
        } catch (err) {
            scanner = null;
            show({ ok: false, message: 'Kamera tidak bisa dibuka: ' + err + '. Gunakan HTTPS dan izinkan akses kamera.' });
        }
    });
})();
</script>
<?= $this->endSection() ?>

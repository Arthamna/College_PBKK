<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Akses ditolak · Tiketin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/tiketin.css') ?>" rel="stylesheet">
</head>
<body class="tk-public d-flex align-items-center" style="min-height:100vh">
    <div class="container" style="max-width:520px">
        <div class="tk-auth-card text-center">
            <div style="font-size:28px;font-weight:700;color:var(--tk-primary)">403</div>
            <h1 style="font-size:20px;font-weight:600" class="mt-1">Akses ditolak</h1>
            <p class="text-muted mt-2"><?= esc($message ?? 'Peran akun Anda tidak memiliki akses ke halaman ini.') ?></p>
            <div class="d-flex gap-2 justify-content-center">
                <a href="<?= base_url('dashboard') ?>" class="btn btn-primary">Ke dashboard</a>
                <a href="<?= base_url('events') ?>" class="btn btn-light-outline">Katalog acara</a>
            </div>
        </div>
    </div>
</body>
</html>

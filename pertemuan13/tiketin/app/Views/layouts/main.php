<!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
	<meta name="csrf-token" content="<?= csrf_hash() ?>">
	<title><?= esc($title ?? 'Dashboard') ?> · Tiketin</title>
	<link rel="shortcut icon" href="<?= base_url('favicon.ico') ?>" />
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
	<!-- Tema dasar CI4-StarterPanel (AdminKit + Bootstrap 5), lalu token Tiketin -->
	<link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
	<link href="<?= base_url('assets/css/panel.css') ?>" rel="stylesheet">
	<script src="<?= base_url('assets/js/app.js') ?>"></script>
	<?= $this->renderSection('head'); ?>
</head>

<body data-theme="light">
	<div class="wrapper">
		<?= $this->include('layouts/sidebar'); ?>
		<div class="main">
			<?= $this->include('layouts/header'); ?>
			<main class="content">
				<div class="container-fluid p-0">
					<?= $this->include('components/alerts'); ?>
					<?= $this->renderSection('content'); ?>
				</div>
			</main>
			<?= $this->include('layouts/footer'); ?>
		</div>
	</div>
	<?= $this->renderSection('javascript'); ?>
</body>
</html>

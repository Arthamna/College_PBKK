<nav class="navbar navbar-expand navbar-light navbar-bg">
    <a class="sidebar-toggle js-sidebar-toggle" aria-label="Buka tutup menu">
        <i class="hamburger align-self-center"></i>
    </a>
    <a href="<?= base_url('events') ?>" class="d-none d-md-inline-flex align-items-center gap-1 text-muted small ms-2"><i class="bi bi-box-arrow-up-right"></i> Lihat katalog publik</a>

    <div class="navbar-collapse collapse">
        <ul class="navbar-nav navbar-align">
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" data-bs-toggle="dropdown">
                    <span class="tk-avatar"><?= esc(mb_strtoupper(mb_substr($user['fullname'] ?? '?', 0, 1))) ?></span>
                    <span class="d-none d-sm-inline text-dark fw-semibold"><?= esc($user['fullname'] ?? '') ?></span>
                    <span class="d-none d-lg-inline tk-badge tk-badge-info"><?= esc($user['role_name'] ?? '') ?></span>
                </a>
                <div class="dropdown-menu dropdown-menu-end">
                    <a class="dropdown-item" href="<?= base_url('profile') ?>"><i class="bi bi-person me-2"></i>Profil</a>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item" href="<?= base_url('logout') ?>"><i class="bi bi-box-arrow-right me-2"></i>Keluar</a>
                </div>
            </li>
        </ul>
    </div>
</nav>

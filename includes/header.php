<?php
$user = current_user();
$role = $user['role'] ?? '';
$role_label = ucfirst(strtolower($role));
$halaman = basename($_SERVER['PHP_SELF']);
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($judul ?? 'ReGi — Registrasi Kegiatan') ?></title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <script src="assets/js/jquery.min.js?v=<?= filemtime(__DIR__ . '/../assets/js/jquery.min.js') ?>"></script>
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <div class="sidebar-brand">ReGi</div>
        <nav class="sidebar-nav">
            <a href="index.php" class="nav-link <?= $halaman === 'index.php' ? 'active' : '' ?>">
                <svg class="nav-icon" viewBox="0 0 24 24">
                    <rect x="3" y="3" width="7" height="7" rx="1"></rect>
                    <rect x="14" y="3" width="7" height="7" rx="1"></rect>
                    <rect x="3" y="14" width="7" height="7" rx="1"></rect>
                    <rect x="14" y="14" width="7" height="7" rx="1"></rect>
                </svg>
                <span>Dashboard</span>
            </a>

            <?php if ($role === 'ADMIN'): ?>
                <a href="kegiatan.php" class="nav-link <?= $halaman === 'kegiatan.php' ? 'active' : '' ?>">
                    <svg class="nav-icon" viewBox="0 0 24 24">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                    <span>Data Kegiatan</span>
                </a>
                <a href="users.php" class="nav-link <?= $halaman === 'users.php' ? 'active' : '' ?>">
                    <svg class="nav-icon" viewBox="0 0 24 24">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                    <span>Data User</span>
                </a>
            <?php endif; ?>

            <?php if ($role === 'PANITIA'): ?>
                <a href="peserta.php" class="nav-link <?= $halaman === 'peserta.php' ? 'active' : '' ?>">
                    <svg class="nav-icon" viewBox="0 0 24 24">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                    </svg>
                    <span>Data Peserta</span>
                </a>
                <a href="pendaftaran.php" class="nav-link <?= $halaman === 'pendaftaran.php' ? 'active' : '' ?>">
                    <svg class="nav-icon" viewBox="0 0 24 24">
                        <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path>
                        <rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect>
                        <line x1="8" y1="12" x2="16" y2="12"></line>
                        <line x1="8" y1="16" x2="13" y2="16"></line>
                    </svg>
                    <span>Pendaftaran</span>
                </a>
            <?php endif; ?>

            <a href="laporan.php" class="nav-link <?= $halaman === 'laporan.php' ? 'active' : '' ?>">
                <svg class="nav-icon" viewBox="0 0 24 24">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="16" y1="13" x2="8" y2="13"></line>
                    <line x1="16" y1="17" x2="8" y2="17"></line>
                </svg>
                <span>Laporan</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <a href="logout.php" class="nav-link">
                <svg class="nav-icon" viewBox="0 0 24 24">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
                <span>Logout</span>
            </a>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <div class="topbar-title">ReGi &mdash; Registrasi Kegiatan</div>
            <div class="topbar-right">
                <span class="role-badge" title="<?= e($user['nama'] ?? '') ?>"><?= e($role_label) ?></span>
            </div>
        </header>

        <main class="page-content">
            <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
                    <?= e($flash['message']) ?>
                </div>
            <?php endif; ?>

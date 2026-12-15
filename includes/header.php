
<?php
require_once __DIR__ . '/auth.php';

$user = current_user();

$page_title = $page_title ?? 'Dashboard';
$role = strtolower(trim($user['role'] ?? ''));

$menu_links = [];

// ======================================
// MENU CUSTOMER
// ======================================
if ($role === 'customer') {

    $menu_links = [
        [
            'title' => 'Dashboard',
            'url' => 'customer/dashboard.php',
            'icon' => 'bi-house'
        ],
        [
            'title' => 'Menu',
            'url' => 'customer/menu.php',
            'icon' => 'bi-book'
        ],
        [
            'title' => 'Pemesanan',
            'url' => 'customer/pemesanan.php',
            'icon' => 'bi-receipt'
        ],
        [
            'title' => 'Keranjang',
            'url' => 'customer/keranjang.php',
            'icon' => 'bi-cart'
        ],
        [
            'title' => 'Status Pesanan',
            'url' => 'customer/status_pesanan.php',
            'icon' => 'bi-clock'
        ],
        [
            'title' => 'Notifikasi',
            'url' => 'customer/notifikasi.php',
            'icon' => 'bi-bell'
        ],
        [
            'title' => 'Riwayat',
            'url' => 'customer/riwayat.php',
            'icon' => 'bi-clock-history'
        ]
    ];
}

// ======================================
// MENU ADMIN
// ======================================
elseif ($role === 'admin') {

    $menu_links = [
        [
            'title' => 'Dashboard',
            'url' => 'admin/dashboard.php',
            'icon' => 'bi-house'
        ],
        [
            'title' => 'Kelola Menu',
            'url' => 'admin/kelola_menu.php',
            'icon' => 'bi-book'
        ],
        [
            'title' => 'Kelola Meja',
            'url' => 'admin/kelola_meja.php',
            'icon' => 'bi-grid'
        ],
        [
            'title' => 'Kelola Pesanan',
            'url' => 'admin/kelola_pesanan.php',
            'icon' => 'bi-receipt'
        ],
        [
            'title' => 'Konfirmasi Pesanan',
            'url' => 'admin/konfirmasi_pesanan.php',
            'icon' => 'bi-check-circle'
        ],
        [
            'title' => 'Kelola Stok',
            'url' => 'admin/kelola_stok.php',
            'icon' => 'bi-box'
        ],
        [
            'title' => 'Notifikasi',
            'url' => 'admin/notifikasi.php',
            'icon' => 'bi-bell'
        ],
        [
            'title' => 'Laporan',
            'url' => 'admin/laporan.php',
            'icon' => 'bi-file-text'
        ]
    ];
}

// ======================================
// MENU PRODUKSI
// ======================================
elseif ($role === 'produksi') {

    $menu_links = [
        [
            'title' => 'Dashboard',
            'url' => 'produksi/dashboard.php',
            'icon' => 'bi-house'
        ],
        [
            'title' => 'Dapur',
            'url' => 'produksi/dapur.php',
            'icon' => 'bi-fire'
        ],
        [
            'title' => 'Bar Minuman',
            'url' => 'produksi/bar_minuman.php',
            'icon' => 'bi-cup-hot'
        ]
    ];
}

// ======================================
// HALAMAN AKTIF
// ======================================
$current_page = str_replace('\\', '/', $_SERVER['PHP_SELF']);

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title><?= e($page_title) ?> | KALA-RASA</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <!-- CSS Utama -->
    <link rel="stylesheet"
          href="<?= e(base_url('assets/css/style.css')) ?>">

</head>

<body>

<!-- ======================================
     SIDEBAR
====================================== -->

<div class="sidebar" id="sidebar">

    <div class="brand">

        <div class="brand-icon">
            <i class="bi bi-cup-hot-fill"></i>
        </div>

        <div>
            <h4>KALA-RASA</h4>
            <small>Restaurant Management</small>
        </div>

    </div>

    <div class="sidebar-menu">

        <small class="menu-label">
            MENU UTAMA
        </small>

        <?php foreach ($menu_links as $link): ?>

            <?php
            $link_path = '/' . ltrim($link['url'], '/');
            $active = str_ends_with($current_page, $link_path);
            ?>

            <a href="<?= e(base_url($link['url'])) ?>"
               class="sidebar-link <?= $active ? 'active' : '' ?>">

                <i class="bi <?= e($link['icon']) ?>"></i>

                <?= e($link['title']) ?>

            </a>

        <?php endforeach; ?>

    </div>

    <!-- ======================================
         INFORMASI USER DAN LOGOUT
    ====================================== -->

    <div class="sidebar-bottom">

        <div class="user-mini">

            <div class="user-avatar">

                <?= e(strtoupper(substr($user['nama'] ?? 'U', 0, 1))) ?>

            </div>

            <div>

                <strong>
                    <?= e($user['nama'] ?? 'Pengguna') ?>
                </strong>

                <small>
                    <?= e(ucfirst($role)) ?>
                </small>

            </div>

        </div>

        <form action="<?= e(base_url('auth/logout.php')) ?>"
              method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e(csrf_token()) ?>">

            <button type="submit"
                    class="logout-button">

                <i class="bi bi-box-arrow-right"></i>

                Logout

            </button>

        </form>

    </div>

</div>

<!-- ======================================
     KONTEN UTAMA
====================================== -->

<div class="main-content">

    <header class="topbar">

        <button class="menu-toggle"
                id="menuToggle">

            <i class="bi bi-list"></i>

        </button>

        <div>

            <h5>
                <?= e($page_title) ?>
            </h5>

            <small>
                Selamat datang di KALA-RASA
            </small>

        </div>

        <div class="topbar-user">

            <i class="bi bi-person-circle"></i>

            <?= e($user['nama'] ?? 'Pengguna') ?>

        </div>

    </header>

    <main class="content-area">

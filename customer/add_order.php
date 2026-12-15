
<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('customer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('customer/menu.php'));
}

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('danger', 'Permintaan tidak valid. Silakan coba lagi.');
    redirect(base_url('customer/menu.php'));
}

$menu_id = (int)($_POST['menu_id'] ?? 0);
$jumlah = (int)($_POST['jumlah'] ?? 0);

if ($menu_id < 1 || $jumlah < 1) {
    set_flash('danger', 'Menu atau jumlah tidak valid.');
    redirect(base_url('customer/menu.php'));
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT id, nama_menu, stok FROM menu
     WHERE id = ? AND status = 'tersedia' LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "i", $menu_id);
mysqli_stmt_execute($stmt);
$menu = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$menu) {
    set_flash('danger', 'Menu tidak tersedia.');
    redirect(base_url('customer/menu.php'));
}

$_SESSION['cart'] = $_SESSION['cart'] ?? [];
$jumlah_lama = (int)($_SESSION['cart'][$menu_id] ?? 0);

if ($jumlah_lama + $jumlah > (int)$menu['stok']) {
    set_flash('warning', 'Jumlah melebihi stok yang tersedia.');
    redirect(base_url('customer/detail_menu.php?id=' . $menu_id));
}

$_SESSION['cart'][$menu_id] = $jumlah_lama + $jumlah;

set_flash('success', 'Menu berhasil ditambahkan ke keranjang.');
redirect(base_url('customer/keranjang.php'));

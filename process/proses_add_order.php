
<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('customer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('customer/keranjang.php'));
}

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('danger', 'Token keamanan tidak valid.');
    redirect(base_url('customer/keranjang.php'));
}

$id = (int)($_POST['menu_id'] ?? 0);
$cart = $_SESSION['cart'] ?? [];

if (!isset($cart[$id])) {
    set_flash('warning', 'Menu tidak ditemukan di keranjang.');
    redirect(base_url('customer/keranjang.php'));
}

if (isset($_POST['hapus'])) {
    unset($_SESSION['cart'][$id]);
    set_flash('success', 'Menu dihapus dari keranjang.');
    redirect(base_url('customer/keranjang.php'));
}

$jumlah = (int)($_POST['jumlah'] ?? 0);

$stmt = mysqli_prepare(
    $conn,
    "SELECT stok FROM menu WHERE id = ? AND status = 'tersedia'"
);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$menu = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$menu || $jumlah < 1 || $jumlah > (int)$menu['stok']) {
    set_flash('danger', 'Jumlah tidak valid atau stok tidak mencukupi.');
    redirect(base_url('customer/keranjang.php'));
}

$_SESSION['cart'][$id] = $jumlah;
set_flash('success', 'Keranjang berhasil diperbarui.');
redirect(base_url('customer/keranjang.php'));

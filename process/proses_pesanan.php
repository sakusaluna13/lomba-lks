
<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('customer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('customer/menu.php'));
}

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('danger', 'Token keamanan tidak valid.');
    redirect(base_url('customer/keranjang.php'));
}

$cart = $_SESSION['cart'] ?? [];
$tipe = $_POST['tipe_pesanan'] ?? '';
$meja_id = (int)($_POST['meja_id'] ?? 0);
$catatan = trim($_POST['catatan'] ?? '');

if (!$cart || !in_array($tipe, ['dine_in', 'take_away'], true)) {
    set_flash('danger', 'Data pesanan tidak valid.');
    redirect(base_url('customer/keranjang.php'));
}

if ($tipe === 'take_away') {
    $meja_id = 0;
}

mysqli_begin_transaction($conn);

try {
    if ($tipe === 'dine_in') {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id FROM meja WHERE id = ? AND status = 'tersedia' FOR UPDATE"
        );
        mysqli_stmt_bind_param($stmt, "i", $meja_id);
        mysqli_stmt_execute($stmt);

        if (!mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
            throw new Exception('Meja tidak tersedia. Silakan pilih meja lain.');
        }
    }

    $total = 0;
    $details = [];

    foreach ($cart as $menu_id => $jumlah) {
        $menu_id = (int)$menu_id;
        $jumlah = (int)$jumlah;

        $stmt = mysqli_prepare(
            $conn,
            "SELECT id, nama_menu, harga, stok, bagian_produksi
             FROM menu
             WHERE id = ? AND status = 'tersedia'
             FOR UPDATE"
        );
        mysqli_stmt_bind_param($stmt, "i", $menu_id);
        mysqli_stmt_execute($stmt);
        $menu = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if (!$menu || $jumlah < 1 || $jumlah > (int)$menu['stok']) {
            throw new Exception('Stok menu ' . ($menu['nama_menu'] ?? '') . ' tidak mencukupi.');
        }

        $subtotal = (float)$menu['harga'] * $jumlah;
        $total += $subtotal;

        $details[] = [
            'menu_id' => $menu_id,
            'jumlah' => $jumlah,
            'harga' => $menu['harga'],
            'subtotal' => $subtotal,
            'bagian' => $menu['bagian_produksi']
        ];
    }

    $kode = 'KR-' . date('YmdHis') . '-' . random_int(100, 999);
    $user_id = (int)current_user()['id'];
    $meja_value = $meja_id ?: null;

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO pesanan
         (kode_pesanan, user_id, meja_id, tipe_pesanan, total_harga, catatan, status)
         VALUES (?, ?, ?, ?, ?, ?, 'menunggu_pembayaran')"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "siisds",
        $kode,
        $user_id,
        $meja_value,
        $tipe,
        $total,
        $catatan
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception('Gagal menyimpan pesanan.');
    }

    $pesanan_id = mysqli_insert_id($conn);

    foreach ($details as $d) {
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO detail_pesanan
             (pesanan_id, menu_id, jumlah, harga, subtotal, status_produksi, bagian_produksi)
             VALUES (?, ?, ?, ?, ?, 'menunggu', ?)"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "iiidds",
            $pesanan_id,
            $d['menu_id'],
            $d['jumlah'],
            $d['harga'],
            $d['subtotal'],
            $d['bagian']
        );

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception('Gagal menyimpan detail pesanan.');
        }

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE menu SET stok = stok - ? WHERE id = ? AND stok >= ?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "iii",
            $d['jumlah'],
            $d['menu_id'],
            $d['jumlah']
        );

        mysqli_stmt_execute($stmt);

        if (mysqli_stmt_affected_rows($stmt) !== 1) {
            throw new Exception('Stok berubah. Silakan ulangi pesanan.');
        }
    }

    if ($tipe === 'dine_in') {
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE meja SET status = 'digunakan' WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $meja_id);
        mysqli_stmt_execute($stmt);
    }

    // Notifikasi untuk customer
    $judul = 'Pesanan berhasil dibuat';
    $pesan = 'Pesanan ' . $kode . ' berhasil dibuat dan menunggu pembayaran.';

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO notifikasi
         (user_id, pesanan_id, judul, pesan, status)
         VALUES (?, ?, ?, ?, 'belum_dibaca')"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "iiss",
        $user_id,
        $pesanan_id,
        $judul,
        $pesan
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception('Gagal mengirim notifikasi customer.');
    }

    // Notifikasi otomatis untuk semua admin aktif
    kirim_notifikasi_admin(
        $conn,
        $pesanan_id,
        'Pesanan baru masuk',
        'Pesanan ' . $kode . ' baru saja dibuat oleh customer dan menunggu pembayaran.'
    );

    // Simpan seluruh transaksi
    mysqli_commit($conn);

    unset($_SESSION['cart']);

    $_SESSION['pesanan_baru'] = $pesanan_id;

    set_flash(
        'success',
        'Pesanan berhasil dibuat. Silakan lanjutkan pembayaran.'
    );

    redirect(base_url('process/proses_pembayaran.php?id=' . $pesanan_id));

} catch (Throwable $e) {
    mysqli_rollback($conn);

    set_flash('danger', $e->getMessage());

    redirect(base_url('customer/keranjang.php'));
}

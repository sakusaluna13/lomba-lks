
<?php
require_once '../includes/auth.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('index.php'));
}

if (!verify_csrf()) {
    set_flash('danger', 'Token keamanan tidak valid. Silakan coba lagi.');
    redirect(base_url('index.php'));
}

$user = current_user();
$user_id = (int)$user['id'];
$aksi = $_POST['aksi'] ?? '';

try {
    if ($aksi === 'baca') {
        $notifikasi_id = (int)($_POST['notifikasi_id'] ?? 0);

        if ($notifikasi_id <= 0) {
            throw new Exception('Notifikasi tidak valid.');
        }

        $stmt = mysqli_prepare($conn, "
            UPDATE notifikasi
            SET status = 'dibaca'
            WHERE id = ? AND user_id = ?
        ");
        mysqli_stmt_bind_param($stmt, "ii", $notifikasi_id, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        set_flash('success', 'Notifikasi berhasil ditandai sudah dibaca.');

    } elseif ($aksi === 'semua') {
        $stmt = mysqli_prepare($conn, "
            UPDATE notifikasi
            SET status = 'dibaca'
            WHERE user_id = ? AND status = 'belum_dibaca'
        ");
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        set_flash('success', 'Semua notifikasi berhasil ditandai sudah dibaca.');

    } else {
        throw new Exception('Aksi notifikasi tidak dikenal.');
    }

} catch (Throwable $e) {
    set_flash('danger', $e->getMessage());
}

if ($user['role'] === 'admin') {
    redirect(base_url('admin/notifikasi.php'));
} elseif ($user['role'] === 'customer') {
    redirect(base_url('customer/notifikasi.php'));
} else {
    redirect(base_url('produksi/dashboard.php'));
}

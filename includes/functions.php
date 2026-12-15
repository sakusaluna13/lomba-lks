
<?php

// ==================================================
// KALA-RASA - GENERAL FUNCTIONS
// ==================================================

// Memulai session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ==================================================
// MEMBERSIHKAN OUTPUT HTML
// ==================================================

function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// ==================================================
// REDIRECT HALAMAN
// ==================================================

function redirect($url) {
    header("Location: " . $url);
    exit;
}

// ==================================================
// NOTIFIKASI SESSION / FLASH MESSAGE
// ==================================================

function set_flash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

function get_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];

        unset($_SESSION['flash']);

        return $flash;
    }

    return null;
}

// ==================================================
// TOKEN KEAMANAN CSRF
// ==================================================

function csrf_token() {

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(
            random_bytes(32)
        );
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf($token = null) {

    if ($token === null) {
        $token = $_POST['csrf_token'] ?? '';
    }

    if (!is_string($token)) {
        return false;
    }

    if (empty($_SESSION['csrf_token'])) {
        return false;
    }

    if ($token === '') {
        return false;
    }

    return hash_equals(
        $_SESSION['csrf_token'],
        $token
    );
}

// ==================================================
// URL DASAR PROJECT
// ==================================================

function base_url($path = '') {
    return '/kala-rasa/' . ltrim($path, '/');
}

// ==================================================
// FORMAT MATA UANG RUPIAH
// ==================================================

function rupiah($angka) {
    return 'Rp ' . number_format(
        (float)$angka,
        0,
        ',',
        '.'
    );
}

// ==================================================
// VALIDASI EMAIL
// ==================================================

function valid_email($email) {
    return filter_var(
        $email,
        FILTER_VALIDATE_EMAIL
    ) !== false;
}

// ==================================================
// NOTIFIKASI OTOMATIS UNTUK ADMIN
// ==================================================

function kirim_notifikasi_admin(
    $conn,
    $pesanan_id,
    $judul,
    $pesan
) {

    // Ambil semua admin aktif
    $query = mysqli_query($conn, "
        SELECT id
        FROM users
        WHERE role = 'admin'
        AND status = 'aktif'
    ");

    if (!$query) {
        throw new Exception(
            'Gagal mengambil data admin: ' .
            mysqli_error($conn)
        );
    }

    $stmt = mysqli_prepare($conn, "
        INSERT INTO notifikasi
        (user_id, pesanan_id, judul, pesan, status)
        VALUES (?, ?, ?, ?, 'belum_dibaca')
    ");

    if (!$stmt) {
        throw new Exception(
            'Gagal menyiapkan notifikasi: ' .
            mysqli_error($conn)
        );
    }

    $jumlah_admin = 0;

    while ($admin = mysqli_fetch_assoc($query)) {

        $admin_id = (int)$admin['id'];
        $id_pesanan = $pesanan_id !== null
            ? (int)$pesanan_id
            : null;

        mysqli_stmt_bind_param(
            $stmt,
            "iiss",
            $admin_id,
            $id_pesanan,
            $judul,
            $pesan
        );

        if (!mysqli_stmt_execute($stmt)) {
            $error = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);

            throw new Exception(
                'Gagal menyimpan notifikasi: ' . $error
            );
        }

        $jumlah_admin++;
    }

    mysqli_stmt_close($stmt);

    return $jumlah_admin;
}

// ==================================================
// SELESAI GENERAL FUNCTIONS
// ==================================================

?>


<?php

require_once __DIR__ . '/../includes/auth.php';

// Pastikan request menggunakan POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('auth/login.php'));
}

// Periksa CSRF
if (!verify_csrf()) {
    set_flash('danger', 'Token keamanan tidak valid. Silakan coba lagi.');
    redirect(base_url('auth/login.php'));
}

// Ambil input
$email = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';

// Validasi input
if (!valid_email($email) || $password === '') {
    set_flash('danger', 'Email atau password tidak valid.');
    redirect(base_url('auth/login.php'));
}

// Cari pengguna
$stmt = mysqli_prepare(
    $conn,
    "SELECT id, nama, email, password, role, status
     FROM users
     WHERE email = ?
     LIMIT 1"
);

if (!$stmt) {
    die("Query login gagal: " . e(mysqli_error($conn)));
}

mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// Periksa email dan password
if (!$user || !password_verify($password, $user['password'])) {
    set_flash('danger', 'Email atau password salah.');
    redirect(base_url('auth/login.php'));
}

// Periksa status akun
if ($user['status'] !== 'aktif') {
    set_flash('danger', 'Akun Anda sedang nonaktif.');
    redirect(base_url('auth/login.php'));
}

// Pastikan role valid
$role = strtolower(trim($user['role']));

if (!in_array($role, ['customer', 'admin', 'produksi'], true)) {
    set_flash('danger', 'Role akun tidak dikenali.');
    redirect(base_url('auth/login.php'));
}

// Regenerasi session
session_regenerate_id(true);

// Simpan session pengguna
$_SESSION['user'] = [
    'id' => $user['id'],
    'nama' => $user['nama'],
    'email' => $user['email'],
    'role' => $role
];

// Redirect sesuai role
redirect_by_role($role);

?>

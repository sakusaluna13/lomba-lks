
<?php

require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('auth/register.php'));
}

verify_csrf();

$nama = trim($_POST['nama'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$no_hp = trim($_POST['no_hp'] ?? '');
$alamat = trim($_POST['alamat'] ?? '');

$password = $_POST['password'] ?? '';
$konfirmasi = $_POST['konfirmasi_password'] ?? '';

// Validasi nama
if ($nama === '' || strlen($nama) > 100) {
    set_flash('danger', 'Nama wajib diisi dan maksimal 100 karakter.');
    redirect(base_url('auth/register.php'));
}

// Validasi email
if (!valid_email($email) || strlen($email) > 100) {
    set_flash('danger', 'Format email tidak valid.');
    redirect(base_url('auth/register.php'));
}

// Validasi nomor HP
if (strlen($no_hp) > 20) {
    set_flash('danger', 'Nomor HP terlalu panjang.');
    redirect(base_url('auth/register.php'));
}

// Validasi password
if (strlen($password) < 8) {
    set_flash('danger', 'Password minimal 8 karakter.');
    redirect(base_url('auth/register.php'));
}

// Konfirmasi password
if ($password !== $konfirmasi) {
    set_flash('danger', 'Konfirmasi password tidak cocok.');
    redirect(base_url('auth/register.php'));
}

// Cek email yang sudah terdaftar
$stmt = mysqli_prepare(
    $conn,
    "SELECT id FROM users WHERE email = ? LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) > 0) {

    mysqli_stmt_close($stmt);

    set_flash('danger', 'Email sudah terdaftar.');
    redirect(base_url('auth/register.php'));
}

mysqli_stmt_close($stmt);

// Hash password
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Role selalu customer untuk registrasi publik
$role = 'customer';
$status = 'aktif';

// Simpan pengguna
$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO users
    (nama, email, password, no_hp, alamat, role, status)
    VALUES (?, ?, ?, ?, ?, ?, ?)"
);

mysqli_stmt_bind_param(
    $stmt,
    "sssssss",
    $nama,
    $email,
    $hashed_password,
    $no_hp,
    $alamat,
    $role,
    $status
);

if (mysqli_stmt_execute($stmt)) {

    mysqli_stmt_close($stmt);

    set_flash(
        'success',
        'Registrasi berhasil! Silakan login menggunakan akun Anda.'
    );

    redirect(base_url('auth/login.php'));

} else {

    mysqli_stmt_close($stmt);

    set_flash('danger', 'Registrasi gagal. Silakan coba kembali.');
    redirect(base_url('auth/register.php'));
}

?>


<?php

require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    redirect_by_role(current_user()['role']);
}

$flash = get_flash();

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - KALA-RASA</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>

<body class="bg-light">

<div class="container min-vh-100 d-flex justify-content-center align-items-center">

    <div class="card shadow border-0 rounded-4 p-4" style="width:100%; max-width:430px;">

        <div class="text-center mb-4">

            <h2 class="fw-bold text-danger">KALA-RASA</h2>

            <p class="text-muted">
                Sistem Pemesanan Restoran
            </p>

            <h4 class="fw-semibold mt-3">Selamat Datang!</h4>

            <p class="text-muted">
                Silakan login ke akun Anda.
            </p>

        </div>

        <?php if ($flash): ?>

            <div class="alert alert-<?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>

        <?php endif; ?>

        <form action="<?= e(base_url('process/proses_login.php')) ?>"
              method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e(csrf_token()) ?>">

            <div class="mb-3">

                <label class="form-label">Email</label>

                <input type="email"
                       name="email"
                       class="form-control form-control-lg"
                       placeholder="Masukkan email"
                       autocomplete="username"
                       required>

            </div>

            <div class="mb-3">

                <label class="form-label">Password</label>

                <input type="password"
                       name="password"
                       class="form-control form-control-lg"
                       placeholder="Masukkan password"
                       autocomplete="current-password"
                       required>

            </div>

            <button type="submit"
                    class="btn btn-danger btn-lg w-100 mt-2">

                LOGIN

            </button>

        </form>

        <div class="text-center mt-4">

            <p class="mb-0">
                Belum punya akun?

                <a href="register.php"
                   class="text-danger fw-bold text-decoration-none">

                    Daftar Sekarang

                </a>
            </p>

        </div>

        <div class="text-center mt-3">

            <a href="<?= e(base_url('index.php')) ?>"
               class="text-muted text-decoration-none">

                Kembali ke Beranda

            </a>

        </div>

    </div>

</div>

</body>
</html>

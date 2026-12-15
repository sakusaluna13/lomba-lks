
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

    <title>Register - KALA-RASA</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">

</head>

<body class="bg-light">

<div class="container min-vh-100 d-flex justify-content-center align-items-center py-4">

    <div class="card shadow border-0 rounded-4 p-4"
         style="width:100%; max-width:480px;">

        <div class="text-center mb-4">

            <h2 class="fw-bold text-danger">KALA-RASA</h2>

            <h4 class="mt-3">Buat Akun Baru</h4>

            <p class="text-muted">
                Daftar untuk mulai menikmati layanan kami.
            </p>

        </div>

        <?php if ($flash): ?>

            <div class="alert alert-<?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>

        <?php endif; ?>

        <form action="<?= e(base_url('process/proses_register.php')) ?>"
              method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e(csrf_token()) ?>">

            <div class="mb-3">

                <label class="form-label">Nama Lengkap</label>

                <input type="text"
                       name="nama"
                       class="form-control"
                       placeholder="Nama lengkap"
                       maxlength="100"
                       required>

            </div>

            <div class="mb-3">

                <label class="form-label">Email</label>

                <input type="email"
                       name="email"
                       class="form-control"
                       placeholder="contoh@email.com"
                       maxlength="100"
                       required>

            </div>

            <div class="mb-3">

                <label class="form-label">Nomor HP</label>

                <input type="tel"
                       name="no_hp"
                       class="form-control"
                       placeholder="08xxxxxxxxxx"
                       maxlength="20">

            </div>

            <div class="mb-3">

                <label class="form-label">Alamat</label>

                <textarea name="alamat"
                          class="form-control"
                          rows="2"
                          placeholder="Masukkan alamat"></textarea>

            </div>

            <div class="mb-3">

                <label class="form-label">Password</label>

                <input type="password"
                       name="password"
                       class="form-control"
                       placeholder="Minimal 8 karakter"
                       minlength="8"
                       autocomplete="new-password"
                       required>

            </div>

            <div class="mb-3">

                <label class="form-label">Konfirmasi Password</label>

                <input type="password"
                       name="konfirmasi_password"
                       class="form-control"
                       placeholder="Ulangi password"
                       minlength="8"
                       autocomplete="new-password"
                       required>

            </div>

            <button type="submit"
                    class="btn btn-danger btn-lg w-100 mt-2">

                DAFTAR SEKARANG

            </button>

        </form>

        <div class="text-center mt-4">

            <p>
                Sudah punya akun?

                <a href="login.php"
                   class="text-danger fw-bold text-decoration-none">

                    Login

                </a>
            </p>

            <a href="<?= e(base_url('index.php')) ?>"
               class="text-muted text-decoration-none">

                Kembali ke Beranda

            </a>

        </div>

    </div>

</div>

</body>
</html>

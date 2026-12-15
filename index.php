
<?php

require_once __DIR__ . '/includes/auth.php';

// Jika sudah login, arahkan ke dashboard
if (is_logged_in()) {
    redirect_by_role(current_user()['role']);
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>KALA-RASA | Restaurant</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <link rel="stylesheet"
          href="<?= e(base_url('assets/css/style.css')) ?>">

</head>

<body>

<nav class="navbar navbar-expand-lg public-navbar">

    <div class="container">

        <a class="navbar-brand fs-4" href="index.php">
            <i class="bi bi-cup-hot-fill"></i>
            KALA-RASA
        </a>

        <div class="ms-auto d-flex gap-2">

            <a href="<?= e(base_url('auth/login.php')) ?>"
               class="btn btn-outline-dark">

                Login

            </a>

            <a href="<?= e(base_url('auth/register.php')) ?>"
               class="btn btn-danger">

                Daftar

            </a>

        </div>

    </div>

</nav>

<section class="hero-public">

    <div class="container">

        <div class="row align-items-center">

            <div class="col-lg-7">

                <span class="badge bg-warning text-dark mb-3">
                    WELCOME TO KALA-RASA
                </span>

                <h1>
                    Nikmati Rasa,
                    Ciptakan Cerita.
                </h1>

                <p class="mt-4">
                    Selamat datang di KALA-RASA.
                    Nikmati berbagai pilihan makanan dan minuman
                    dengan pelayanan terbaik.
                </p>

                <div class="mt-4 d-flex gap-3 flex-wrap">

                    <a href="<?= e(base_url('auth/login.php')) ?>"
                       class="btn btn-warning btn-lg">

                        Mulai Pesan
                        <i class="bi bi-arrow-right"></i>

                    </a>

                    <a href="<?= e(base_url('auth/register.php')) ?>"
                       class="btn btn-outline-light btn-lg">

                        Buat Akun

                    </a>

                </div>

            </div>

            <div class="col-lg-5 text-center mt-5 mt-lg-0">

                <i class="bi bi-cup-hot-fill"
                   style="font-size:180px;color:#e6a66e;"></i>

                <h3 class="mt-3 fw-bold">KALA-RASA</h3>

                <p>Food • Beverage • Experience</p>

            </div>

        </div>

    </div>

</section>

<section class="py-5">

    <div class="container text-center">

        <h2 class="fw-bold mb-3">Mengapa KALA-RASA?</h2>

        <p class="text-muted mb-5">
            Pengalaman restoran yang mudah dan nyaman.
        </p>

        <div class="row g-4">

            <div class="col-md-4">

                <div class="content-card h-100">

                    <i class="bi bi-menu-button-wide fs-1 text-danger"></i>

                    <h5 class="mt-3">Menu Beragam</h5>

                    <p class="text-muted">
                        Berbagai pilihan makanan dan minuman.
                    </p>

                </div>

            </div>

            <div class="col-md-4">

                <div class="content-card h-100">

                    <i class="bi bi-cart-check fs-1 text-danger"></i>

                    <h5 class="mt-3">Pemesanan Mudah</h5>

                    <p class="text-muted">
                        Pesan makanan dengan mudah melalui sistem.
                    </p>

                </div>

            </div>

            <div class="col-md-4">

                <div class="content-card h-100">

                    <i class="bi bi-clock-history fs-1 text-danger"></i>

                    <h5 class="mt-3">Pantau Pesanan</h5>

                    <p class="text-muted">
                        Pantau status pesanan secara langsung.
                    </p>

                </div>

            </div>

        </div>

    </div>

</section>

<footer class="main-footer bg-white">

    &copy; <?= date('Y') ?> KALA-RASA. All Rights Reserved.

</footer>

</body>
</html>

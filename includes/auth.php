
<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/../config/database.php';

function current_user() {
    return $_SESSION['user'] ?? null;
}

function is_logged_in() {
    return isset($_SESSION['user']['id']);
}

function require_login() {
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan login terlebih dahulu.');
        redirect(base_url('auth/login.php'));
    }
}

function require_role($role) {
    require_login();

    $user = current_user();

    $user_role = strtolower(trim($user['role'] ?? ''));
    $required_role = strtolower(trim($role));

    if ($user_role !== $required_role) {
        set_flash('danger', 'Anda tidak memiliki akses ke halaman tersebut.');
        redirect(base_url('index.php'));
    }
}

function redirect_by_role($role) {
    switch (strtolower(trim($role))) {
        case 'customer':
            redirect(base_url('customer/dashboard.php'));
            break;

        case 'admin':
            redirect(base_url('admin/dashboard.php'));
            break;

        case 'produksi':
            redirect(base_url('produksi/dashboard.php'));
            break;

        default:
            redirect(base_url('index.php'));
            break;
    }
}
?>

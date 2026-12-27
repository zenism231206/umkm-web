<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

verify_csrf_or_die();
logout_user();

start_secure_session();
set_flash('success', 'Anda telah keluar dari sesi dengan aman.');
redirect('auth/login.php');

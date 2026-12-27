<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Metode tidak diizinkan.'], 405);
}

if (!verify_csrf_flexible()) {
    json_response(['ok' => false, 'message' => 'Sesi keamanan tidak valid. Muat ulang halaman lalu coba lagi.'], 403);
}

$code = strtoupper(trim((string) ($_POST['code'] ?? '')));
$subtotal = (float) ($_POST['subtotal'] ?? 0);

if ($code === '') {
    json_response(['ok' => false, 'message' => 'Masukkan kode promo terlebih dahulu.']);
}

if ($subtotal <= 0) {
    json_response(['ok' => false, 'message' => 'Keranjang kosong. Tambahkan menu sebelum memakai promo.']);
}

$promo = get_promo_by_code($code);
$check = calculate_promo_discount($promo, $subtotal);

if (!$check['ok']) {
    json_response(['ok' => false, 'message' => $check['message']]);
}

json_response([
    'ok' => true,
    'code' => $promo['kode'],
    'discount' => $check['discount'],
    'discount_formatted' => format_rupiah($check['discount']),
    'message' => $check['message'],
]);

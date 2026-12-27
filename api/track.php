<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Metode tidak diizinkan.'], 405);
}

$kode = strtoupper(trim((string) ($_REQUEST['kode'] ?? '')));
if ($kode === '') {
    json_response(['ok' => false, 'message' => 'Masukkan kode pesanan terlebih dahulu.']);
}

try {
    $order = track_order_by_code($kode);
    if ($order === null) {
        json_response(['ok' => false, 'message' => 'Kode pesanan tidak ditemukan. Periksa kembali kode dari konfirmasi pesanan Anda.']);
    }
    json_response(['ok' => true, 'order' => $order]);
} catch (Throwable $e) {
    json_response(['ok' => false, 'message' => 'Status pesanan belum dapat dimuat. Coba beberapa saat lagi.'], 500);
}

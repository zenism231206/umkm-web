<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Metode tidak diizinkan.'], 405);
}

if (!verify_csrf_flexible()) {
    json_response(['ok' => false, 'message' => 'Sesi keamanan tidak valid. Muat ulang halaman lalu coba lagi.'], 403);
}

$email = strtolower(trim((string) ($_POST['email'] ?? '')));

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
    json_response(['ok' => false, 'message' => 'Masukkan alamat email yang valid, contoh: nama@email.com.'], 422);
}

try {
    $conn = db();
    $check = $conn->prepare('SELECT id FROM newsletter_subscribers WHERE email = ? LIMIT 1');
    $check->bind_param('s', $email);
    $check->execute();
    $exists = $check->get_result()->fetch_assoc();
    $check->close();

    if ($exists) {
        json_response(['ok' => true, 'already' => true, 'message' => 'Email ini sudah berlangganan kabar ZEN COFFEE. Sampai jumpa di inbox!']);
    }

    $stmt = $conn->prepare('INSERT INTO newsletter_subscribers (email) VALUES (?)');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $stmt->close();

    json_response(['ok' => true, 'already' => false, 'message' => 'Berhasil berlangganan! Kabar promo & menu musiman segera hadir di inbox-mu.']);
} catch (Throwable $e) {
    json_response(['ok' => false, 'message' => 'Maaf, pendaftaran belum berhasil. Silakan coba beberapa saat lagi.'], 500);
}

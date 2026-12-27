<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['ok' => false, 'message' => 'Metode tidak diizinkan.', 'results' => []], 405);
}

$q = trim((string) ($_GET['q'] ?? ''));
if (mb_strlen($q) < 1) {
    json_response(['ok' => true, 'results' => []]);
}

$conn = db();
$scope = menu_scope_sql();
$like = '%' . $q . '%';

$stmt = $conn->prepare(
    "SELECT p.id, p.nama_produk, p.deskripsi, p.harga, p.gambar, p.stok, c.nama_kategori
     FROM products p
     INNER JOIN categories c ON c.id = p.kategori_id
     WHERE ({$scope}) AND (p.nama_produk LIKE ? OR p.deskripsi LIKE ? OR c.nama_kategori LIKE ?)
     ORDER BY p.is_best_seller DESC, p.nama_produk ASC
     LIMIT 6"
);
$stmt->bind_param('sss', $like, $like, $like);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$results = [];
foreach ($rows as $row) {
    $results[] = [
        'id' => (int) $row['id'],
        'nama' => (string) $row['nama_produk'],
        'kategori' => category_display_label((string) $row['nama_kategori']),
        'harga' => format_rupiah($row['harga']),
        'gambar' => product_image_url($row['gambar']),
        'stok' => (int) $row['stok'],
        'url' => url('pages/product.php?id=' . (int) $row['id']),
    ];
}

json_response(['ok' => true, 'results' => $results]);

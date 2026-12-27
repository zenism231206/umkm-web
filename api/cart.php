<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Metode tidak diizinkan.'], 405);
}

if (!verify_csrf_flexible()) {
    json_response(['ok' => false, 'message' => 'Sesi keamanan tidak valid. Muat ulang halaman lalu coba lagi.'], 403);
}

if (is_admin()) {
    json_response(['ok' => false, 'message' => 'Akun admin tidak dapat menambahkan item ke keranjang pelanggan.'], 403);
}

$conn = db();
$_SESSION['cart'] = cart_items();

$action = (string) ($_POST['action'] ?? 'get');
$productId = (int) ($_POST['product_id'] ?? 0);
$itemKey = trim((string) ($_POST['item_key'] ?? ''));
$qty = (int) ($_POST['qty'] ?? 1);

$respond = static function (bool $ok, string $message, int $status = 200) use ($conn): never {
    $cart = cart_detailed();
    $count = 0;
    foreach ($cart['items'] as $it) {
        $count += (int) $it['qty'];
    }
    json_response([
        'ok' => $ok,
        'message' => $message,
        'cart' => $cart,
        'count' => $count,
    ], $status);
};

try {
    if ($action === 'get') {
        $respond(true, '');
    }

    if ($action === 'add' && $productId > 0) {
        $stmt = $conn->prepare(
            'SELECT p.id, p.nama_produk, p.stok, p.allow_customization, c.nama_kategori
             FROM products p INNER JOIN categories c ON c.id = p.kategori_id
             WHERE p.id = ? LIMIT 1'
        );
        $stmt->bind_param('i', $productId);
        $stmt->execute();
        $prod = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$prod) {
            $respond(false, 'Menu tidak ditemukan.', 404);
        }
        if ((int) $prod['stok'] <= 0) {
            $respond(false, 'Maaf, stok menu sedang habis.', 409);
        }

        $allowCustom = (int) ($prod['allow_customization'] ?? 1) === 1;
        $sizeId = $allowCustom ? (int) ($_POST['size_id'] ?? 0) : 0;
        $sugarId = $allowCustom ? (int) ($_POST['sugar_id'] ?? 0) : 0;
        $iceId = $allowCustom ? (int) ($_POST['ice_id'] ?? 0) : 0;
        $toppingIds = $allowCustom ? array_map('intval', (array) ($_POST['topping_ids'] ?? [])) : [];
        $toppingIds = array_values(array_unique(array_filter($toppingIds, static fn(int $v): bool => $v > 0)));

        $key = make_cart_key($productId, $sizeId, $sugarId, $iceId, $toppingIds);

        $otherQtySameProduct = 0;
        foreach ($_SESSION['cart'] as $k => $entry) {
            if ($k !== $key && (int) $entry['product_id'] === $productId) {
                $otherQtySameProduct += (int) $entry['qty'];
            }
        }
        $maxAllowedForKey = max(0, (int) $prod['stok'] - $otherQtySameProduct);
        $currentQty = (int) ($_SESSION['cart'][$key]['qty'] ?? 0);
        $wantQty = max(1, min(99, $qty));
        $desiredQty = $currentQty + $wantQty;

        if ($maxAllowedForKey <= 0 || $currentQty >= $maxAllowedForKey) {
            $respond(true, 'Jumlah "' . $prod['nama_produk'] . '" di keranjang sudah mencapai batas stok.');
        }

        $finalQty = min($maxAllowedForKey, $desiredQty);
        $_SESSION['cart'][$key] = [
            'key' => $key,
            'product_id' => $productId,
            'qty' => $finalQty,
            'size_id' => $sizeId,
            'sugar_id' => $sugarId,
            'ice_id' => $iceId,
            'topping_ids' => $toppingIds,
        ];

        $msg = $prod['nama_produk'] . ' ditambahkan ke keranjang.';
        if ($desiredQty > $maxAllowedForKey) {
            $msg = 'Jumlah "' . $prod['nama_produk'] . '" disesuaikan dengan sisa stok (' . $maxAllowedForKey . ').';
        }
        $respond(true, $msg);
    }

    if ($action === 'update' && $itemKey !== '' && isset($_SESSION['cart'][$itemKey])) {
        $entry = $_SESSION['cart'][$itemKey];
        $pid = (int) $entry['product_id'];

        if ($qty <= 0) {
            unset($_SESSION['cart'][$itemKey]);
            $respond(true, 'Item dihapus dari keranjang.');
        }

        $stmt = $conn->prepare('SELECT nama_produk, stok FROM products WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $pid);
        $stmt->execute();
        $prod = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$prod || (int) $prod['stok'] <= 0) {
            unset($_SESSION['cart'][$itemKey]);
            $respond(true, 'Menu sudah habis dan dihapus dari keranjang.');
        }

        $otherQty = 0;
        foreach ($_SESSION['cart'] as $k => $eItem) {
            if ($k !== $itemKey && (int) $eItem['product_id'] === $pid) {
                $otherQty += (int) $eItem['qty'];
            }
        }
        $maxForLine = max(1, (int) $prod['stok'] - $otherQty);
        $requested = max(1, min(99, $qty));
        $clamped = min($maxForLine, $requested);
        $_SESSION['cart'][$itemKey]['qty'] = $clamped;

        $msg = $requested > $maxForLine
            ? 'Jumlah disesuaikan ke sisa stok tersedia (' . $maxForLine . ').'
            : 'Jumlah keranjang diperbarui.';
        $respond(true, $msg);
    }

    if ($action === 'remove' && $itemKey !== '') {
        unset($_SESSION['cart'][$itemKey]);
        $respond(true, 'Menu dihapus dari keranjang.');
    }

    if ($action === 'clear') {
        $_SESSION['cart'] = [];
        $respond(true, 'Keranjang berhasil dikosongkan.');
    }

    $respond(false, 'Aksi keranjang tidak dikenali.', 400);
} catch (Throwable $e) {
    $respond(false, 'Terjadi kesalahan saat memperbarui keranjang. Silakan coba lagi.', 500);
}

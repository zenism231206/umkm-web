<?php
declare(strict_types=1);

/**
 * ZEN COFFEE — Shared Utilities, Cart Variants, Settings, and Upload Security
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    $cleanPath = ltrim($path, '/');
    if ($cleanPath === '') {
        return BASE_URL === '' ? '/' : BASE_URL . '/';
    }
    return (BASE_URL === '' ? '' : BASE_URL) . '/' . $cleanPath;
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function set_flash(string $type, string $message): void
{
    start_secure_session();
    $_SESSION['flashes'][] = [
        'type' => $type,
        'message' => $message,
    ];
}

function get_flashes(): array
{
    start_secure_session();
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return is_array($flashes) ? $flashes : [];
}

function format_rupiah(float|int|string $amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function format_date_id(string $datetime): string
{
    $ts = strtotime($datetime);
    if ($ts === false) {
        return $datetime;
    }
    $months = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $day = date('d', $ts);
    $month = $months[(int) date('n', $ts)] ?? date('M', $ts);
    $year = date('Y', $ts);
    $time = date('H:i', $ts);
    return "{$day} {$month} {$year}, {$time}";
}

/**
 * Load store settings from store_settings table with clean defaults.
 */
function get_store_settings(): array
{
    static $cached = null;
    if (is_array($cached)) {
        return $cached;
    }

    $defaults = [
        'brand_name' => APP_NAME,
        'tagline' => APP_TAGLINE,
        'store_address' => 'Jl. Ks. Tubun Dalam, Samarinda Ulu 12730',
        'store_hours' => 'Senin - Minggu, 07:00 - 22:00 WIB',
        'store_phone' => '+62 812-9000-4848',
        'store_email' => 'zenrofif123@gmail.com',
        'delivery_fee' => '10000',
        'instagram_url' => 'https://www.instagram.com/zrfadty__/',
        'tiktok_url' => 'https://tiktok.com/@zencoffee.id',
    ];

    try {
        $conn = db();
        $res = $conn->query('SELECT setting_key, setting_value FROM store_settings');
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $defaults[$row['setting_key']] = (string) $row['setting_value'];
            }
        }
    } catch (Throwable) {
        // Fallback to defaults if table not migrated yet
    }

    $cached = $defaults;
    return $cached;
}

/**
 * Structured cart items keyed by product+variant signature.
 * Backward-compatible with legacy scalar [product_id => qty] entries.
 */
function cart_items(): array
{
    start_secure_session();
    $raw = $_SESSION['cart'] ?? [];
    if (!is_array($raw)) {
        return [];
    }

    $clean = [];
    foreach ($raw as $key => $entry) {
        if (is_numeric($entry) && is_numeric($key)) {
            $pid = (int) $key;
            $qty = (int) $entry;
            if ($pid > 0 && $qty > 0) {
                $sig = "{$pid}_0_0_0_";
                $clean[$sig] = [
                    'key' => $sig,
                    'product_id' => $pid,
                    'qty' => $qty,
                    'size_id' => 0,
                    'sugar_id' => 0,
                    'ice_id' => 0,
                    'topping_ids' => [],
                ];
            }
        } elseif (is_array($entry)) {
            $pid = (int) ($entry['product_id'] ?? 0);
            $qty = (int) ($entry['qty'] ?? 0);
            if ($pid > 0 && $qty > 0) {
                $sizeId = (int) ($entry['size_id'] ?? 0);
                $sugarId = (int) ($entry['sugar_id'] ?? 0);
                $iceId = (int) ($entry['ice_id'] ?? 0);
                $tIds = array_values(array_unique(array_filter(array_map('intval', (array) ($entry['topping_ids'] ?? [])), fn($v) => $v > 0)));
                sort($tIds);
                $sig = "{$pid}_{$sizeId}_{$sugarId}_{$iceId}_" . implode('-', $tIds);
                $clean[$sig] = [
                    'key' => $sig,
                    'product_id' => $pid,
                    'qty' => $qty,
                    'size_id' => $sizeId,
                    'sugar_id' => $sugarId,
                    'ice_id' => $iceId,
                    'topping_ids' => $tIds,
                ];
            }
        }
    }

    return $clean;
}

function cart_count(): int
{
    $total = 0;
    foreach (cart_items() as $item) {
        $total += (int) $item['qty'];
    }
    return $total;
}

function make_cart_key(int $productId, int $sizeId, int $sugarId, int $iceId, array $toppingIds): string
{
    $tIds = array_values(array_unique(array_filter(array_map('intval', $toppingIds), fn($v) => $v > 0)));
    sort($tIds);
    return "{$productId}_{$sizeId}_{$sugarId}_{$iceId}_" . implode('-', $tIds);
}

/**
 * Fetch active product variants grouped by size / sugar / ice.
 */
function get_variants_by_group(): array
{
    $conn = db();
    $res = $conn->query(
        'SELECT id, group_type, nama_opsi, harga_tambahan
         FROM product_variants
         WHERE is_active = 1
         ORDER BY group_type ASC, sort_order ASC, id ASC'
    );
    $grouped = ['size' => [], 'sugar' => [], 'ice' => []];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $grouped[$row['group_type']][] = $row;
        }
    }
    return $grouped;
}

function get_active_toppings(): array
{
    $conn = db();
    $res = $conn->query('SELECT id, nama_topping, harga_tambahan FROM toppings WHERE is_active = 1 ORDER BY nama_topping ASC');
    return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
}

/**
 * Resolve selected variant & topping IDs into authoritative labels and extra unit cost.
 */
function resolve_customization(int $sizeId, int $sugarId, int $iceId, array $toppingIds): array
{
    $conn = db();
    $sizeLabel = null;
    $sugarLabel = null;
    $iceLabel = null;
    $extraPrice = 0.0;
    $toppingsSnapshot = [];

    $variantIds = array_values(array_unique(array_filter([$sizeId, $sugarId, $iceId], fn($v) => $v > 0)));
    if (!empty($variantIds)) {
        $ph = implode(',', array_fill(0, count($variantIds), '?'));
        $types = str_repeat('i', count($variantIds));
        $stmt = $conn->prepare("SELECT id, group_type, nama_opsi, harga_tambahan FROM product_variants WHERE is_active = 1 AND id IN ({$ph})");
        $stmt->bind_param($types, ...$variantIds);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        foreach ($rows as $row) {
            $vid = (int) $row['id'];
            if ($vid === $sizeId && $row['group_type'] === 'size') {
                $sizeLabel = $row['nama_opsi'];
                $extraPrice += (float) $row['harga_tambahan'];
            } elseif ($vid === $sugarId && $row['group_type'] === 'sugar') {
                $sugarLabel = $row['nama_opsi'];
                $extraPrice += (float) $row['harga_tambahan'];
            } elseif ($vid === $iceId && $row['group_type'] === 'ice') {
                $iceLabel = $row['nama_opsi'];
                $extraPrice += (float) $row['harga_tambahan'];
            }
        }
    }

    $cleanToppings = array_values(array_unique(array_filter(array_map('intval', $toppingIds), fn($v) => $v > 0)));
    if (!empty($cleanToppings)) {
        $ph = implode(',', array_fill(0, count($cleanToppings), '?'));
        $types = str_repeat('i', count($cleanToppings));
        $stmt = $conn->prepare("SELECT id, nama_topping, harga_tambahan FROM toppings WHERE is_active = 1 AND id IN ({$ph})");
        $stmt->bind_param($types, ...$cleanToppings);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        foreach ($rows as $row) {
            $price = (float) $row['harga_tambahan'];
            $extraPrice += $price;
            $toppingsSnapshot[] = [
                'id' => (int) $row['id'],
                'nama' => (string) $row['nama_topping'],
                'harga' => $price,
            ];
        }
    }

    return [
        'size_label' => $sizeLabel,
        'sugar_label' => $sugarLabel,
        'ice_label' => $iceLabel,
        'toppings' => $toppingsSnapshot,
        'extra_price' => $extraPrice,
    ];
}

function allowed_order_statuses(): array
{
    return ['pending', 'diproses', 'dikirim', 'selesai', 'dibatalkan'];
}

function order_status_meta(string $status): array
{
    $map = [
        'pending' => ['label' => 'Menunggu Pembayaran / Konfirmasi', 'class' => 'badge-yellow'],
        'diproses' => ['label' => 'Sedang Diracik Barista', 'class' => 'badge-black'],
        'dikirim' => ['label' => 'Siap Diambil / Dalam Pengantaran', 'class' => 'badge-yellow'],
        'selesai' => ['label' => 'Pesanan Selesai', 'class' => 'badge-success'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'class' => 'badge-danger'],
    ];

    return $map[$status] ?? ['label' => ucfirst($status), 'class' => 'badge-offwhite'];
}

function order_type_label(string $type): string
{
    return match ($type) {
        'dine_in' => 'Dine In (Minum di Tempat)',
        'take_away' => 'Take Away (Ambil Sendiri)',
        default => 'Delivery (Kurir)',
    };
}

function payment_method_label(string $method): string
{
    return match ($method) {
        'qris' => 'QRIS (Semua E-Wallet & Mobile Banking)',
        'va_bca' => 'Virtual Account BCA',
        'va_mandiri' => 'Virtual Account Mandiri',
        'va_bni' => 'Virtual Account BNI',
        default => 'Konfirmasi Manual',
    };
}

function payment_status_meta(string $status): array
{
    return match ($status) {
        'paid' => ['label' => 'Pembayaran Berhasil', 'class' => 'badge-success'],
        'expired' => ['label' => 'Kedaluwarsa', 'class' => 'badge-danger'],
        'failed' => ['label' => 'Gagal', 'class' => 'badge-danger'],
        default => ['label' => 'Menunggu Pembayaran', 'class' => 'badge-yellow'],
    };
}

function stock_status_meta(int $stok): array
{
    if ($stok <= 0) {
        return ['label' => 'Habis', 'class' => 'badge-danger'];
    }
    if ($stok <= LOW_STOCK_THRESHOLD) {
        return ['label' => 'Sisa ' . $stok, 'class' => 'badge-yellow'];
    }
    return ['label' => 'Tersedia (' . $stok . ')', 'class' => 'badge-success'];
}

function product_image_url(?string $filename): string
{
    if (!empty($filename)) {
        $safeName = basename($filename);
        $fullPath = UPLOAD_DIR . DIRECTORY_SEPARATOR . $safeName;
        if (is_file($fullPath)) {
            return url('assets/uploads/' . rawurlencode($safeName));
        }
    }
    return url('assets/img/placeholder.svg');
}

function upload_product_image(array $file): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['ok' => false, 'filename' => null, 'error' => 'Format unggahan berkas tidak valid.'];
    }

    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return ['ok' => false, 'filename' => null, 'error' => 'Ukuran gambar melebihi batas maksimal 2 MB.'];
        case UPLOAD_ERR_NO_FILE:
            return ['ok' => false, 'filename' => null, 'error' => 'Tidak ada berkas gambar yang dipilih.'];
        default:
            return ['ok' => false, 'filename' => null, 'error' => 'Terjadi kesalahan saat mengunggah gambar.'];
    }

    if (($file['size'] ?? 0) <= 0 || $file['size'] > MAX_UPLOAD_BYTES) {
        return ['ok' => false, 'filename' => null, 'error' => 'Ukuran gambar wajib antara 1 byte hingga 2 MB.'];
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['ok' => false, 'filename' => null, 'error' => 'Sumber berkas unggahan tidak valid.'];
    }

    $originalExt = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($originalExt, $allowedExts, true)) {
        return ['ok' => false, 'filename' => null, 'error' => 'Ekstensi berkas harus JPG, JPEG, PNG, atau WEBP.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $tmpPath) : false;
    if ($finfo) {
        finfo_close($finfo);
    }

    $mimeMap = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!is_string($mime) || !isset($mimeMap[$mime])) {
        return ['ok' => false, 'filename' => null, 'error' => 'Tipe MIME berkas tidak didukung. Gunakan gambar JPG, PNG, atau WEBP asli.'];
    }

    if (@getimagesize($tmpPath) === false) {
        return ['ok' => false, 'filename' => null, 'error' => 'Berkas bukan gambar yang valid atau rusak.'];
    }

    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true)) {
        return ['ok' => false, 'filename' => null, 'error' => 'Direktori unggahan gagal dibuat.'];
    }

    $canonicalExt = $mimeMap[$mime];
    $newFilename = 'zen_' . bin2hex(random_bytes(12)) . '.' . $canonicalExt;
    $destination = UPLOAD_DIR . DIRECTORY_SEPARATOR . $newFilename;

    if (!move_uploaded_file($tmpPath, $destination)) {
        return ['ok' => false, 'filename' => null, 'error' => 'Gagal memindahkan gambar ke folder tujuan.'];
    }

    return ['ok' => true, 'filename' => $newFilename, 'error' => null];
}

function delete_product_image(?string $filename): void
{
    if (empty($filename)) {
        return;
    }
    $safeName = basename($filename);
    $target = UPLOAD_DIR . DIRECTORY_SEPARATOR . $safeName;
    if (is_file($target)) {
        @unlink($target);
    }
}

function get_all_categories(): array
{
    $conn = db();
    $sql = 'SELECT id, nama_kategori, deskripsi FROM categories ORDER BY nama_kategori ASC';
    $res = $conn->query($sql);
    return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
}

/* ==========================================================================
   ZEN COFFEE v2 — Storefront helpers (menu scope, promos, cart, tracking)
   ========================================================================== */

function asset_url(string $relativePath): string
{
    static $cache = [];
    $relativePath = ltrim($relativePath, '/');
    if (!isset($cache[$relativePath])) {
        $full = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
        $cache[$relativePath] = url($relativePath) . (is_file($full) ? '?v=' . filemtime($full) : '');
    }
    return $cache[$relativePath];
}

function verify_csrf_flexible(): bool
{
    $header = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    $token = is_string($header) && $header !== '' ? $header : ($_POST['csrf_token'] ?? null);
    return is_string($token) && verify_csrf_token($token);
}

function json_response(array $payload, int $status = 200): never
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function slugify_label(string $value): string
{
    $slug = strtolower(trim($value));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    return trim($slug, '-');
}

function category_display_label(string $name): string
{
    $map = [
        'non coffee' => 'Non-Coffee',
        'best seller' => 'Best Seller',
    ];
    return $map[strtolower(trim($name))] ?? $name;
}

function format_date_short(?string $datetime): string
{
    if (empty($datetime)) {
        return '-';
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return (string) $datetime;
    }
    $months = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    return date('d', $ts) . ' ' . ($months[(int) date('n', $ts)] ?? date('M', $ts)) . ' ' . date('Y', $ts);
}

/**
 * SQL predicate limiting storefront menu to coffee-bar categories & flagged items.
 * Legacy UMKM products remain in the database and admin, but are not shown as ZEN COFFEE menu.
 */
function menu_scope_sql(string $p = 'p', string $c = 'c'): string
{
    return "LOWER({$c}.nama_kategori) IN ('coffee','non coffee','tea','signature','best seller') OR {$p}.is_signature = 1 OR {$p}.is_best_seller = 1";
}

function get_menu_categories(): array
{
    $order = ['coffee' => 1, 'non coffee' => 2, 'tea' => 3, 'signature' => 4, 'best seller' => 5];
    $rows = array_values(array_filter(
        get_all_categories(),
        static fn(array $c): bool => isset($order[strtolower(trim((string) $c['nama_kategori']))])
    ));
    usort($rows, static fn(array $a, array $b): int =>
        ($order[strtolower(trim((string) $a['nama_kategori']))] ?? 99) <=> ($order[strtolower(trim((string) $b['nama_kategori']))] ?? 99)
    );
    foreach ($rows as &$row) {
        $row['label'] = category_display_label((string) $row['nama_kategori']);
        $row['slug'] = slugify_label((string) $row['nama_kategori']);
    }
    unset($row);
    return $rows;
}

function get_home_menu_products(): array
{
    $conn = db();
    $scope = menu_scope_sql();
    $sql = "SELECT p.id, p.nama_produk, p.deskripsi, p.harga, p.stok, p.gambar, p.is_signature, p.is_best_seller, p.allow_customization, c.nama_kategori
            FROM products p
            INNER JOIN categories c ON c.id = p.kategori_id
            WHERE {$scope}
            ORDER BY p.is_best_seller DESC, p.is_signature DESC, p.id ASC";
    return $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
}

/* ---------- Promos ---------- */

function get_active_promos(): array
{
    try {
        $conn = db();
        $stmt = $conn->prepare('SELECT * FROM promos WHERE is_active = 1 AND (berlaku_sampai IS NULL OR berlaku_sampai >= NOW()) ORDER BY id ASC');
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    } catch (Throwable) {
        return [];
    }
}

function get_best_active_promo(): ?array
{
    $promos = get_active_promos();
    return $promos[0] ?? null;
}

function get_promo_by_code(string $code): ?array
{
    $code = strtoupper(trim($code));
    if ($code === '') {
        return null;
    }
    try {
        $conn = db();
        $stmt = $conn->prepare('SELECT * FROM promos WHERE kode = ? LIMIT 1');
        $stmt->bind_param('s', $code);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    } catch (Throwable) {
        return null;
    }
}

function promo_value_label(array $promo): string
{
    if (($promo['tipe_diskon'] ?? '') === 'percent') {
        $v = (float) $promo['nilai_diskon'];
        $num = floor($v) === $v ? (string) (int) $v : number_format($v, 1, ',', '.');
        return $num . '% OFF';
    }
    return strtoupper(format_rupiah($promo['nilai_diskon'])) . ' OFF';
}

/**
 * Validate a promo row against an items subtotal (before delivery fee).
 * @return array{ok:bool,discount:float,message:string}
 */
function calculate_promo_discount(?array $promo, float $subtotal): array
{
    if (!$promo) {
        return ['ok' => false, 'discount' => 0.0, 'message' => 'Kode promo tidak ditemukan. Periksa kembali penulisan kodenya.'];
    }
    if ((int) ($promo['is_active'] ?? 0) !== 1) {
        return ['ok' => false, 'discount' => 0.0, 'message' => 'Kode promo sudah tidak aktif.'];
    }
    if (!empty($promo['berlaku_sampai']) && strtotime((string) $promo['berlaku_sampai']) < time()) {
        return ['ok' => false, 'discount' => 0.0, 'message' => 'Kode promo sudah kedaluwarsa.'];
    }
    $min = (float) ($promo['min_pembelian'] ?? 0);
    if ($subtotal < $min) {
        return ['ok' => false, 'discount' => 0.0, 'message' => 'Minimal belanja untuk promo ' . $promo['kode'] . ' adalah ' . format_rupiah($min) . '.'];
    }
    $value = (float) ($promo['nilai_diskon'] ?? 0);
    if (($promo['tipe_diskon'] ?? 'percent') === 'percent') {
        $discount = $subtotal * ($value / 100);
        $max = $promo['maks_diskon'] ?? null;
        if ($max !== null && $max !== '' && (float) $max > 0) {
            $discount = min($discount, (float) $max);
        }
    } else {
        $discount = $value;
    }
    $discount = round(min($discount, $subtotal), 2);
    if ($discount <= 0) {
        return ['ok' => false, 'discount' => 0.0, 'message' => 'Kode promo tidak dapat digunakan untuk pesanan ini.'];
    }
    return ['ok' => true, 'discount' => $discount, 'message' => 'Promo ' . $promo['kode'] . ' diterapkan: hemat ' . format_rupiah($discount) . '.'];
}

/* ---------- Cart snapshot for AJAX drawer ---------- */

function cart_detailed(): array
{
    $conn = db();
    $cart = cart_items();
    $result = ['items' => [], 'count' => 0, 'subtotal' => 0.0, 'subtotal_formatted' => format_rupiah(0), 'has_stock_issue' => false];
    if (empty($cart)) {
        return $result;
    }

    $ids = array_values(array_unique(array_map(static fn(array $c): int => (int) $c['product_id'], $cart)));
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('i', count($ids));
    $stmt = $conn->prepare(
        "SELECT p.id, p.nama_produk, p.harga, p.stok, p.gambar, c.nama_kategori
         FROM products p INNER JOIN categories c ON c.id = p.kategori_id
         WHERE p.id IN ({$ph})"
    );
    $stmt->bind_param($types, ...$ids);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $byId = [];
    foreach ($rows as $r) {
        $byId[(int) $r['id']] = $r;
    }
    $qtyByPid = [];
    foreach ($cart as $entry) {
        $pid = (int) $entry['product_id'];
        $qtyByPid[$pid] = ($qtyByPid[$pid] ?? 0) + (int) $entry['qty'];
    }

    foreach ($cart as $key => $entry) {
        $pid = (int) $entry['product_id'];
        if (!isset($byId[$pid])) {
            unset($_SESSION['cart'][$key]);
            continue;
        }
        $p = $byId[$pid];
        $stok = (int) $p['stok'];
        if ($stok < ($qtyByPid[$pid] ?? 0)) {
            $result['has_stock_issue'] = true;
        }
        $custom = resolve_customization((int) $entry['size_id'], (int) $entry['sugar_id'], (int) $entry['ice_id'], (array) $entry['topping_ids']);
        $unit = (float) $p['harga'] + (float) $custom['extra_price'];
        $qty = (int) $entry['qty'];
        $subtotal = $unit * $qty;
        $otherQty = max(0, ($qtyByPid[$pid] ?? 0) - $qty);
        $maxQty = max(0, $stok - $otherQty);

        $result['items'][] = [
            'key' => $key,
            'product_id' => $pid,
            'nama' => (string) $p['nama_produk'],
            'kategori' => category_display_label((string) $p['nama_kategori']),
            'gambar' => product_image_url($p['gambar']),
            'url' => url('pages/product.php?id=' . $pid),
            'qty' => $qty,
            'stok' => $stok,
            'max_qty' => $maxQty,
            'unit_price' => $unit,
            'unit_price_formatted' => format_rupiah($unit),
            'subtotal' => $subtotal,
            'subtotal_formatted' => format_rupiah($subtotal),
            'options' => array_values(array_filter([$custom['size_label'], $custom['sugar_label'], $custom['ice_label']])),
            'toppings' => array_map(static fn(array $t): string => (string) $t['nama'], $custom['toppings']),
        ];
        $result['count'] += $qty;
        $result['subtotal'] += $subtotal;
    }

    $result['subtotal'] = round($result['subtotal'], 2);
    $result['subtotal_formatted'] = format_rupiah($result['subtotal']);
    return $result;
}

/* ---------- Public order tracking (no personal data exposed) ---------- */

function track_order_by_code(string $code): ?array
{
    $code = strtoupper(trim($code));
    if (!preg_match('/^[A-Z0-9][A-Z0-9-]{5,39}$/', $code)) {
        return null;
    }
    $conn = db();
    $stmt = $conn->prepare(
        'SELECT id, kode_pesanan, order_type, total_harga, discount_amount, promo_code, payment_method, payment_status, status, created_at, updated_at
         FROM orders WHERE kode_pesanan = ? LIMIT 1'
    );
    $stmt->bind_param('s', $code);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$order) {
        return null;
    }

    $itemStmt = $conn->prepare(
        'SELECT od.jumlah, od.harga_satuan, od.subtotal, od.size_option, od.sugar_option, od.ice_option, od.toppings_json, p.nama_produk, p.gambar
         FROM order_details od INNER JOIN products p ON p.id = od.product_id
         WHERE od.order_id = ? ORDER BY od.id ASC'
    );
    $itemStmt->bind_param('i', $order['id']);
    $itemStmt->execute();
    $rows = $itemStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $itemStmt->close();

    $items = [];
    foreach ($rows as $r) {
        $tops = [];
        if (!empty($r['toppings_json'])) {
            $decoded = json_decode((string) $r['toppings_json'], true);
            if (is_array($decoded)) {
                foreach ($decoded as $t) {
                    if (isset($t['nama'])) {
                        $tops[] = (string) $t['nama'];
                    }
                }
            }
        }
        $items[] = [
            'nama' => (string) $r['nama_produk'],
            'gambar' => product_image_url($r['gambar']),
            'qty' => (int) $r['jumlah'],
            'options' => array_values(array_filter([$r['size_option'] ?? null, $r['sugar_option'] ?? null, $r['ice_option'] ?? null])),
            'toppings' => $tops,
            'subtotal_formatted' => format_rupiah($r['subtotal']),
        ];
    }

    $status = (string) $order['status'];
    $pay = (string) ($order['payment_status'] ?? 'unpaid');
    $stage = match ($status) {
        'selesai' => 4,
        'dikirim' => 3,
        'diproses' => 2,
        'dibatalkan' => 0,
        default => $pay === 'paid' ? 1 : 0,
    };
    $statusMeta = order_status_meta($status);
    $payMeta = payment_status_meta($pay);

    return [
        'kode_pesanan' => (string) $order['kode_pesanan'],
        'status' => $status,
        'status_label' => $statusMeta['label'],
        'payment_status' => $pay,
        'payment_label' => $payMeta['label'],
        'order_type_label' => order_type_label((string) ($order['order_type'] ?? 'delivery')),
        'payment_method_label' => payment_method_label((string) ($order['payment_method'] ?? 'manual')),
        'stage' => $stage,
        'cancelled' => $status === 'dibatalkan',
        'created_at' => format_date_id((string) $order['created_at']),
        'updated_at' => format_date_id((string) $order['updated_at']),
        'total_formatted' => format_rupiah($order['total_harga']),
        'discount_formatted' => ((float) ($order['discount_amount'] ?? 0) > 0) ? format_rupiah($order['discount_amount']) : null,
        'promo_code' => $order['promo_code'] ?: null,
        'items' => $items,
        'track_url' => url('pages/track.php?kode=' . rawurlencode((string) $order['kode_pesanan'])),
    ];
}

/* ---------- Shared product card renderer (home, catalog, related) ---------- */

function product_card_tokens(array $item): array
{
    $tokens = [];
    $catSlug = slugify_label((string) ($item['nama_kategori'] ?? ''));
    if ($catSlug !== '') {
        $tokens[] = $catSlug;
    }
    if ((int) ($item['is_signature'] ?? 0) === 1) {
        $tokens[] = 'signature';
    }
    if ((int) ($item['is_best_seller'] ?? 0) === 1) {
        $tokens[] = 'best-seller';
    }
    return array_values(array_unique($tokens));
}

function render_product_card(array $item, array $opts = []): string
{
    $id = (int) $item['id'];
    $name = (string) $item['nama_produk'];
    $desc = trim((string) ($item['deskripsi'] ?? ''));
    $price = (float) $item['harga'];
    $stock = (int) $item['stok'];
    $img = product_image_url($item['gambar'] ?? null);
    $productUrl = url('pages/product.php?id=' . $id);
    $catLabel = category_display_label((string) ($item['nama_kategori'] ?? ''));
    $tokens = product_card_tokens($item);
    $order = (int) ($opts['order'] ?? $id);
    $eager = !empty($opts['eager']);
    $admin = is_admin();
    $isBest = (int) ($item['is_best_seller'] ?? 0) === 1;
    $isSignature = (int) ($item['is_signature'] ?? 0) === 1;

    $shortDesc = mb_strlen($desc) > 112 ? rtrim(mb_substr($desc, 0, 110)) . '…' : $desc;
    $soldWeight = ($isBest ? 200 : 0) + ($isSignature ? 20 : 0) + (int) round($price / 1000);
    $stockLabel = $stock > 0 ? 'Tersedia' : 'Habis';
    $quickStock = $stock > 0 ? 'Stok tersedia (' . $stock . ' porsi)' : 'Stok habis';

    $badges = [];
    if ($isBest) {
        $badges[] = '<span class="pc-badge is-bestseller">Best Seller</span>';
    }
    if ($isSignature) {
        $badges[] = '<span class="pc-badge is-signature">Signature</span>';
    }
    if ($stock <= 0) {
        $badges[] = '<span class="pc-badge is-soldout">Sold Out</span>';
    }
    $badges = array_slice($badges, 0, 2);

    ob_start();
    ?>
<article class="product-card"<?= !empty($opts['hidden']) ? ' hidden' : '' ?>
  data-product-card
  data-id="<?= $id ?>"
  data-order="<?= $order ?>"
  data-price="<?= e((string) $price) ?>"
  data-name="<?= e($name) ?>"
  data-desc="<?= e($desc) ?>"
  data-category="<?= e(implode(' ', $tokens)) ?>"
  data-category-label="<?= e($catLabel) ?>"
  data-bestseller="<?= $isBest ? '1' : '0' ?>"
  data-sold="<?= $soldWeight ?>"
>
  <div class="pc-media-hold">
    <a class="product-card-media" href="<?= e($productUrl) ?>" aria-label="Lihat detail <?= e($name) ?>">
      <img
        src="<?= e($img) ?>"
        alt="<?= e($name) ?>"
        width="800"
        height="600"
        loading="<?= $eager ? 'eager' : 'lazy' ?>"
        decoding="async"
      >
    </a>
    <?php if ($badges): ?>
      <div class="pc-badges"><?= implode('', $badges) ?></div>
    <?php endif; ?>
    <button
      type="button"
      class="wishlist-btn"
      data-wishlist="<?= $id ?>"
      data-wishlist-name="<?= e($name) ?>"
      aria-label="Tambah <?= e($name) ?> ke wishlist"
      aria-pressed="false"
    >
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7.5-4.6-9.5-9.2C1 8.3 3.1 5 6.6 5c2 0 3.6 1.1 5.4 3 1.8-1.9 3.4-3 5.4-3 3.5 0 5.6 3.3 4.1 6.8C19.5 16.4 12 21 12 21z"/></svg>
    </button>
    <button
      type="button"
      class="quick-view-btn"
      data-id="<?= $id ?>"
      data-name="<?= e($name) ?>"
      data-desc="<?= e($desc) ?>"
      data-category="<?= e($catLabel) ?>"
      data-price="<?= e(format_rupiah($price)) ?>"
      data-image="<?= e($img) ?>"
      data-url="<?= e($productUrl) ?>"
      data-stock="<?= e($quickStock) ?>"
      data-stock-ok="<?= $stock > 0 ? '1' : '0' ?>"
    >Quick View</button>
  </div>
  <div class="product-card-body">
    <span class="product-card-kicker">
      <span><?= e($catLabel) ?></span>
      <span class="tabular-nums"><?= e($stockLabel) ?></span>
    </span>
    <h3 class="product-card-title">
      <a href="<?= e($productUrl) ?>"><?= e($name) ?></a>
    </h3>
    <p class="product-card-desc"><?= e($shortDesc) ?></p>
    <div class="product-card-footer">
      <span class="product-price tabular-nums"><?= e(format_rupiah($price)) ?></span>
      <?php if ($stock > 0 && !$admin): ?>
        <form class="card-actions" method="post" action="<?= e(url('customer/cart.php')) ?>" data-cart-form>
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="add">
          <input type="hidden" name="product_id" value="<?= $id ?>">
          <div class="card-qty" data-qty-stepper>
            <button type="button" data-qty-dec aria-label="Kurangi jumlah <?= e($name) ?>">−</button>
            <input type="number" name="qty" value="1" min="1" max="<?= $stock ?>" inputmode="numeric" data-card-qty aria-label="Jumlah <?= e($name) ?>">
            <button type="button" data-qty-inc aria-label="Tambah jumlah <?= e($name) ?>">+</button>
          </div>
          <button type="submit" class="card-add-btn" aria-label="Tambah <?= e($name) ?> ke keranjang">+ Tambah</button>
        </form>
      <?php elseif ($stock <= 0): ?>
        <span class="badge badge-danger">Habis</span>
      <?php else: ?>
        <a class="btn btn-sm btn-pill" href="<?= e($productUrl) ?>">Detail</a>
      <?php endif; ?>
    </div>
  </div>
</article>
    <?php
    return trim((string) ob_get_clean());
}

<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_customer();

$conn = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_die();

    $action = (string) ($_POST['action'] ?? '');
    $productId = (int) ($_POST['product_id'] ?? 0);
    $itemKey = trim((string) ($_POST['item_key'] ?? ''));
    $qty = (int) ($_POST['qty'] ?? 1);

    $_SESSION['cart'] = cart_items();

    if ($action === 'add' && $productId > 0) {
        $stmt = $conn->prepare('SELECT id, nama_produk, stok, allow_customization FROM products WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $productId);
        $stmt->execute();
        $prod = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$prod) {
            set_flash('error', 'Menu tidak ditemukan.');
        } elseif ((int) $prod['stok'] <= 0) {
            set_flash('error', 'Maaf, stok menu sedang habis.');
        } else {
            $allowCustom = (int) ($prod['allow_customization'] ?? 1) === 1;
            $sizeId = $allowCustom ? (int) ($_POST['size_id'] ?? 0) : 0;
            $sugarId = $allowCustom ? (int) ($_POST['sugar_id'] ?? 0) : 0;
            $iceId = $allowCustom ? (int) ($_POST['ice_id'] ?? 0) : 0;
            $toppingIds = $allowCustom ? array_map('intval', (array) ($_POST['topping_ids'] ?? [])) : [];

            $key = make_cart_key($productId, $sizeId, $sugarId, $iceId, $toppingIds);

            $otherQtySameProduct = 0;
            foreach ($_SESSION['cart'] as $k => $entry) {
                if ($k !== $key && (int) $entry['product_id'] === $productId) {
                    $otherQtySameProduct += (int) $entry['qty'];
                }
            }
            $maxAllowedForKey = max(0, (int) $prod['stok'] - $otherQtySameProduct);
            $currentQty = (int) ($_SESSION['cart'][$key]['qty'] ?? 0);
            $desiredQty = $currentQty + max(1, $qty);

            if ($maxAllowedForKey <= 0) {
                set_flash('warning', 'Jumlah total "' . $prod['nama_produk'] . '" di keranjang sudah mencapai batas stok.');
            } else {
                $finalQty = min($maxAllowedForKey, $desiredQty);
                $_SESSION['cart'][$key] = [
                    'key' => $key,
                    'product_id' => $productId,
                    'qty' => $finalQty,
                    'size_id' => $sizeId,
                    'sugar_id' => $sugarId,
                    'ice_id' => $iceId,
                    'topping_ids' => array_values(array_unique(array_filter($toppingIds, fn($v) => $v > 0))),
                ];
                set_flash('success', $prod['nama_produk'] . ' ditambahkan ke keranjang.');
            }
        }
        redirect('customer/cart.php');
    }

    if ($action === 'update' && $itemKey !== '' && isset($_SESSION['cart'][$itemKey])) {
        $entry = $_SESSION['cart'][$itemKey];
        $pid = (int) $entry['product_id'];

        if ($qty <= 0) {
            unset($_SESSION['cart'][$itemKey]);
            set_flash('success', 'Item dihapus dari keranjang.');
        } else {
            $stmt = $conn->prepare('SELECT nama_produk, stok FROM products WHERE id = ? LIMIT 1');
            $stmt->bind_param('i', $pid);
            $stmt->execute();
            $prod = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$prod || (int) $prod['stok'] <= 0) {
                unset($_SESSION['cart'][$itemKey]);
                set_flash('warning', 'Menu sudah habis dan dihapus dari keranjang.');
            } else {
                $otherQty = 0;
                foreach ($_SESSION['cart'] as $k => $eItem) {
                    if ($k !== $itemKey && (int) $eItem['product_id'] === $pid) {
                        $otherQty += (int) $eItem['qty'];
                    }
                }
                $maxForLine = max(1, (int) $prod['stok'] - $otherQty);
                $clamped = min($maxForLine, $qty);
                $_SESSION['cart'][$itemKey]['qty'] = $clamped;
                if ($qty > $maxForLine) {
                    set_flash('warning', 'Jumlah disesuaikan ke sisa stok tersedia (' . $maxForLine . ').');
                } else {
                    set_flash('success', 'Jumlah keranjang diperbarui.');
                }
            }
        }
        redirect('customer/cart.php');
    }

    if ($action === 'remove' && $itemKey !== '') {
        unset($_SESSION['cart'][$itemKey]);
        set_flash('success', 'Menu dihapus dari keranjang.');
        redirect('customer/cart.php');
    }

    if ($action === 'clear') {
        $_SESSION['cart'] = [];
        set_flash('success', 'Keranjang berhasil dikosongkan.');
        redirect('customer/cart.php');
    }
}

$cart = cart_items();
$items = [];
$baseTotal = 0.0;
$extraTotal = 0.0;
$grandTotal = 0.0;
$hasStockIssue = false;

if (!empty($cart)) {
    $ids = array_values(array_unique(array_map(fn($c) => (int) $c['product_id'], $cart)));
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('i', count($ids));

    $sql = "SELECT p.id, p.nama_produk, p.harga, p.stok, p.gambar, c.nama_kategori
            FROM products p
            INNER JOIN categories c ON c.id = p.kategori_id
            WHERE p.id IN ({$ph})";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$ids);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $byId = [];
    foreach ($rows as $r) {
        $byId[(int) $r['id']] = $r;
    }

    $qtyTotalsByPid = [];
    foreach ($cart as $entry) {
        $pid = (int) $entry['product_id'];
        $qtyTotalsByPid[$pid] = ($qtyTotalsByPid[$pid] ?? 0) + (int) $entry['qty'];
    }

    foreach ($cart as $key => $entry) {
        $pid = (int) $entry['product_id'];
        if (!isset($byId[$pid])) {
            unset($_SESSION['cart'][$key]);
            continue;
        }
        $p = $byId[$pid];
        if ((int) $p['stok'] < ($qtyTotalsByPid[$pid] ?? 0)) {
            $hasStockIssue = true;
        }

        $custom = resolve_customization(
            (int) $entry['size_id'],
            (int) $entry['sugar_id'],
            (int) $entry['ice_id'],
            (array) $entry['topping_ids']
        );

        $unitBase = (float) $p['harga'];
        $unitExtra = (float) $custom['extra_price'];
        $unitFinal = $unitBase + $unitExtra;
        $qty = (int) $entry['qty'];

        $baseTotal += $unitBase * $qty;
        $extraTotal += $unitExtra * $qty;
        $subtotal = $unitFinal * $qty;
        $grandTotal += $subtotal;

        $items[] = [
            'key' => $key,
            'product' => $p,
            'custom' => $custom,
            'qty' => $qty,
            'unit_price' => $unitFinal,
            'subtotal' => $subtotal,
        ];
    }
}

$pageTitle = 'Keranjang Belanja';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section-block">
  <div class="container">
    <div class="section-header">
      <div>
        <h1 class="section-title">Keranjang Belanja</h1>
        <p class="section-subtitle">Periksa kembali pesanan Anda sebelum melanjutkan ke checkout.</p>
      </div>
      <a class="btn btn-pill btn-sm" href="<?= e(url('pages/catalog.php')) ?>">Lanjut Belanja</a>
    </div>

    <?php if (empty($items)): ?>
      <div class="empty-state">
        <h2>Keranjang Masih Kosong</h2>
        <p>Belum ada sajian ZEN COFFEE di keranjang Anda. Jelajahi menu favorit kami sekarang.</p>
        <a class="btn btn-primary btn-pill" href="<?= e(url('pages/catalog.php')) ?>">Explore Menu →</a>
      </div>
    <?php else: ?>
      <?php if ($hasStockIssue): ?>
        <div class="alert alert-warning" style="margin-bottom: 1.5rem;">
          <span>Sebagian jumlah pesanan melebihi stok tersedia. Mohon sesuaikan sebelum checkout.</span>
        </div>
      <?php endif; ?>

      <div class="cart-layout">
        <div class="panel-box" style="display: grid; gap: 1rem;">
          <?php foreach ($items as $entry): ?>
            <?php
            $p = $entry['product'];
            $pid = (int) $p['id'];
            $stok = (int) $p['stok'];
            $c = $entry['custom'];
            $variantTags = array_filter([
                $c['size_label'],
                $c['sugar_label'],
                $c['ice_label'],
            ]);
            ?>
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; padding-bottom: 1rem; border-bottom: var(--border-subtle);">
              <div class="cart-item-cell" style="flex: 1 1 260px;">
                <img class="cart-thumb" src="<?= e(product_image_url($p['gambar'])) ?>" alt="<?= e($p['nama_produk']) ?>" width="60" height="60">
                <div>
                  <a href="<?= e(url('pages/product.php?id=' . $pid)) ?>" style="font-weight: 700; display: block;">
                    <?= e($p['nama_produk']) ?>
                  </a>
                  <?php if (!empty($variantTags)): ?>
                    <div style="font-size: 0.82rem; color: var(--muted);">
                      <?= e(implode(' | ', $variantTags)) ?>
                    </div>
                  <?php endif; ?>
                  <?php if (!empty($c['toppings'])): ?>
                    <div style="font-size: 0.82rem; color: var(--charcoal);">
                      + <?= e(implode(', ', array_map(fn($t) => $t['nama'], $c['toppings']))) ?>
                    </div>
                  <?php endif; ?>
                  <div style="font-size: 0.82rem; color: var(--muted);" class="tabular-nums">
                    <?= e(format_rupiah($entry['unit_price'])) ?> / cup
                  </div>
                </div>
              </div>

              <div class="action-row" style="gap: 0.75rem;">
                <form method="post" action="<?= e(url('customer/cart.php')) ?>" class="action-row" style="margin: 0;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="update">
                  <input type="hidden" name="item_key" value="<?= e($entry['key']) ?>">
                  <div class="qty-stepper" data-qty-stepper>
                    <button type="button" class="qty-stepper-btn" data-qty-dec aria-label="Kurangi jumlah">−</button>
                    <input
                      class="qty-input tabular-nums"
                      name="qty"
                      type="number"
                      min="1"
                      max="<?= max(1, $stok) ?>"
                      value="<?= (int) $entry['qty'] ?>"
                      aria-label="Jumlah <?= e($p['nama_produk']) ?>"
                    >
                    <button type="button" class="qty-stepper-btn" data-qty-inc aria-label="Tambah jumlah">+</button>
                  </div>
                  <button type="submit" class="btn btn-sm">Ubah</button>
                </form>

                <strong class="tabular-nums" style="min-width: 96px; text-align: right;"><?= e(format_rupiah($entry['subtotal'])) ?></strong>

                <form method="post" action="<?= e(url('customer/cart.php')) ?>" data-confirm="Hapus item ini dari keranjang?" style="margin: 0;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="remove">
                  <input type="hidden" name="item_key" value="<?= e($entry['key']) ?>">
                  <button type="submit" class="nav-icon-btn" aria-label="Hapus <?= e($p['nama_produk']) ?>">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                      <polyline points="3 6 5 6 21 6"></polyline>
                      <path d="M19 6l-1 14H6L5 6"></path>
                      <path d="M10 11v6M14 11v6"></path>
                    </svg>
                  </button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>

          <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 0.25rem;">
            <div class="retro-checker-corner" aria-hidden="true"></div>
            <form method="post" action="<?= e(url('customer/cart.php')) ?>" data-confirm="Kosongkan seluruh keranjang?" style="margin: 0;">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="clear">
              <button type="submit" class="btn btn-sm">Kosongkan Keranjang</button>
            </form>
          </div>
        </div>

        <aside class="panel-box">
          <h2 style="font-size: 1.4rem; font-weight: 800;">Ringkasan Belanja</h2>

          <div class="summary-list">
            <div class="summary-row">
              <span>Total Gelas / Item</span>
              <strong class="tabular-nums"><?= cart_count() ?> item</strong>
            </div>
            <div class="summary-row">
              <span>Harga Dasar Menu</span>
              <span class="tabular-nums"><?= e(format_rupiah($baseTotal)) ?></span>
            </div>
            <div class="summary-row">
              <span>Biaya Varian &amp; Topping</span>
              <span class="tabular-nums"><?= e(format_rupiah($extraTotal)) ?></span>
            </div>
            <div class="summary-row summary-total">
              <span>Subtotal</span>
              <span class="tabular-nums"><?= e(format_rupiah($grandTotal)) ?></span>
            </div>
          </div>

          <div class="form-stack">
            <a class="btn btn-primary btn-pill btn-block" href="<?= e(url('customer/checkout.php')) ?>">
              Lanjut ke Checkout →
            </a>
            <a class="btn btn-pill btn-block" href="<?= e(url('pages/catalog.php')) ?>">Lanjut Belanja</a>
          </div>
        </aside>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

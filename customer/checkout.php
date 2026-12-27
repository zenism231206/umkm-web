<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_customer();

$cart = cart_items();
if (empty($cart)) {
    set_flash('warning', 'Keranjang Anda kosong. Pilih menu ZEN COFFEE terlebih dahulu.');
    redirect('pages/catalog.php');
}

$conn = db();
$user = current_user();
$settings = get_store_settings();
$configuredDeliveryFee = (float) ($settings['delivery_fee'] ?? 10000);

// Load preview items authoritatively from DB
$ids = array_values(array_unique(array_map(fn($c) => (int) $c['product_id'], $cart)));
$ph = implode(',', array_fill(0, count($ids), '?'));
$types = str_repeat('i', count($ids));

$previewStmt = $conn->prepare("SELECT id, nama_produk, harga, stok FROM products WHERE id IN ({$ph})");
$previewStmt->bind_param($types, ...$ids);
$previewStmt->execute();
$rows = $previewStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$previewStmt->close();

$productsById = [];
foreach ($rows as $row) {
    $productsById[(int) $row['id']] = $row;
}

$previewItems = [];
$previewSubtotal = 0.0;
foreach ($cart as $entry) {
    $pid = (int) $entry['product_id'];
    if (!isset($productsById[$pid])) {
        continue;
    }
    $prod = $productsById[$pid];
    $custom = resolve_customization(
        (int) $entry['size_id'],
        (int) $entry['sugar_id'],
        (int) $entry['ice_id'],
        (array) $entry['topping_ids']
    );
    $unitPrice = (float) $prod['harga'] + (float) $custom['extra_price'];
    $lineSub = $unitPrice * (int) $entry['qty'];
    $previewSubtotal += $lineSub;

    $previewItems[] = [
        'product' => $prod,
        'custom' => $custom,
        'qty' => (int) $entry['qty'],
        'unit_price' => $unitPrice,
        'subtotal' => $lineSub,
    ];
}

if (empty($previewItems)) {
    $_SESSION['cart'] = [];
    set_flash('error', 'Menu di keranjang tidak lagi tersedia.');
    redirect('pages/catalog.php');
}

$errors = [];
$namaPenerima = $user['nama'] ?? '';
$noTelepon = '';
$orderType = 'take_away';
$alamat = '';
$catatan = '';
$paymentMethod = 'qris';
$promoCodeInput = '';

$penerapanPromo = [
    'code' => '',
    'discount' => 0.0,
    'message' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_die();

    $namaPenerima = trim((string) ($_POST['nama_penerima'] ?? ''));
    $noTelepon = trim((string) ($_POST['no_telepon'] ?? ''));
    $orderType = (string) ($_POST['order_type'] ?? 'take_away');
    $alamat = trim((string) ($_POST['alamat_pengiriman'] ?? ''));
    $catatan = trim((string) ($_POST['catatan'] ?? ''));
    $paymentMethod = (string) ($_POST['payment_method'] ?? 'qris');
    $promoCodeInput = strtoupper(trim((string) ($_POST['promo_code'] ?? '')));

    if (mb_strlen($namaPenerima) < 3) {
        $errors[] = 'Nama pelanggan minimal 3 karakter.';
    }
    if (!preg_match('/^[0-9+\-\s]{8,20}$/', $noTelepon)) {
        $errors[] = 'Nomor telepon wajib valid (8–20 digit/karakter).';
    }
    if (!in_array($orderType, ['dine_in', 'take_away', 'delivery'], true)) {
        $errors[] = 'Pilih jenis pesanan yang valid.';
    }
    if ($orderType === 'delivery' && mb_strlen($alamat) < 10) {
        $errors[] = 'Alamat pengantaran lengkap minimal 10 karakter untuk pesanan Delivery.';
    }
    if (!in_array($paymentMethod, ['qris', 'va_bca', 'va_mandiri', 'va_bni'], true)) {
        $errors[] = 'Pilih metode pembayaran QRIS atau Virtual Account.';
    }

    if (empty($errors)) {
        $effectiveAlamat = $orderType === 'delivery'
            ? $alamat
            : ($orderType === 'dine_in' ? 'Dine In — Bar ZEN COFFEE Samarinda' : 'Take Away — Bar ZEN COFFEE Samarinda');
        $effectiveDeliveryFee = $orderType === 'delivery' ? $configuredDeliveryFee : 0.0;

        try {
            $conn->begin_transaction();

            // Aggregate quantities per product_id to safely check & lock stock
            $qtyByProduct = [];
            foreach ($cart as $entry) {
                $pid = (int) $entry['product_id'];
                $qtyByProduct[$pid] = ($qtyByProduct[$pid] ?? 0) + (int) $entry['qty'];
            }

            $lockStmt = $conn->prepare('SELECT id, nama_produk, harga, stok FROM products WHERE id = ? FOR UPDATE');
            $lockedProducts = [];
            foreach ($qtyByProduct as $pid => $totalQtyNeeded) {
                if ($totalQtyNeeded <= 0) {
                    throw new RuntimeException('Jumlah pembelian tidak valid.');
                }
                $lockStmt->bind_param('i', $pid);
                $lockStmt->execute();
                $lp = $lockStmt->get_result()->fetch_assoc();
                if (!$lp) {
                    throw new RuntimeException('Salah satu menu tidak ditemukan.');
                }
                if ((int) $lp['stok'] < $totalQtyNeeded) {
                    throw new RuntimeException(
                        'Stok "' . $lp['nama_produk'] . '" tidak mencukupi (tersisa ' . (int) $lp['stok'] . ').'
                    );
                }
                $lockedProducts[$pid] = $lp;
            }
            $lockStmt->close();

            // Build authoritative line items
            $verifiedLines = [];
            $itemsTotal = 0.0;
            foreach ($cart as $entry) {
                $pid = (int) $entry['product_id'];
                $qty = (int) $entry['qty'];
                $lp = $lockedProducts[$pid];

                $custom = resolve_customization(
                    (int) $entry['size_id'],
                    (int) $entry['sugar_id'],
                    (int) $entry['ice_id'],
                    (array) $entry['topping_ids']
                );

                $unitPrice = (float) $lp['harga'] + (float) $custom['extra_price'];
                $lineSubtotal = $unitPrice * $qty;
                $itemsTotal += $lineSubtotal;

                $verifiedLines[] = [
                    'product_id' => $pid,
                    'size_option' => $custom['size_label'],
                    'sugar_option' => $custom['sugar_label'],
                    'ice_option' => $custom['ice_label'],
                    'toppings_json' => !empty($custom['toppings']) ? json_encode($custom['toppings'], JSON_UNESCAPED_UNICODE) : null,
                    'extra_price' => (float) $custom['extra_price'],
                    'qty' => $qty,
                    'harga_satuan' => $unitPrice,
                    'subtotal' => $lineSubtotal,
                ];
            }

            // Validate promo code server-side inside the same transaction
            $appliedPromoCode = null;
            $discountAmount = 0.0;
            if ($promoCodeInput !== '') {
                $promoRow = get_promo_by_code($promoCodeInput);
                $promoCheck = calculate_promo_discount($promoRow, $itemsTotal);
                if (!$promoCheck['ok']) {
                    throw new RuntimeException($promoCheck['message']);
                }
                $appliedPromoCode = (string) $promoRow['kode'];
                $discountAmount = round((float) $promoCheck['discount'], 2);
            }

            $grandTotal = max(0.0, $itemsTotal - $discountAmount) + $effectiveDeliveryFee;
            $kodePesanan = 'ZEN-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $userId = (int) $user['id'];
            $paymentStatus = 'unpaid';
            $orderStatus = 'pending';

            $orderStmt = $conn->prepare(
                'INSERT INTO orders (user_id, kode_pesanan, nama_penerima, no_telepon, alamat_pengiriman, order_type, delivery_fee, catatan, promo_code, discount_amount, total_harga, payment_method, payment_status, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $orderStmt->bind_param(
                'isssssdssddsss',
                $userId,
                $kodePesanan,
                $namaPenerima,
                $noTelepon,
                $effectiveAlamat,
                $orderType,
                $effectiveDeliveryFee,
                $catatan,
                $appliedPromoCode,
                $discountAmount,
                $grandTotal,
                $paymentMethod,
                $paymentStatus,
                $orderStatus
            );
            $orderStmt->execute();
            $orderId = (int) $orderStmt->insert_id;
            $orderStmt->close();

            $detailStmt = $conn->prepare(
                'INSERT INTO order_details (order_id, product_id, size_option, sugar_option, ice_option, toppings_json, extra_price, jumlah, harga_satuan, subtotal)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            foreach ($verifiedLines as $line) {
                $detailStmt->bind_param(
                    'iissssdidd',
                    $orderId,
                    $line['product_id'],
                    $line['size_option'],
                    $line['sugar_option'],
                    $line['ice_option'],
                    $line['toppings_json'],
                    $line['extra_price'],
                    $line['qty'],
                    $line['harga_satuan'],
                    $line['subtotal']
                );
                $detailStmt->execute();
            }
            $detailStmt->close();

            $stockStmt = $conn->prepare('UPDATE products SET stok = stok - ? WHERE id = ? AND stok >= ?');
            foreach ($qtyByProduct as $pid => $qtyNeeded) {
                $stockStmt->bind_param('iii', $qtyNeeded, $pid, $qtyNeeded);
                $stockStmt->execute();
                if ($stockStmt->affected_rows !== 1) {
                    throw new RuntimeException('Gagal memperbarui stok secara aman.');
                }
            }
            $stockStmt->close();

            // Generate payment instruction (QRIS or Virtual Account)
            $payRef = 'PAY-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $vaNumber = null;
            $qrisPayload = null;

            if ($paymentMethod === 'qris') {
                $qrisPayload = "00020101021226580014ID.ZENCOFFEE.QRIS0215{$kodePesanan}520458145303360540" . (int) round($grandTotal) . "5802ID5910ZEN COFFEE6009SAMARINDA6304";
            } else {
                $prefixMap = ['va_bca' => '3901', 'va_mandiri' => '8890', 'va_bni' => '8241'];
                $prefix = $prefixMap[$paymentMethod] ?? '8800';
                $digits = preg_replace('/\D/', '', $noTelepon);
                $tail = str_pad(substr($digits ?: (string) $orderId, -8), 8, '0', STR_PAD_LEFT);
                $vaNumber = $prefix . $tail . str_pad((string) ($orderId % 10000), 4, '0', STR_PAD_LEFT);
            }

            $expiresAt = date('Y-m-d H:i:s', time() + 1800);
            $payStmt = $conn->prepare(
                "INSERT INTO payments (order_id, payment_reference, method, va_number, qris_payload, amount, status, expires_at)
                 VALUES (?, ?, ?, ?, ?, ?, 'pending', ?)"
            );
            $payStmt->bind_param('issssds', $orderId, $payRef, $paymentMethod, $vaNumber, $qrisPayload, $grandTotal, $expiresAt);
            $payStmt->execute();
            $payStmt->close();

            $conn->commit();
            $_SESSION['cart'] = [];

            set_flash('success', 'Pesanan ' . $kodePesanan . ' dibuat! Selesaikan pembayaran Anda di bawah ini.');
            redirect('customer/payment.php?order_id=' . $orderId);
        } catch (Throwable $e) {
            $conn->rollback();
            $errors[] = $e->getMessage();
        }
    }
}

// Preview promo state (keeps UI in sync after validation errors without trusting client math)
if ($promoCodeInput !== '') {
    $previewPromoRow = get_promo_by_code($promoCodeInput);
    $previewPromoCheck = calculate_promo_discount($previewPromoRow, $previewSubtotal);
    $penerapanPromo['message'] = $previewPromoCheck['message'];
    if ($previewPromoCheck['ok']) {
        $penerapanPromo['code'] = (string) $previewPromoRow['kode'];
        $penerapanPromo['discount'] = round((float) $previewPromoCheck['discount'], 2);
    }
}
$previewPromoCode = (string) $penerapanPromo['code'];
$previewPromoDiscount = (float) $penerapanPromo['discount'];
$previewPromoMsg = (string) $penerapanPromo['message'];
$previewFee = $orderType === 'delivery' ? $configuredDeliveryFee : 0.0;
$previewGrand = max(0.0, $previewSubtotal - $previewPromoDiscount) + $previewFee;

$pageTitle = 'Checkout Pesanan';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section-block">
  <div class="container">
    <div class="section-header">
      <div>
        <span class="badge badge-yellow" style="margin-bottom: 0.5rem;">CHECKOUT CEPAT</span>
        <h1 class="section-title">Selesaikan Pesanan</h1>
        <p class="section-subtitle">Pilih cara menikmati kopi Anda dan selesaikan pembayaran via QRIS atau Virtual Account.</p>
      </div>
      <a class="btn btn-sm" href="<?= e(url('customer/cart.php')) ?>">Kembali ke Keranjang</a>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error" style="margin-bottom: 1.5rem; display: block;">
        <ul style="margin: 0; padding-left: 1.2rem;">
          <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <div class="cart-layout">
      <div class="panel-box">
        <form
          method="post"
          class="form-stack"
          data-checkout-form
          data-delivery-fee="<?= e((string) $configuredDeliveryFee) ?>"
          data-subtotal="<?= e((string) $previewSubtotal) ?>"
          data-applied-code="<?= e($previewPromoCode) ?>"
          data-applied-discount="<?= e((string) $previewPromoDiscount) ?>"
        >
          <?= csrf_field() ?>

          <h2 style="font-size: 1.35rem;">1. Jenis Pesanan</h2>
          <div class="order-type-grid">
            <label class="order-type-card">
              <input type="radio" name="order_type" value="dine_in" <?= $orderType === 'dine_in' ? 'checked' : '' ?>>
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M4 9h12v6a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5V9z"></path>
                <path d="M16 10h2.2a2.2 2.2 0 0 1 0 4.4H16"></path>
              </svg>
              <span>Dine In</span>
              <small style="font-weight: 500; color: var(--charcoal);">Gratis</small>
            </label>
            <label class="order-type-card">
              <input type="radio" name="order_type" value="take_away" <?= $orderType === 'take_away' ? 'checked' : '' ?>>
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M6 7h12l1 13H5L6 7z"></path>
                <path d="M9 7V5a3 3 0 0 1 6 0v2"></path>
              </svg>
              <span>Take Away</span>
              <small style="font-weight: 500; color: var(--charcoal);">Gratis</small>
            </label>
            <label class="order-type-card">
              <input type="radio" name="order_type" value="delivery" <?= $orderType === 'delivery' ? 'checked' : '' ?>>
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="6.5" cy="17.5" r="2.5"></circle>
                <circle cx="17.5" cy="17.5" r="2.5"></circle>
                <path d="M9 17.5h6M4 17.5H2v-4l3-4h6v8"></path>
                <path d="M15 9h3l3 4.5v4h-1"></path>
              </svg>
              <span>Delivery</span>
              <small class="tabular-nums" style="font-weight: 500; color: var(--charcoal);">+<?= e(format_rupiah($configuredDeliveryFee)) ?></small>
            </label>
          </div>

          <h2 style="font-size: 1.35rem; margin-top: 0.5rem;">2. Data Pelanggan</h2>
          <div class="form-group">
            <label class="form-label" for="co-nama">Nama Pelanggan</label>
            <input class="form-control" id="co-nama" name="nama_penerima" type="text" value="<?= e($namaPenerima) ?>" required minlength="3" autocomplete="name" placeholder="Nama lengkap Anda…">
          </div>

          <div class="form-group">
            <label class="form-label" for="co-telp">Nomor Telepon / WhatsApp</label>
            <input class="form-control" id="co-telp" name="no_telepon" type="tel" value="<?= e($noTelepon) ?>" required autocomplete="tel" placeholder="081234567890…">
          </div>

          <div class="form-group" data-delivery-address-wrap>
            <label class="form-label" for="co-alamat">Alamat Pengiriman (Khusus Delivery)</label>
            <textarea class="form-control" id="co-alamat" name="alamat_pengiriman" placeholder="Jalan, nomor rumah, gedung, patokan…"><?= e($alamat) ?></textarea>
          </div>

          <div class="form-group">
            <label class="form-label" for="co-catatan">Catatan Barista (Opsional)</label>
            <input class="form-control" id="co-catatan" name="catatan" type="text" value="<?= e($catatan) ?>" autocomplete="off" placeholder="Contoh: Gelas dipisah atau minta sedotan kertas…">
          </div>

          <h2 style="font-size: 1.35rem; margin-top: 0.35rem;">3. Metode Pembayaran</h2>
          <div class="pay-method-stack">
            <label class="pay-method-row">
              <span style="display: flex; align-items: center; gap: 0.6rem;">
                <input type="radio" name="payment_method" value="qris" <?= $paymentMethod === 'qris' ? 'checked' : '' ?>>
                <span>QRIS Instan (GoPay, OVO, DANA, Mobile Banking)</span>
              </span>
            </label>
            <label class="pay-method-row">
              <span style="display: flex; align-items: center; gap: 0.6rem;">
                <input type="radio" name="payment_method" value="va_bca" <?= $paymentMethod === 'va_bca' ? 'checked' : '' ?>>
                <span>Transfer Bank — Virtual Account BCA</span>
              </span>
            </label>
            <label class="pay-method-row">
              <span style="display: flex; align-items: center; gap: 0.6rem;">
                <input type="radio" name="payment_method" value="va_mandiri" <?= $paymentMethod === 'va_mandiri' ? 'checked' : '' ?>>
                <span>Transfer Bank — Virtual Account Mandiri</span>
              </span>
            </label>
            <label class="pay-method-row">
              <span style="display: flex; align-items: center; gap: 0.6rem;">
                <input type="radio" name="payment_method" value="va_bni" <?= $paymentMethod === 'va_bni' ? 'checked' : '' ?>>
                <span>Transfer Bank — Virtual Account BNI</span>
              </span>
            </label>
          </div>

          <h2 style="font-size: 1.35rem; margin-top: 0.35rem;">4. Kode Promo (Opsional)</h2>
          <div class="promo-apply-box" data-promo-box>
            <label class="form-label" for="co-promo">Punya kode promo?</label>
            <div class="promo-apply-row">
              <input
                class="form-control"
                id="co-promo"
                name="promo_code"
                type="text"
                value="<?= e($previewPromoCode !== '' ? $previewPromoCode : $promoCodeInput) ?>"
                placeholder="Contoh: ZEN10"
                autocomplete="off"
                spellcheck="false"
                maxlength="32"
                data-promo-input
              >
              <button type="button" class="btn btn-black btn-sm btn-pill" data-promo-apply>Terapkan</button>
            </div>
            <p class="promo-apply-msg <?= $previewPromoDiscount > 0 ? 'is-success' : ($previewPromoMsg !== '' ? 'is-error' : '') ?>" data-promo-msg aria-live="polite"><?= e($previewPromoMsg) ?></p>
            <p class="form-help" style="margin: 0;">Lihat daftar promo aktif di <a href="<?= e(url('pages/promo.php')) ?>" style="text-decoration: underline;">halaman Promo</a>. Diskon dihitung dari subtotal menu sebelum ongkos kirim dan divalidasi ulang oleh server saat pesanan dibuat.</p>
          </div>

          <button type="submit" class="btn btn-primary btn-pill btn-block">Bayar Sekarang →</button>
        </form>
      </div>

      <aside class="panel-box">
        <h2 style="font-size: 1.6rem;">Ringkasan Belanja</h2>
        <div class="summary-list">
          <?php foreach ($previewItems as $item): ?>
            <?php
            $c = $item['custom'];
            $tags = array_filter([$c['size_label'], $c['sugar_label'], $c['ice_label']]);
            ?>
            <div class="summary-row" style="align-items: baseline;">
              <span>
                <strong><?= e($item['product']['nama_produk']) ?></strong>
                <?php if (!empty($tags)): ?>
                  <br><small style="color: var(--muted);"><?= e(implode(' • ', $tags)) ?></small>
                <?php endif; ?>
                <?php if (!empty($c['toppings'])): ?>
                  <br><small style="color: var(--black);">+ <?= e(implode(', ', array_map(fn($t) => $t['nama'], $c['toppings']))) ?></small>
                <?php endif; ?>
                <br><small class="tabular-nums" style="color: var(--muted);"><?= (int) $item['qty'] ?> × <?= e(format_rupiah($item['unit_price'])) ?></small>
              </span>
              <strong class="tabular-nums"><?= e(format_rupiah($item['subtotal'])) ?></strong>
            </div>
          <?php endforeach; ?>

          <div class="summary-row">
            <span>Subtotal Menu</span>
            <span class="tabular-nums"><?= e(format_rupiah($previewSubtotal)) ?></span>
          </div>
          <div class="summary-row checkout-discount-row" data-discount-row <?= $previewPromoDiscount > 0 ? '' : 'hidden' ?>>
            <span>Diskon Promo <span class="badge badge-yellow" data-discount-code><?= e($previewPromoCode) ?></span></span>
            <span class="tabular-nums" data-discount-display>−<?= e(format_rupiah($previewPromoDiscount)) ?></span>
          </div>
          <div class="summary-row">
            <span>Biaya Pengantaran</span>
            <span class="tabular-nums" data-fee-display><?= e(format_rupiah($previewFee)) ?></span>
          </div>
          <div class="summary-row summary-total">
            <span>Total Pembayaran</span>
            <span class="tabular-nums" data-grand-display><?= e(format_rupiah($previewGrand)) ?></span>
          </div>
        </div>
        <p class="form-help" style="margin-top: 0.85rem;">Ongkos kirim dihitung otomatis untuk pesanan Delivery. Total akhir dikonfirmasi ulang oleh server sebelum pembayaran.</p>
      </aside>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_admin();

$conn = db();
$orderId = isset($_GET['id']) ? (int) $_GET['id'] : (int) ($_POST['order_id'] ?? 0);

if ($orderId <= 0) {
    set_flash('error', 'Pesanan tidak ditemukan.');
    redirect('admin/orders.php');
}

// Handle status update via POST + CSRF with stock restoration when cancelled
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_die();

    $newStatus = (string) ($_POST['status'] ?? '');
    if (!in_array($newStatus, allowed_order_statuses(), true)) {
        set_flash('error', 'Status pesanan tidak valid.');
        redirect('admin/order_detail.php?id=' . $orderId);
    }

    try {
        $conn->begin_transaction();

        $lockStmt = $conn->prepare('SELECT id, status FROM orders WHERE id = ? FOR UPDATE');
        $lockStmt->bind_param('i', $orderId);
        $lockStmt->execute();
        $lockedOrder = $lockStmt->get_result()->fetch_assoc();
        $lockStmt->close();

        if (!$lockedOrder) {
            throw new RuntimeException('Pesanan tidak ditemukan.');
        }

        $oldStatus = (string) $lockedOrder['status'];

        // Restore stock once when transitioning into 'dibatalkan' from an active status
        if ($oldStatus !== 'dibatalkan' && $newStatus === 'dibatalkan') {
            $itemsStmt = $conn->prepare('SELECT product_id, jumlah FROM order_details WHERE order_id = ?');
            $itemsStmt->bind_param('i', $orderId);
            $itemsStmt->execute();
            $orderItems = $itemsStmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $itemsStmt->close();

            $restockStmt = $conn->prepare('UPDATE products SET stok = stok + ? WHERE id = ?');
            foreach ($orderItems as $oi) {
                $qty = (int) $oi['jumlah'];
                $pid = (int) $oi['product_id'];
                $restockStmt->bind_param('ii', $qty, $pid);
                $restockStmt->execute();
            }
            $restockStmt->close();
        }

        // Deduct stock again if reopening a previously cancelled order
        if ($oldStatus === 'dibatalkan' && $newStatus !== 'dibatalkan') {
            $itemsStmt = $conn->prepare('SELECT product_id, jumlah FROM order_details WHERE order_id = ?');
            $itemsStmt->bind_param('i', $orderId);
            $itemsStmt->execute();
            $orderItems = $itemsStmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $itemsStmt->close();

            $deductStmt = $conn->prepare('UPDATE products SET stok = stok - ? WHERE id = ? AND stok >= ?');
            foreach ($orderItems as $oi) {
                $qty = (int) $oi['jumlah'];
                $pid = (int) $oi['product_id'];
                $deductStmt->bind_param('iii', $qty, $pid, $qty);
                $deductStmt->execute();
                if ($deductStmt->affected_rows !== 1) {
                    throw new RuntimeException('Stok menu tidak cukup untuk mengaktifkan kembali pesanan ini.');
                }
            }
            $deductStmt->close();
        }

        $updStmt = $conn->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $updStmt->bind_param('si', $newStatus, $orderId);
        $updStmt->execute();
        $updStmt->close();

        $conn->commit();
        set_flash('success', 'Status pesanan berhasil diperbarui.');
    } catch (Throwable $e) {
        $conn->rollback();
        set_flash('error', $e->getMessage());
    }

    redirect('admin/order_detail.php?id=' . $orderId);
}

$orderStmt = $conn->prepare(
    'SELECT o.*, u.nama AS nama_akun, u.email AS email_akun, p.payment_reference, p.va_number, p.paid_at
     FROM orders o
     INNER JOIN users u ON u.id = o.user_id
     LEFT JOIN payments p ON p.order_id = o.id
     WHERE o.id = ?
     LIMIT 1'
);
$orderStmt->bind_param('i', $orderId);
$orderStmt->execute();
$order = $orderStmt->get_result()->fetch_assoc();
$orderStmt->close();

if (!$order) {
    set_flash('error', 'Pesanan tidak ditemukan.');
    redirect('admin/orders.php');
}

$detailStmt = $conn->prepare(
    'SELECT od.*, pr.id AS product_id, pr.nama_produk, pr.gambar
     FROM order_details od
     INNER JOIN products pr ON pr.id = od.product_id
     WHERE od.order_id = ?'
);
$detailStmt->bind_param('i', $orderId);
$detailStmt->execute();
$items = $detailStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$detailStmt->close();

$statusMeta = order_status_meta($order['status']);
$payMeta = payment_status_meta($order['payment_status'] ?? 'unpaid');

$adminTitle = 'Detail Pesanan ' . $order['kode_pesanan'];
$adminNav = 'orders';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<div class="admin-panel-header" style="margin-bottom: 0;">
  <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem;">
    <span class="badge <?= e($payMeta['class']) ?>"><?= e($payMeta['label']) ?></span>
    <span class="badge <?= e($statusMeta['class']) ?>"><?= e($statusMeta['label']) ?></span>
    <span class="tabular-nums" style="font-weight: 700;"><?= e(format_date_id($order['created_at'])) ?></span>
  </div>
  <div class="action-row">
    <a class="btn btn-sm" href="<?= e(url('admin/payments.php')) ?>">Kelola Pembayaran</a>
    <a class="btn btn-sm" href="<?= e(url('admin/orders.php')) ?>">Kembali ke Daftar Pesanan</a>
  </div>
</div>

<div class="cart-layout">
  <section class="panel-box">
    <h2 style="font-size: 1.35rem; font-weight: 800; margin-bottom: 1rem;">Item Pesanan &amp; Racikan</h2>
    <div class="table-wrap">
      <table class="data-table" style="min-width: 520px;">
        <thead>
          <tr>
            <th>Menu &amp; Varian</th>
            <th>Harga Satuan</th>
            <th>Jumlah</th>
            <th>Subtotal</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $item): ?>
            <?php
            $tags = array_filter([$item['size_option'] ?? null, $item['sugar_option'] ?? null, $item['ice_option'] ?? null]);
            $tops = !empty($item['toppings_json']) ? json_decode((string) $item['toppings_json'], true) : [];
            ?>
            <tr>
              <td>
                <div class="cart-item-cell">
                  <img class="cart-thumb" src="<?= e(product_image_url($item['gambar'])) ?>" alt="<?= e($item['nama_produk']) ?>" width="64" height="48">
                  <div>
                    <strong><?= e($item['nama_produk']) ?></strong>
                    <?php if (!empty($tags)): ?>
                      <div style="font-size: 0.82rem; color: var(--muted);"><?= e(implode(' • ', $tags)) ?></div>
                    <?php endif; ?>
                    <?php if (is_array($tops) && !empty($tops)): ?>
                      <div style="font-size: 0.82rem; font-weight: 500;">
                        Topping: <?= e(implode(', ', array_map(fn($t) => (string) ($t['nama'] ?? ''), $tops))) ?>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>
              </td>
              <td class="tabular-nums"><?= e(format_rupiah($item['harga_satuan'])) ?></td>
              <td class="tabular-nums"><?= (int) $item['jumlah'] ?></td>
              <td class="tabular-nums" style="font-weight: 700;"><?= e(format_rupiah($item['subtotal'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <aside class="panel-box">
    <h2 style="font-size: 1.35rem; font-weight: 800; margin-bottom: 1rem;">Pelanggan &amp; Status</h2>

    <div class="summary-list">
      <div>
        <small style="color: var(--muted); display: block;">Akun Pembeli</small>
        <strong><?= e($order['nama_akun']) ?> (<?= e($order['email_akun']) ?>)</strong>
      </div>
      <div>
        <small style="color: var(--muted); display: block;">Jenis Layanan</small>
        <span class="badge badge-yellow"><?= e(order_type_label($order['order_type'] ?? 'delivery')) ?></span>
      </div>
      <div>
        <small style="color: var(--muted); display: block;">Penerima &amp; Telepon</small>
        <strong><?= e($order['nama_penerima']) ?></strong> • <span class="tabular-nums"><?= e($order['no_telepon']) ?></span>
      </div>
      <div>
        <small style="color: var(--muted); display: block;">Lokasi / Alamat Pengiriman</small>
        <p><?= e($order['alamat_pengiriman']) ?></p>
      </div>
      <div>
        <small style="color: var(--muted); display: block;">Metode Pembayaran</small>
        <strong><?= e(payment_method_label($order['payment_method'] ?? 'manual')) ?></strong>
        <?php if (!empty($order['payment_reference'])): ?>
          <div style="font-size: 0.82rem; color: var(--muted);" class="tabular-nums">
            Ref: <?= e($order['payment_reference']) ?>
            <?php if (!empty($order['va_number'])): ?>
              • VA: <?= e($order['va_number']) ?>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
      <?php if ((float) ($order['delivery_fee'] ?? 0) > 0): ?>
        <div class="summary-row">
          <span>Ongkos Kirim</span>
          <span class="tabular-nums"><?= e(format_rupiah($order['delivery_fee'])) ?></span>
        </div>
      <?php endif; ?>
      <?php if (!empty($order['catatan'])): ?>
        <div>
          <small style="color: var(--muted); display: block;">Catatan</small>
          <p><?= e($order['catatan']) ?></p>
        </div>
      <?php endif; ?>
      <div class="summary-row summary-total">
        <span>Total Pesanan</span>
        <span class="tabular-nums"><?= e(format_rupiah($order['total_harga'])) ?></span>
      </div>
    </div>

    <form method="post" action="<?= e(url('admin/order_detail.php')) ?>" class="form-stack" style="margin-top: 1.25rem; padding-top: 1rem; border-top: var(--border-sm);">
      <?= csrf_field() ?>
      <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">

      <div class="form-group">
        <label class="form-label" for="order-status">Perbarui Status Pesanan</label>
        <select class="form-control" id="order-status" name="status">
          <?php foreach (allowed_order_statuses() as $st): ?>
            <?php $m = order_status_meta($st); ?>
            <option value="<?= e($st) ?>" <?= $order['status'] === $st ? 'selected' : '' ?>>
              <?= e($m['label']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <button type="submit" class="btn btn-primary btn-block">Simpan Status Pesanan</button>
    </form>
  </aside>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>

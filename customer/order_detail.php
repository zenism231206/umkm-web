<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_customer();

$orderId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($orderId <= 0) {
    set_flash('error', 'Pesanan tidak ditemukan.');
    redirect('customer/orders.php');
}

$conn = db();
$userId = (int) current_user()['id'];

$orderStmt = $conn->prepare(
    'SELECT o.*, p.payment_reference, p.paid_at
     FROM orders o
     LEFT JOIN payments p ON p.order_id = o.id
     WHERE o.id = ? AND o.user_id = ?
     LIMIT 1'
);
$orderStmt->bind_param('ii', $orderId, $userId);
$orderStmt->execute();
$order = $orderStmt->get_result()->fetch_assoc();
$orderStmt->close();

if (!$order) {
    set_flash('error', 'Pesanan tidak ditemukan atau Anda tidak memiliki akses.');
    redirect('customer/orders.php');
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
$isPaid = ($order['payment_status'] ?? 'unpaid') === 'paid';
$isCancelled = $order['status'] === 'dibatalkan';

$stepStage = match ($order['status']) {
    'selesai' => 4,
    'dikirim' => 3,
    'diproses' => 2,
    default => $isPaid ? 1 : 0,
};

$pageTitle = 'Status Pesanan ' . $order['kode_pesanan'];
$activeNav = 'orders';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section-block">
  <div class="container">
    <div class="section-header">
      <div>
        <div class="action-row" style="margin-bottom: 0.65rem;">
          <span class="badge <?= e($payMeta['class']) ?>"><?= e($payMeta['label']) ?></span>
          <span class="badge <?= e($statusMeta['class']) ?>"><?= e($statusMeta['label']) ?></span>
        </div>
        <h1 class="section-title tabular-nums">Pesanan <?= e($order['kode_pesanan']) ?></h1>
        <p class="section-subtitle">Dibuat pada <?= e(format_date_id($order['created_at'])) ?> • <?= e(order_type_label($order['order_type'] ?? 'delivery')) ?></p>
      </div>
      <div class="action-row">
        <?php if (!$isPaid && !$isCancelled): ?>
          <a class="btn btn-primary btn-sm" href="<?= e(url('customer/payment.php?order_id=' . $orderId)) ?>">Bayar Sekarang</a>
        <?php endif; ?>
        <a class="btn btn-sm" href="<?= e(url('customer/orders.php')) ?>">Semua Pesanan</a>
      </div>
    </div>

    <?php if ($isCancelled): ?>
      <div class="alert alert-error" style="margin-bottom: 1.5rem;">
        <span>Pesanan ini telah dibatalkan.</span>
      </div>
    <?php else: ?>
      <div class="panel-box" style="margin-bottom: 1.5rem;">
        <div class="timeline-track" aria-label="Tahapan progres pesanan">
          <?php
          $stages = [
              1 => ['title' => 'Pembayaran Berhasil', 'desc' => $isPaid ? 'Terverifikasi' : 'Menunggu'],
              2 => ['title' => 'Pesanan Dikonfirmasi', 'desc' => 'Diterima bar'],
              3 => ['title' => 'Sedang Disiapkan', 'desc' => 'Diracik / diantar'],
              4 => ['title' => 'Siap Diambil / Selesai', 'desc' => 'Nikmati kopimu'],
          ];
          ?>
          <?php foreach ($stages as $num => $st): ?>
            <?php
            $cls = '';
            if ($stepStage > $num || ($stepStage === 4 && $num === 4)) {
                $cls = 'is-done';
            } elseif ($stepStage === $num) {
                $cls = 'is-current';
            }
            ?>
            <div class="timeline-node <?= e($cls) ?>">
              <span class="timeline-dot tabular-nums"><?= ($stepStage >= $num) ? '✓' : '0' . $num ?></span>
              <strong><?= e($st['title']) ?></strong>
              <span><?= e($st['desc']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="thankyou-banner" style="margin-bottom: 0;">
          <span class="wordmark-mark" style="background: var(--yellow); color: var(--black);" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
              <path d="M4 9h12v6a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5V9z"></path>
              <path d="M16 10h2.2a2.2 2.2 0 0 1 0 4.4H16"></path>
            </svg>
          </span>
          <div>
            <strong style="display: block; font-size: 1.02rem;">Terima kasih telah memesan di ZEN COFFEE!</strong>
            <span style="font-size: 0.86rem; color: #CFCAC0;">Pesananmu sedang kami siapkan dengan sepenuh hati.</span>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <div class="cart-layout">
      <div class="table-wrap">
        <table class="data-table">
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
                      <a href="<?= e(url('pages/product.php?id=' . (int) $item['product_id'])) ?>" style="font-weight: 700;">
                        <?= e($item['nama_produk']) ?>
                      </a>
                      <?php if (!empty($tags)): ?>
                        <div style="font-size: 0.82rem; color: var(--muted);"><?= e(implode(' • ', $tags)) ?></div>
                      <?php endif; ?>
                      <?php if (is_array($tops) && !empty($tops)): ?>
                        <div style="font-size: 0.82rem; font-weight: 500;">
                          Addon: <?= e(implode(', ', array_map(fn($t) => (string) ($t['nama'] ?? ''), $tops))) ?>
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

      <aside class="panel-box">
        <h2 style="font-size: 1.4rem; font-weight: 800; margin-bottom: 1rem;">Rincian Pelanggan &amp; Pembayaran</h2>
        <div class="summary-list">
          <div>
            <small style="color: var(--muted); display: block;">Nama Pelanggan</small>
            <strong><?= e($order['nama_penerima']) ?></strong>
          </div>
          <div>
            <small style="color: var(--muted); display: block;">Nomor Telepon</small>
            <strong class="tabular-nums"><?= e($order['no_telepon']) ?></strong>
          </div>
          <div>
            <small style="color: var(--muted); display: block;">Lokasi / Alamat</small>
            <p><?= e($order['alamat_pengiriman']) ?></p>
          </div>
          <div>
            <small style="color: var(--muted); display: block;">Metode Pembayaran</small>
            <strong><?= e(payment_method_label($order['payment_method'] ?? 'manual')) ?></strong>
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
            <span>Total Pembayaran</span>
            <span class="tabular-nums"><?= e(format_rupiah($order['total_harga'])) ?></span>
          </div>
        </div>
      </aside>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

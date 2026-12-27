<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_customer();

$conn = db();
$userId = (int) current_user()['id'];

$stmt = $conn->prepare(
    'SELECT id, kode_pesanan, nama_penerima, order_type, total_harga, payment_method, payment_status, status, created_at
     FROM orders
     WHERE user_id = ?
     ORDER BY created_at DESC, id DESC'
);
$stmt->bind_param('i', $userId);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = 'Status & Riwayat Pesanan';
$activeNav = 'orders';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section-block">
  <div class="container">
    <div class="section-header">
      <div>
        <span class="badge badge-yellow" style="margin-bottom: 0.5rem;">RIWAYAT PESANAN</span>
        <h1 class="section-title">Pesanan Saya</h1>
        <p class="section-subtitle">Pantau status pembayaran dan progres pembuatan minuman Anda.</p>
      </div>
      <a class="btn btn-primary btn-sm" href="<?= e(url('pages/catalog.php')) ?>">Pesan Lagi</a>
    </div>

    <?php if (empty($orders)): ?>
      <div class="empty-state">
        <h2>Belum Ada Pesanan</h2>
        <p>Anda belum memesan sajian ZEN COFFEE. Jelajahi menu signature kami sekarang.</p>
        <a class="btn btn-primary" href="<?= e(url('pages/catalog.php')) ?>">Explore Menu</a>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Nomor Pesanan</th>
              <th>Tanggal</th>
              <th>Layanan</th>
              <th>Pembayaran</th>
              <th>Status Pesanan</th>
              <th>Total</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($orders as $order): ?>
              <?php
              $statusMeta = order_status_meta($order['status']);
              $payMeta = payment_status_meta($order['payment_status'] ?? 'unpaid');
              ?>
              <tr>
                <td class="tabular-nums" style="font-weight: 700;"><?= e($order['kode_pesanan']) ?></td>
                <td class="tabular-nums"><?= e(format_date_id($order['created_at'])) ?></td>
                <td><?= e(order_type_label($order['order_type'] ?? 'delivery')) ?></td>
                <td>
                  <span class="badge <?= e($payMeta['class']) ?>"><?= e($payMeta['label']) ?></span>
                </td>
                <td><span class="badge <?= e($statusMeta['class']) ?>"><?= e($statusMeta['label']) ?></span></td>
                <td class="tabular-nums" style="font-weight: 700;"><?= e(format_rupiah($order['total_harga'])) ?></td>
                <td>
                  <div class="action-row">
                    <a class="btn btn-sm" href="<?= e(url('customer/order_detail.php?id=' . (int) $order['id'])) ?>">Lacak</a>
                    <?php if (($order['payment_status'] ?? 'unpaid') !== 'paid' && $order['status'] !== 'dibatalkan'): ?>
                      <a class="btn btn-primary btn-sm" href="<?= e(url('customer/payment.php?order_id=' . (int) $order['id'])) ?>">Bayar</a>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

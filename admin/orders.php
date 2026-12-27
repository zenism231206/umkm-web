<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_admin();

$conn = db();
$statusFilter = trim((string) ($_GET['status'] ?? ''));
$allowedStatuses = allowed_order_statuses();

if ($statusFilter !== '' && in_array($statusFilter, $allowedStatuses, true)) {
    $stmt = $conn->prepare(
        'SELECT o.id, o.kode_pesanan, o.nama_penerima, o.no_telepon, o.order_type, o.total_harga, o.payment_method, o.payment_status, o.status, o.created_at, u.nama AS nama_akun
         FROM orders o
         INNER JOIN users u ON u.id = o.user_id
         WHERE o.status = ?
         ORDER BY o.created_at DESC, o.id DESC'
    );
    $stmt->bind_param('s', $statusFilter);
    $stmt->execute();
    $orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    $statusFilter = '';
    $orders = $conn->query(
        'SELECT o.id, o.kode_pesanan, o.nama_penerima, o.no_telepon, o.order_type, o.total_harga, o.payment_method, o.payment_status, o.status, o.created_at, u.nama AS nama_akun
         FROM orders o
         INNER JOIN users u ON u.id = o.user_id
         ORDER BY o.created_at DESC, o.id DESC'
    )->fetch_all(MYSQLI_ASSOC);
}

$adminTitle = 'Kelola Pesanan';
$adminNav = 'orders';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<section class="panel-box">
  <div class="admin-panel-header">
    <h2 style="font-size: 1.35rem; font-weight: 800;">Daftar Pesanan (<span class="tabular-nums"><?= count($orders) ?></span>)</h2>
  </div>

  <div class="category-pills" style="margin-top: 0; margin-bottom: 1.25rem; border-top: 0; padding-top: 0;">
    <a class="pill-link <?= $statusFilter === '' ? 'is-active' : '' ?>" href="<?= e(url('admin/orders.php')) ?>">Semua Status</a>
    <?php foreach ($allowedStatuses as $st): ?>
      <?php $meta = order_status_meta($st); ?>
      <a class="pill-link <?= $statusFilter === $st ? 'is-active' : '' ?>" href="<?= e(url('admin/orders.php?status=' . urlencode($st))) ?>">
        <?= e($meta['label']) ?>
      </a>
    <?php endforeach; ?>
  </div>

  <?php if (empty($orders)): ?>
    <div class="empty-state">
      <h3>Belum Ada Pesanan</h3>
      <p>Pesanan pelanggan yang masuk akan tampil di sini.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Kode Pesanan</th>
            <th>Pelanggan &amp; Layanan</th>
            <th>Pembayaran</th>
            <th>Total</th>
            <th>Status Pesanan</th>
            <th>Tanggal</th>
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
              <td>
                <strong><?= e($order['nama_penerima']) ?></strong>
                <div style="font-size: 0.82rem; color: var(--muted);">
                  Akun: <?= e($order['nama_akun']) ?> • <?= e(order_type_label($order['order_type'] ?? 'delivery')) ?>
                </div>
                <small style="color: var(--muted);" class="tabular-nums"><?= e($order['no_telepon']) ?></small>
              </td>
              <td>
                <span class="badge <?= e($payMeta['class']) ?>"><?= e($payMeta['label']) ?></span>
                <div style="font-size: 0.8rem; color: var(--muted); margin-top: 0.25rem;">
                  <?= e(payment_method_label($order['payment_method'] ?? 'manual')) ?>
                </div>
              </td>
              <td class="tabular-nums" style="font-weight: 700;"><?= e(format_rupiah($order['total_harga'])) ?></td>
              <td><span class="badge <?= e($statusMeta['class']) ?>"><?= e($statusMeta['label']) ?></span></td>
              <td class="tabular-nums"><?= e(format_date_id($order['created_at'])) ?></td>
              <td>
                <a class="btn btn-primary btn-sm" href="<?= e(url('admin/order_detail.php?id=' . (int) $order['id'])) ?>">Kelola</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>

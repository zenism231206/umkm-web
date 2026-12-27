<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_admin();

$conn = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_die();

    $paymentId = (int) ($_POST['payment_id'] ?? 0);
    $newPayStatus = (string) ($_POST['status'] ?? '');

    if ($paymentId <= 0 || !in_array($newPayStatus, ['pending', 'paid', 'expired', 'failed'], true)) {
        set_flash('error', 'Data pembaruan pembayaran tidak valid.');
        redirect('admin/payments.php');
    }

    try {
        $conn->begin_transaction();

        $stmt = $conn->prepare('SELECT id, order_id, status FROM payments WHERE id = ? FOR UPDATE');
        $stmt->bind_param('i', $paymentId);
        $stmt->execute();
        $pay = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$pay) {
            throw new RuntimeException('Data pembayaran tidak ditemukan.');
        }

        $orderId = (int) $pay['order_id'];
        $paidAtSql = $newPayStatus === 'paid' ? date('Y-m-d H:i:s') : null;

        if ($newPayStatus === 'paid') {
            $updPay = $conn->prepare("UPDATE payments SET status = 'paid', paid_at = COALESCE(paid_at, ?) WHERE id = ?");
            $updPay->bind_param('si', $paidAtSql, $paymentId);
            $updPay->execute();
            $updPay->close();

            $updOrd = $conn->prepare("UPDATE orders SET payment_status = 'paid', status = IF(status = 'pending', 'diproses', status) WHERE id = ?");
            $updOrd->bind_param('i', $orderId);
            $updOrd->execute();
            $updOrd->close();
        } else {
            $updPay = $conn->prepare('UPDATE payments SET status = ? WHERE id = ?');
            $updPay->bind_param('si', $newPayStatus, $paymentId);
            $updPay->execute();
            $updPay->close();

            $orderPayStatus = $newPayStatus === 'pending' ? 'unpaid' : $newPayStatus;
            $updOrd = $conn->prepare('UPDATE orders SET payment_status = ? WHERE id = ?');
            $updOrd->bind_param('si', $orderPayStatus, $orderId);
            $updOrd->execute();
            $updOrd->close();
        }

        $conn->commit();
        set_flash('success', 'Status pembayaran berhasil diperbarui.');
    } catch (Throwable $e) {
        $conn->rollback();
        set_flash('error', $e->getMessage());
    }

    redirect('admin/payments.php');
}

$filter = trim((string) ($_GET['status'] ?? ''));
$allowedPay = ['pending', 'paid', 'expired', 'failed'];

if ($filter !== '' && in_array($filter, $allowedPay, true)) {
    $stmt = $conn->prepare(
        'SELECT p.*, o.kode_pesanan, o.nama_penerima, o.status AS order_status
         FROM payments p
         INNER JOIN orders o ON o.id = p.order_id
         WHERE p.status = ?
         ORDER BY p.created_at DESC, p.id DESC'
    );
    $stmt->bind_param('s', $filter);
    $stmt->execute();
    $payments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    $filter = '';
    $payments = $conn->query(
        'SELECT p.*, o.kode_pesanan, o.nama_penerima, o.status AS order_status
         FROM payments p
         INNER JOIN orders o ON o.id = p.order_id
         ORDER BY p.created_at DESC, p.id DESC'
    )->fetch_all(MYSQLI_ASSOC);
}

$adminTitle = 'Kelola Pembayaran';
$adminNav = 'payments';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<section class="panel-box">
  <div class="admin-panel-header">
    <div>
      <h2 style="font-size: 1.35rem; font-weight: 800;">Riwayat Pembayaran QRIS &amp; Virtual Account (<span class="tabular-nums"><?= count($payments) ?></span>)</h2>
      <p style="font-size: 0.85rem; color: var(--muted);">Verifikasi pelunasan QRIS maupun transfer Virtual Account pelanggan.</p>
    </div>
  </div>

  <div class="category-pills" style="margin-top: 0; margin-bottom: 1.25rem; border-top: 0; padding-top: 0;">
    <a class="pill-link <?= $filter === '' ? 'is-active' : '' ?>" href="<?= e(url('admin/payments.php')) ?>">Semua</a>
    <a class="pill-link <?= $filter === 'pending' ? 'is-active' : '' ?>" href="<?= e(url('admin/payments.php?status=pending')) ?>">Menunggu</a>
    <a class="pill-link <?= $filter === 'paid' ? 'is-active' : '' ?>" href="<?= e(url('admin/payments.php?status=paid')) ?>">Berhasil</a>
    <a class="pill-link <?= $filter === 'expired' ? 'is-active' : '' ?>" href="<?= e(url('admin/payments.php?status=expired')) ?>">Kedaluwarsa</a>
    <a class="pill-link <?= $filter === 'failed' ? 'is-active' : '' ?>" href="<?= e(url('admin/payments.php?status=failed')) ?>">Gagal</a>
  </div>

  <?php if (empty($payments)): ?>
    <div class="empty-state">
      <h3>Belum Ada Transaksi Pembayaran</h3>
      <p>Transaksi QRIS dan Virtual Account dari checkout akan tercatat otomatis di sini.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Referensi</th>
            <th>Pesanan</th>
            <th>Metode &amp; VA</th>
            <th>Nominal</th>
            <th>Status</th>
            <th>Waktu</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($payments as $p): ?>
            <?php
            $pMeta = payment_status_meta($p['status'] === 'pending' ? 'unpaid' : $p['status']);
            ?>
            <tr>
              <td class="tabular-nums" style="font-weight: 700;"><?= e($p['payment_reference']) ?></td>
              <td>
                <a href="<?= e(url('admin/order_detail.php?id=' . (int) $p['order_id'])) ?>" style="font-weight: 700; text-decoration: underline;" class="tabular-nums">
                  <?= e($p['kode_pesanan']) ?>
                </a>
                <div style="font-size: 0.82rem; color: var(--muted);"><?= e($p['nama_penerima']) ?></div>
              </td>
              <td>
                <strong><?= e(payment_method_label($p['method'])) ?></strong>
                <?php if (!empty($p['va_number'])): ?>
                  <div style="font-size: 0.82rem; color: var(--muted);" class="tabular-nums">VA: <?= e($p['va_number']) ?></div>
                <?php endif; ?>
              </td>
              <td class="tabular-nums" style="font-weight: 700;"><?= e(format_rupiah($p['amount'])) ?></td>
              <td><span class="badge <?= e($pMeta['class']) ?>"><?= e($pMeta['label']) ?></span></td>
              <td class="tabular-nums" style="font-size: 0.85rem;">
                <?= e(format_date_id($p['created_at'])) ?>
                <?php if (!empty($p['paid_at'])): ?>
                  <div style="color: var(--success-ink);">Lunas: <?= e(format_date_id($p['paid_at'])) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <form method="post" action="<?= e(url('admin/payments.php')) ?>" class="action-row">
                  <?= csrf_field() ?>
                  <input type="hidden" name="payment_id" value="<?= (int) $p['id'] ?>">
                  <?php if ($p['status'] !== 'paid'): ?>
                    <button type="submit" name="status" value="paid" class="btn btn-primary btn-sm">Tandai Lunas</button>
                  <?php endif; ?>
                  <?php if ($p['status'] === 'pending'): ?>
                    <button type="submit" name="status" value="failed" class="btn btn-danger btn-sm">Tandai Gagal</button>
                  <?php endif; ?>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>

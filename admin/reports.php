<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_admin();

$conn = db();

$fromDate = trim((string) ($_GET['from'] ?? date('Y-m-d', strtotime('-30 days'))));
$toDate = trim((string) ($_GET['to'] ?? date('Y-m-d')));

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
    $fromDate = date('Y-m-d', strtotime('-30 days'));
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
    $toDate = date('Y-m-d');
}

$fromTs = $fromDate . ' 00:00:00';
$toTs = $toDate . ' 23:59:59';

// Summary KPIs for range
$sumStmt = $conn->prepare(
    "SELECT COUNT(*) AS total_orders,
            SUM(CASE WHEN payment_status = 'paid' AND status != 'dibatalkan' THEN 1 ELSE 0 END) AS paid_orders,
            COALESCE(SUM(CASE WHEN payment_status = 'paid' AND status != 'dibatalkan' THEN total_harga ELSE 0 END), 0) AS paid_revenue,
            COALESCE(SUM(CASE WHEN status != 'dibatalkan' THEN total_harga ELSE 0 END), 0) AS gross_revenue
     FROM orders
     WHERE created_at BETWEEN ? AND ?"
);
$sumStmt->bind_param('ss', $fromTs, $toTs);
$sumStmt->execute();
$summary = $sumStmt->get_result()->fetch_assoc();
$sumStmt->close();

// Breakdown by payment method
$pmStmt = $conn->prepare(
    "SELECT payment_method, COUNT(*) AS cnt, COALESCE(SUM(total_harga), 0) AS rev
     FROM orders
     WHERE status != 'dibatalkan' AND created_at BETWEEN ? AND ?
     GROUP BY payment_method
     ORDER BY rev DESC"
);
$pmStmt->bind_param('ss', $fromTs, $toTs);
$pmStmt->execute();
$byPayment = $pmStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$pmStmt->close();

// Top products in range
$tpStmt = $conn->prepare(
    "SELECT p.nama_produk, COALESCE(SUM(od.jumlah), 0) AS qty_sold, COALESCE(SUM(od.subtotal), 0) AS rev
     FROM order_details od
     INNER JOIN orders o ON o.id = od.order_id
     INNER JOIN products p ON p.id = od.product_id
     WHERE o.status != 'dibatalkan' AND o.created_at BETWEEN ? AND ?
     GROUP BY p.id, p.nama_produk
     ORDER BY qty_sold DESC, rev DESC
     LIMIT 10"
);
$tpStmt->bind_param('ss', $fromTs, $toTs);
$tpStmt->execute();
$topItems = $tpStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$tpStmt->close();

$paidCount = (int) ($summary['paid_orders'] ?? 0);
$paidRevenue = (float) ($summary['paid_revenue'] ?? 0);
$avgBasket = $paidCount > 0 ? ($paidRevenue / $paidCount) : 0.0;

$adminTitle = 'Laporan Penjualan';
$adminNav = 'reports';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<section class="panel-box">
  <form method="get" action="<?= e(url('admin/reports.php')) ?>" class="filter-bar">
    <div class="form-group">
      <label class="form-label" for="rep-from">Dari Tanggal</label>
      <input class="form-control tabular-nums" id="rep-from" name="from" type="date" value="<?= e($fromDate) ?>">
    </div>
    <div class="form-group">
      <label class="form-label" for="rep-to">Sampai Tanggal</label>
      <input class="form-control tabular-nums" id="rep-to" name="to" type="date" value="<?= e($toDate) ?>">
    </div>
    <button type="submit" class="btn btn-primary">Terapkan Periode</button>
    <a class="btn" href="<?= e(url('admin/reports.php')) ?>">Reset (30 Hari)</a>
  </form>
</section>

<section class="stats-grid" aria-label="Ringkasan laporan penjualan">
  <article class="stat-card accent-black">
    <span class="stat-label" style="color: var(--yellow);">Pendapatan Lunas</span>
    <strong class="stat-value tabular-nums"><?= e(format_rupiah($paidRevenue)) ?></strong>
    <span style="font-size: 0.82rem; color: #CFCFCF;">Dari transaksi berstatus lunas</span>
  </article>

  <article class="stat-card accent-yellow">
    <span class="stat-label">Nilai Pesanan Aktif</span>
    <strong class="stat-value tabular-nums"><?= e(format_rupiah($summary['gross_revenue'] ?? 0)) ?></strong>
    <span style="font-size: 0.82rem;">Tidak termasuk pesanan dibatalkan</span>
  </article>

  <article class="stat-card">
    <span class="stat-label">Pesanan Lunas / Total</span>
    <strong class="stat-value tabular-nums"><?= $paidCount ?> / <?= (int) ($summary['total_orders'] ?? 0) ?></strong>
    <span style="font-size: 0.82rem; color: var(--muted);">Periode terpilih</span>
  </article>

  <article class="stat-card accent-offwhite">
    <span class="stat-label">Rata-Rata Keranjang</span>
    <strong class="stat-value tabular-nums"><?= e(format_rupiah($avgBasket)) ?></strong>
    <span style="font-size: 0.82rem; color: var(--muted);">Per transaksi lunas</span>
  </article>
</section>

<div class="admin-split-grid">
  <section class="panel-box">
    <h2 style="font-size: 1.3rem; font-weight: 800; margin-bottom: 1rem;">Ringkasan Metode Pembayaran</h2>
    <?php if (empty($byPayment)): ?>
      <p style="color: var(--muted);">Tidak ada transaksi pada periode ini.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table" style="min-width: 360px;">
          <thead>
            <tr>
              <th>Metode</th>
              <th>Transaksi</th>
              <th>Nilai</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($byPayment as $pm): ?>
              <tr>
                <td style="font-weight: 700;"><?= e(payment_method_label((string) $pm['payment_method'])) ?></td>
                <td class="tabular-nums"><?= (int) $pm['cnt'] ?></td>
                <td class="tabular-nums" style="font-weight: 700;"><?= e(format_rupiah($pm['rev'])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section class="panel-box">
    <h2 style="font-size: 1.3rem; font-weight: 800; margin-bottom: 1rem;">Menu Terlaris di Periode Ini</h2>
    <?php if (empty($topItems)): ?>
      <p style="color: var(--muted);">Belum ada item terjual pada rentang tanggal ini.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table" style="min-width: 380px;">
          <thead>
            <tr>
              <th>Nama Menu</th>
              <th>Cup Terjual</th>
              <th>Omzet Menu</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($topItems as $ti): ?>
              <tr>
                <td style="font-weight: 700;"><?= e($ti['nama_produk']) ?></td>
                <td class="tabular-nums"><span class="badge badge-yellow"><?= (int) $ti['qty_sold'] ?> cup</span></td>
                <td class="tabular-nums" style="font-weight: 700;"><?= e(format_rupiah($ti['rev'])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>

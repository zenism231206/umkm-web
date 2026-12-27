<?php
declare(strict_types=1);

$adminTitle = 'Dashboard';
$adminNav = 'dashboard';
require_once __DIR__ . '/../includes/admin_header.php';

$conn = db();

// Live database KPIs
$totalOrders = (int) ($conn->query('SELECT COUNT(*) AS c FROM orders')->fetch_assoc()['c'] ?? 0);
$totalRevenue = (float) ($conn->query("SELECT COALESCE(SUM(total_harga), 0) AS s FROM orders WHERE status != 'dibatalkan' AND payment_status = 'paid'")->fetch_assoc()['s'] ?? 0);
$paidTransactions = (int) ($conn->query("SELECT COUNT(*) AS c FROM orders WHERE payment_status = 'paid'")->fetch_assoc()['c'] ?? 0);
$pendingOrders = (int) ($conn->query("SELECT COUNT(*) AS c FROM orders WHERE status = 'pending'")->fetch_assoc()['c'] ?? 0);

// Last 7 days real sales chart data from SQL
$chartDays = [];
for ($i = 6; $i >= 0; $i--) {
    $dateKey = date('Y-m-d', strtotime("-{$i} days"));
    $chartDays[$dateKey] = [
        'label' => date('d/m', strtotime($dateKey)),
        'revenue' => 0.0,
        'count' => 0,
    ];
}

$salesRes = $conn->query(
    "SELECT DATE(created_at) AS tgl, COUNT(*) AS cnt, COALESCE(SUM(total_harga), 0) AS rev
     FROM orders
     WHERE status != 'dibatalkan' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
     GROUP BY DATE(created_at)"
);
if ($salesRes) {
    while ($row = $salesRes->fetch_assoc()) {
        $d = (string) $row['tgl'];
        if (isset($chartDays[$d])) {
            $chartDays[$d]['revenue'] = (float) $row['rev'];
            $chartDays[$d]['count'] = (int) $row['cnt'];
        }
    }
}

$maxChartRev = 1.0;
foreach ($chartDays as $cd) {
    if ($cd['revenue'] > $maxChartRev) {
        $maxChartRev = $cd['revenue'];
    }
}

// Compute SVG area chart coordinates
$svgW = 680;
$svgH = 210;
$padL = 48;
$padR = 46;
$padT = 22;
$padB = 34;
$plotW = $svgW - $padL - $padR;
$plotH = $svgH - $padT - $padB;

$points = [];
$idx = 0;
$daysList = array_values($chartDays);
$totalPts = max(1, count($daysList) - 1);

foreach ($daysList as $cd) {
    $x = $padL + ($idx / $totalPts) * $plotW;
    $ratio = $cd['revenue'] > 0 ? ($cd['revenue'] / $maxChartRev) : 0.0;
    $y = $padT + $plotH - ($ratio * $plotH);
    $points[] = [
        'x' => round($x, 1),
        'y' => round($y, 1),
        'label' => $cd['label'],
        'revenue' => $cd['revenue'],
        'count' => $cd['count'],
    ];
    $idx++;
}

$firstX = $points[0]['x'] ?? $padL;
$lastX = $points[count($points) - 1]['x'] ?? ($svgW - $padR);
$baseY = $padT + $plotH;

// Build smooth cubic Bezier curve path matching editorial analytics style
$linePath = "M {$points[0]['x']},{$points[0]['y']}";
for ($k = 0; $k < count($points) - 1; $k++) {
    $p0 = $points[$k];
    $p1 = $points[$k + 1];
    $cx1 = round($p0['x'] + ($p1['x'] - $p0['x']) * 0.45, 1);
    $cx2 = round($p0['x'] + ($p1['x'] - $p0['x']) * 0.55, 1);
    $linePath .= " C {$cx1},{$p0['y']} {$cx2},{$p1['y']} {$p1['x']},{$p1['y']}";
}
$areaPath = "{$linePath} L {$lastX},{$baseY} L {$firstX},{$baseY} Z";

// Recent orders
$recentOrders = $conn->query(
    'SELECT o.id, o.kode_pesanan, o.nama_penerima, o.order_type, o.total_harga, o.payment_status, o.status, o.created_at
     FROM orders o
     ORDER BY o.created_at DESC, o.id DESC
     LIMIT 6'
)->fetch_all(MYSQLI_ASSOC);

// Top-selling menu items from order_details
$topProducts = $conn->query(
    "SELECT p.id, p.nama_produk, p.harga, p.stok, COALESCE(SUM(od.jumlah), 0) AS terjual
     FROM products p
     LEFT JOIN order_details od ON od.product_id = p.id
     LEFT JOIN orders o ON o.id = od.order_id AND o.status != 'dibatalkan'
     GROUP BY p.id, p.nama_produk, p.harga, p.stok
     ORDER BY terjual DESC, p.is_best_seller DESC, p.id DESC
     LIMIT 6"
)->fetch_all(MYSQLI_ASSOC);
?>

<section class="stats-grid" aria-label="Ringkasan performa toko">
  <article class="stat-card">
    <div class="stat-card-top">
      <span class="stat-icon" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 7h12l1 13H5L6 7z"/><path d="M9 7V5a3 3 0 0 1 6 0v2"/></svg>
      </span>
      <span class="stat-label">Total Pesanan</span>
    </div>
    <strong class="stat-value tabular-nums"><?= $totalOrders ?></strong>
    <a href="<?= e(url('admin/orders.php')) ?>" style="font-size: 0.84rem; font-weight: 700; color: var(--muted);">Kelola pesanan →</a>
  </article>

  <article class="stat-card">
    <div class="stat-card-top">
      <span class="stat-icon" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
      </span>
      <span class="stat-label">Transaksi Berhasil</span>
    </div>
    <strong class="stat-value tabular-nums"><?= $paidTransactions ?></strong>
    <a href="<?= e(url('admin/payments.php')) ?>" style="font-size: 0.84rem; font-weight: 700; color: var(--muted);">Cek pembayaran →</a>
  </article>

  <article class="stat-card">
    <div class="stat-card-top">
      <span class="stat-icon" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
      </span>
      <span class="stat-label">Pendapatan Lunas</span>
    </div>
    <strong class="stat-value tabular-nums"><?= e(format_rupiah($totalRevenue)) ?></strong>
    <a href="<?= e(url('admin/reports.php')) ?>" style="font-size: 0.84rem; font-weight: 700; color: var(--muted);">Lihat laporan →</a>
  </article>

  <article class="stat-card">
    <div class="stat-card-top">
      <span class="stat-icon" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 14"/></svg>
      </span>
      <span class="stat-label">Pesanan Pending</span>
    </div>
    <strong class="stat-value tabular-nums"><?= $pendingOrders ?></strong>
    <a href="<?= e(url('admin/orders.php?status=pending')) ?>" style="font-size: 0.84rem; font-weight: 700; color: var(--muted);">Tindak lanjuti →</a>
  </article>
</section>

<section class="panel-box">
  <div class="admin-panel-header">
    <div>
      <h2 style="font-size: 1.35rem; font-weight: 800;">Grafik Penjualan 7 Hari Terakhir</h2>
      <p style="font-size: 0.85rem; color: var(--muted);">Dihitung langsung dari pesanan aktif di database.</p>
    </div>
    <a class="btn btn-sm btn-pill" href="<?= e(url('admin/reports.php')) ?>">Laporan Lengkap</a>
  </div>

  <div class="area-chart-wrap" data-chart-wrap>
    <div class="chart-tooltip" id="zen-chart-tooltip" role="status" aria-hidden="true"></div>
    <svg class="area-chart-svg" viewBox="0 0 <?= $svgW ?> <?= $svgH ?>" role="img" aria-label="Grafik area penjualan 7 hari terakhir">
      <defs>
        <linearGradient id="zenAreaGrad" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stop-color="#FFC928" stop-opacity="0.48"/>
          <stop offset="100%" stop-color="#FFC928" stop-opacity="0.03"/>
        </linearGradient>
      </defs>

      <?php for ($g = 0; $g <= 3; $g++): ?>
        <?php $gy = round($padT + ($g / 3) * $plotH, 1); ?>
        <line x1="<?= $padL ?>" y1="<?= $gy ?>" x2="<?= $svgW - $padR ?>" y2="<?= $gy ?>" stroke="#EAE5DA" stroke-width="1" stroke-dasharray="4 4"/>
      <?php endfor; ?>

      <path d="<?= e($areaPath) ?>" fill="url(#zenAreaGrad)"/>
      <path class="area-chart-line" d="<?= e($linePath) ?>" fill="none" stroke="#F4B400" stroke-width="3" stroke-linecap="round"/>

      <?php foreach ($points as $pt): ?>
        <circle
          class="area-chart-dot"
          cx="<?= $pt['x'] ?>"
          cy="<?= $pt['y'] ?>"
          r="5"
          fill="#FFC928"
          stroke="#141413"
          stroke-width="2"
          tabindex="0"
          data-date="<?= e($pt['label']) ?>"
          data-rev="<?= e(format_rupiah($pt['revenue'])) ?>"
          data-cnt="<?= (int) $pt['count'] ?>"
        />
        <?php if ($pt['revenue'] > 0): ?>
          <text x="<?= $pt['x'] ?>" y="<?= max(13, $pt['y'] - 10) ?>" text-anchor="middle" font-size="10.5" font-weight="700" fill="#141413">
            <?= e(format_rupiah($pt['revenue'])) ?>
          </text>
        <?php endif; ?>
        <text x="<?= $pt['x'] ?>" y="<?= $svgH - 10 ?>" text-anchor="middle" font-size="11" fill="#666159">
          <?= e($pt['label']) ?> (<?= (int) $pt['count'] ?>)
        </text>
      <?php endforeach; ?>
    </svg>
  </div>
</section>

<div class="admin-split-grid">
  <section class="panel-box">
    <div class="admin-panel-header">
      <h2 style="font-size: 1.3rem; font-weight: 800;">Pesanan Terbaru</h2>
      <a class="btn btn-sm btn-pill" href="<?= e(url('admin/orders.php')) ?>">Lihat Semua →</a>
    </div>

    <?php if (empty($recentOrders)): ?>
      <p style="color: var(--muted);">Belum ada pesanan masuk.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table" style="min-width: 480px;">
          <thead>
            <tr>
              <th>Kode</th>
              <th>Pelanggan</th>
              <th>Total</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentOrders as $ord): ?>
              <?php $statusMeta = order_status_meta($ord['status']); ?>
              <tr>
                <td class="tabular-nums" style="font-weight: 700;">
                  <a href="<?= e(url('admin/order_detail.php?id=' . (int) $ord['id'])) ?>" style="text-decoration: underline;">
                    <?= e($ord['kode_pesanan']) ?>
                  </a>
                </td>
                <td><?= e($ord['nama_penerima']) ?></td>
                <td class="tabular-nums"><?= e(format_rupiah($ord['total_harga'])) ?></td>
                <td><span class="badge <?= e($statusMeta['class']) ?>"><?= e($statusMeta['label']) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section class="panel-box">
    <div class="admin-panel-header">
      <h2 style="font-size: 1.3rem; font-weight: 800;">Produk Terlaris</h2>
      <a class="btn btn-sm btn-pill" href="<?= e(url('admin/products.php')) ?>">Kelola Menu</a>
    </div>

    <div class="table-wrap">
      <table class="data-table" style="min-width: 440px;">
        <thead>
          <tr>
            <th>Menu</th>
            <th>Harga</th>
            <th>Terjual</th>
            <th>Stok</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($topProducts as $tp): ?>
            <tr>
              <td style="font-weight: 700;">
                <a href="<?= e(url('admin/product_form.php?id=' . (int) $tp['id'])) ?>" style="text-decoration: underline;">
                  <?= e($tp['nama_produk']) ?>
                </a>
              </td>
              <td class="tabular-nums"><?= e(format_rupiah($tp['harga'])) ?></td>
              <td class="tabular-nums"><span class="badge badge-yellow"><?= (int) $tp['terjual'] ?> cup</span></td>
              <td class="tabular-nums"><?= (int) $tp['stok'] ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>

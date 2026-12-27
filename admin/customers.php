<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_admin();

$conn = db();

$customers = $conn->query(
    "SELECT u.id, u.nama, u.email, u.created_at,
            MAX(o.no_telepon) AS no_telepon,
            COUNT(o.id) AS total_orders,
            COALESCE(SUM(CASE WHEN o.status != 'dibatalkan' THEN o.total_harga ELSE 0 END), 0) AS total_belanja,
            MAX(o.created_at) AS terakhir_pesan
     FROM users u
     LEFT JOIN orders o ON o.user_id = u.id
     WHERE u.role = 'customer'
     GROUP BY u.id, u.nama, u.email, u.created_at
     ORDER BY total_belanja DESC, u.id DESC"
)->fetch_all(MYSQLI_ASSOC);

$adminTitle = 'Data Pelanggan';
$adminNav = 'customers';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<section class="panel-box">
  <div class="admin-panel-header">
    <div>
      <h2 style="font-size: 1.35rem; font-weight: 800;">Pelanggan Terdaftar (<span class="tabular-nums"><?= count($customers) ?></span>)</h2>
      <p style="font-size: 0.85rem; color: var(--muted);">Daftar akun pelanggan beserta ringkasan aktivitas transaksi di ZEN COFFEE.</p>
    </div>
  </div>

  <?php if (empty($customers)): ?>
    <div class="empty-state">
      <h3>Belum Ada Pelanggan</h3>
      <p>Akun pelanggan yang mendaftar akan tampil di sini.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Nama Pelanggan</th>
            <th>Email &amp; Telepon</th>
            <th>Total Pesanan</th>
            <th>Total Belanja</th>
            <th>Terakhir Pesan</th>
            <th>Terdaftar</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($customers as $cust): ?>
            <tr>
              <td style="font-weight: 700;"><?= e($cust['nama']) ?></td>
              <td>
                <div><?= e($cust['email']) ?></div>
                <small style="color: var(--muted);" class="tabular-nums"><?= e($cust['no_telepon'] ?: '-') ?></small>
              </td>
              <td class="tabular-nums"><span class="badge badge-yellow"><?= (int) $cust['total_orders'] ?> pesanan</span></td>
              <td class="tabular-nums" style="font-weight: 700;"><?= e(format_rupiah($cust['total_belanja'])) ?></td>
              <td class="tabular-nums" style="font-size: 0.85rem;">
                <?= !empty($cust['terakhir_pesan']) ? e(format_date_id($cust['terakhir_pesan'])) : 'Belum pernah' ?>
              </td>
              <td class="tabular-nums" style="font-size: 0.85rem; color: var(--muted);"><?= e(format_date_id($cust['created_at'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>

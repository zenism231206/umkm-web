<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_admin();

$conn = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_die();

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create') {
        $group = (string) ($_POST['group_type'] ?? '');
        $nama = trim((string) ($_POST['nama_opsi'] ?? ''));
        $extra = is_numeric($_POST['harga_tambahan'] ?? '0') ? (float) $_POST['harga_tambahan'] : 0.0;
        $sort = (int) ($_POST['sort_order'] ?? 1);

        if (!in_array($group, ['size', 'sugar', 'ice'], true) || mb_strlen($nama) < 2 || $extra < 0) {
            set_flash('error', 'Data variasi tidak valid.');
            redirect('admin/variants.php');
        }

        try {
            $stmt = $conn->prepare('INSERT INTO product_variants (group_type, nama_opsi, harga_tambahan, is_active, sort_order) VALUES (?, ?, ?, 1, ?)');
            $stmt->bind_param('ssdi', $group, $nama, $extra, $sort);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Opsi variasi "' . $nama . '" berhasil ditambahkan.');
        } catch (mysqli_sql_exception) {
            set_flash('error', 'Opsi variasi dengan nama dan grup tersebut sudah ada.');
        }
        redirect('admin/variants.php');
    }

    if ($action === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare('UPDATE product_variants SET is_active = 1 - is_active WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Status variasi diperbarui.');
        }
        redirect('admin/variants.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare('DELETE FROM product_variants WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Opsi variasi dihapus.');
        }
        redirect('admin/variants.php');
    }
}

$variants = $conn->query('SELECT * FROM product_variants ORDER BY group_type ASC, sort_order ASC, id ASC')->fetch_all(MYSQLI_ASSOC);
$groupLabels = ['size' => 'Ukuran Gelas', 'sugar' => 'Tingkat Gula', 'ice' => 'Pilihan Es / Suhu'];

$adminTitle = 'Variasi Produk';
$adminNav = 'variants';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<div class="admin-crud-grid">
  <section class="panel-box">
    <h2 style="font-size: 1.35rem; font-weight: 800; margin-bottom: 1rem;">Tambah Opsi Variasi</h2>
    <form method="post" action="<?= e(url('admin/variants.php')) ?>" class="form-stack">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">

      <div class="form-group">
        <label class="form-label" for="var-group">Grup Variasi</label>
        <select class="form-control" id="var-group" name="group_type" required>
          <option value="size">Ukuran Gelas (Size)</option>
          <option value="sugar">Tingkat Gula (Sugar)</option>
          <option value="ice">Pilihan Es / Suhu (Ice)</option>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label" for="var-nama">Nama Opsi</label>
        <input class="form-control" id="var-nama" name="nama_opsi" type="text" required minlength="2" maxlength="80" placeholder="Contoh: Extra Large (20 oz)…" autocomplete="off">
      </div>

      <div class="form-group">
        <label class="form-label" for="var-harga">Tambahan Harga (Rp)</label>
        <input class="form-control tabular-nums" id="var-harga" name="harga_tambahan" type="number" min="0" step="500" value="0" required>
      </div>

      <div class="form-group">
        <label class="form-label" for="var-sort">Urutan Tampil</label>
        <input class="form-control tabular-nums" id="var-sort" name="sort_order" type="number" min="1" value="1" required>
      </div>

      <button type="submit" class="btn btn-primary btn-block">Tambah Variasi</button>
    </form>
  </section>

  <section class="panel-box">
    <div class="admin-panel-header">
      <h2 style="font-size: 1.35rem; font-weight: 800;">Daftar Variasi Aktif (<span class="tabular-nums"><?= count($variants) ?></span>)</h2>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Grup</th>
            <th>Nama Opsi</th>
            <th>Tambahan Harga</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($variants as $v): ?>
            <tr>
              <td><span class="badge badge-offwhite"><?= e($groupLabels[$v['group_type']] ?? $v['group_type']) ?></span></td>
              <td style="font-weight: 700;"><?= e($v['nama_opsi']) ?></td>
              <td class="tabular-nums"><?= (float) $v['harga_tambahan'] > 0 ? '+' . e(format_rupiah($v['harga_tambahan'])) : 'Gratis' ?></td>
              <td>
                <span class="badge <?= (int) $v['is_active'] === 1 ? 'badge-success' : 'badge-danger' ?>">
                  <?= (int) $v['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                </span>
              </td>
              <td>
                <div class="action-row">
                  <form method="post" action="<?= e(url('admin/variants.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="id" value="<?= (int) $v['id'] ?>">
                    <button type="submit" class="btn btn-sm"><?= (int) $v['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                  </form>
                  <form method="post" action="<?= e(url('admin/variants.php')) ?>" data-confirm="Hapus opsi variasi ini?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $v['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>

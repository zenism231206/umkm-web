<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_admin();

$conn = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_die();

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create' || $action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $nama = trim((string) ($_POST['nama_topping'] ?? ''));
        $harga = is_numeric($_POST['harga_tambahan'] ?? '0') ? (float) $_POST['harga_tambahan'] : -1;

        if (mb_strlen($nama) < 2 || $harga < 0) {
            set_flash('error', 'Nama topping dan harga tambahan tidak valid.');
            redirect('admin/toppings.php');
        }

        try {
            if ($action === 'create') {
                $stmt = $conn->prepare('INSERT INTO toppings (nama_topping, harga_tambahan, is_active) VALUES (?, ?, 1)');
                $stmt->bind_param('sd', $nama, $harga);
            } else {
                $stmt = $conn->prepare('UPDATE toppings SET nama_topping = ?, harga_tambahan = ? WHERE id = ?');
                $stmt->bind_param('sdi', $nama, $harga, $id);
            }
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Data topping berhasil disimpan.');
        } catch (mysqli_sql_exception) {
            set_flash('error', 'Nama topping tersebut sudah ada.');
        }
        redirect('admin/toppings.php');
    }

    if ($action === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare('UPDATE toppings SET is_active = 1 - is_active WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Status topping diperbarui.');
        }
        redirect('admin/toppings.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare('DELETE FROM toppings WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Topping dihapus.');
        }
        redirect('admin/toppings.php');
    }
}

$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editTop = null;
if ($editId > 0) {
    $st = $conn->prepare('SELECT * FROM toppings WHERE id = ? LIMIT 1');
    $st->bind_param('i', $editId);
    $st->execute();
    $editTop = $st->get_result()->fetch_assoc();
    $st->close();
}

$toppings = $conn->query('SELECT * FROM toppings ORDER BY nama_topping ASC')->fetch_all(MYSQLI_ASSOC);

$adminTitle = 'Kelola Topping & Add-on';
$adminNav = 'toppings';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<div class="admin-crud-grid">
  <section class="panel-box">
    <h2 style="font-size: 1.35rem; font-weight: 800; margin-bottom: 1rem;">
      <?= $editTop ? 'Edit Topping' : 'Tambah Topping Baru' ?>
    </h2>
    <form method="post" action="<?= e(url('admin/toppings.php')) ?>" class="form-stack">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="<?= $editTop ? 'update' : 'create' ?>">
      <?php if ($editTop): ?>
        <input type="hidden" name="id" value="<?= (int) $editTop['id'] ?>">
      <?php endif; ?>

      <div class="form-group">
        <label class="form-label" for="top-nama">Nama Topping / Add-on</label>
        <input class="form-control" id="top-nama" name="nama_topping" type="text" value="<?= e($editTop['nama_topping'] ?? '') ?>" required minlength="2" maxlength="80" placeholder="Contoh: Brown Sugar Boba…" autocomplete="off">
      </div>

      <div class="form-group">
        <label class="form-label" for="top-harga">Harga Tambahan (Rp)</label>
        <input class="form-control tabular-nums" id="top-harga" name="harga_tambahan" type="number" min="0" step="500" value="<?= e((string) ($editTop['harga_tambahan'] ?? '5000')) ?>" required>
      </div>

      <div class="action-row">
        <button type="submit" class="btn btn-primary" style="flex: 1;">
          <?= $editTop ? 'Simpan Perubahan' : 'Tambah Topping' ?>
        </button>
        <?php if ($editTop): ?>
          <a class="btn" href="<?= e(url('admin/toppings.php')) ?>">Batal</a>
        <?php endif; ?>
      </div>
    </form>
  </section>

  <section class="panel-box">
    <div class="admin-panel-header">
      <h2 style="font-size: 1.35rem; font-weight: 800;">Daftar Topping (<span class="tabular-nums"><?= count($toppings) ?></span>)</h2>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Topping</th>
            <th>Harga Tambahan</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($toppings as $t): ?>
            <tr>
              <td style="font-weight: 700;"><?= e($t['nama_topping']) ?></td>
              <td class="tabular-nums">+<?= e(format_rupiah($t['harga_tambahan'])) ?></td>
              <td>
                <span class="badge <?= (int) $t['is_active'] === 1 ? 'badge-success' : 'badge-danger' ?>">
                  <?= (int) $t['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                </span>
              </td>
              <td>
                <div class="action-row">
                  <a class="btn btn-sm" href="<?= e(url('admin/toppings.php?edit=' . (int) $t['id'])) ?>">Edit</a>
                  <form method="post" action="<?= e(url('admin/toppings.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                    <button type="submit" class="btn btn-sm"><?= (int) $t['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                  </form>
                  <form method="post" action="<?= e(url('admin/toppings.php')) ?>" data-confirm="Hapus topping ini?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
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

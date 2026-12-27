<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_admin();

$conn = db();

// Handle Create, Update, Delete via POST + CSRF
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_die();

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create' || $action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $nama = trim((string) ($_POST['nama_kategori'] ?? ''));
        $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));

        if (mb_strlen($nama) < 2 || mb_strlen($nama) > 100) {
            set_flash('error', 'Nama kategori wajib antara 2 hingga 100 karakter.');
            redirect('admin/categories.php' . ($action === 'update' && $id > 0 ? '?edit=' . $id : ''));
        }

        // Duplicate name check
        if ($action === 'create') {
            $dup = $conn->prepare('SELECT id FROM categories WHERE nama_kategori = ? LIMIT 1');
            $dup->bind_param('s', $nama);
        } else {
            $dup = $conn->prepare('SELECT id FROM categories WHERE nama_kategori = ? AND id != ? LIMIT 1');
            $dup->bind_param('si', $nama, $id);
        }
        $dup->execute();
        $isDup = $dup->get_result()->num_rows > 0;
        $dup->close();

        if ($isDup) {
            set_flash('error', 'Nama kategori tersebut sudah ada.');
            redirect('admin/categories.php' . ($action === 'update' && $id > 0 ? '?edit=' . $id : ''));
        }

        if ($action === 'create') {
            $stmt = $conn->prepare('INSERT INTO categories (nama_kategori, deskripsi) VALUES (?, ?)');
            $stmt->bind_param('ss', $nama, $deskripsi);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Kategori baru berhasil ditambahkan.');
        } else {
            $stmt = $conn->prepare('UPDATE categories SET nama_kategori = ?, deskripsi = ? WHERE id = ?');
            $stmt->bind_param('ssi', $nama, $deskripsi, $id);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Kategori berhasil diperbarui.');
        }
        redirect('admin/categories.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            set_flash('error', 'Kategori tidak valid.');
            redirect('admin/categories.php');
        }

        // Check foreign key usage before deleting
        $chk = $conn->prepare('SELECT COUNT(*) AS total FROM products WHERE kategori_id = ?');
        $chk->bind_param('i', $id);
        $chk->execute();
        $usedCount = (int) ($chk->get_result()->fetch_assoc()['total'] ?? 0);
        $chk->close();

        if ($usedCount > 0) {
            set_flash('error', "Kategori tidak dapat dihapus karena masih digunakan oleh {$usedCount} produk.");
            redirect('admin/categories.php');
        }

        $del = $conn->prepare('DELETE FROM categories WHERE id = ?');
        $del->bind_param('i', $id);
        $del->execute();
        $del->close();
        set_flash('success', 'Kategori berhasil dihapus.');
        redirect('admin/categories.php');
    }
}

$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editCategory = null;

if ($editId > 0) {
    $eStmt = $conn->prepare('SELECT id, nama_kategori, deskripsi FROM categories WHERE id = ? LIMIT 1');
    $eStmt->bind_param('i', $editId);
    $eStmt->execute();
    $editCategory = $eStmt->get_result()->fetch_assoc();
    $eStmt->close();
}

$categories = $conn->query(
    'SELECT c.id, c.nama_kategori, c.deskripsi, c.created_at, COUNT(p.id) AS total_produk
     FROM categories c
     LEFT JOIN products p ON p.kategori_id = c.id
     GROUP BY c.id, c.nama_kategori, c.deskripsi, c.created_at
     ORDER BY c.nama_kategori ASC'
)->fetch_all(MYSQLI_ASSOC);

$adminTitle = 'Kelola Kategori';
$adminNav = 'categories';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<div class="admin-crud-grid">
  <section class="panel-box">
    <h2 style="font-size: 1.35rem; font-weight: 800; margin-bottom: 1rem;">
      <?= $editCategory ? 'Edit Kategori' : 'Tambah Kategori Baru' ?>
    </h2>

    <form method="post" action="<?= e(url('admin/categories.php')) ?>" class="form-stack">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="<?= $editCategory ? 'update' : 'create' ?>">
      <?php if ($editCategory): ?>
        <input type="hidden" name="id" value="<?= (int) $editCategory['id'] ?>">
      <?php endif; ?>

      <div class="form-group">
        <label class="form-label" for="cat-name">Nama Kategori</label>
        <input
          class="form-control"
          id="cat-name"
          name="nama_kategori"
          type="text"
          value="<?= e($editCategory['nama_kategori'] ?? '') ?>"
          required
          minlength="2"
          maxlength="100"
          placeholder="Contoh: Signature Blend…"
          autocomplete="off"
        >
      </div>

      <div class="form-group">
        <label class="form-label" for="cat-desc">Deskripsi Singkat</label>
        <textarea
          class="form-control"
          id="cat-desc"
          name="deskripsi"
          placeholder="Ceritakan karakter racikan atau kategori menu ini…"
        ><?= e($editCategory['deskripsi'] ?? '') ?></textarea>
      </div>

      <div class="action-row">
        <button type="submit" class="btn btn-primary" style="flex: 1;">
          <?= $editCategory ? 'Simpan Perubahan' : 'Tambah Kategori' ?>
        </button>
        <?php if ($editCategory): ?>
          <a class="btn" href="<?= e(url('admin/categories.php')) ?>">Batal</a>
        <?php endif; ?>
      </div>
    </form>
  </section>

  <section class="panel-box">
    <div class="admin-panel-header">
      <h2 style="font-size: 1.35rem; font-weight: 800;">Daftar Kategori (<?= count($categories) ?>)</h2>
    </div>

    <?php if (empty($categories)): ?>
      <p style="color: var(--muted);">Belum ada kategori terdaftar.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Kategori</th>
              <th>Jumlah Produk</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($categories as $cat): ?>
              <tr>
                <td>
                  <strong><?= e($cat['nama_kategori']) ?></strong>
                  <?php if (!empty($cat['deskripsi'])): ?>
                    <div style="font-size: 0.85rem; color: var(--muted); margin-top: 0.2rem;">
                      <?= e($cat['deskripsi']) ?>
                    </div>
                  <?php endif; ?>
                </td>
                <td class="tabular-nums">
                  <span class="badge badge-yellow"><?= (int) $cat['total_produk'] ?> produk</span>
                </td>
                <td>
                  <div class="action-row">
                    <a class="btn btn-sm" href="<?= e(url('admin/categories.php?edit=' . (int) $cat['id'])) ?>">Edit</a>
                    <form method="post" action="<?= e(url('admin/categories.php')) ?>" data-confirm="Hapus kategori ini?">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                      <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>

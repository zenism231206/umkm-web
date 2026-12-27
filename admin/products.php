<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_admin();

$conn = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_die();

    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            set_flash('error', 'Menu tidak valid.');
            redirect('admin/products.php');
        }

        $ordChk = $conn->prepare('SELECT COUNT(*) AS total FROM order_details WHERE product_id = ?');
        $ordChk->bind_param('i', $id);
        $ordChk->execute();
        $orderedCount = (int) ($ordChk->get_result()->fetch_assoc()['total'] ?? 0);
        $ordChk->close();

        if ($orderedCount > 0) {
            set_flash('error', 'Menu sudah tercatat di riwayat transaksi pesanan sehingga tidak boleh dihapus. Atur stok ke 0 jika tidak dijual sementara.');
            redirect('admin/products.php');
        }

        $imgStmt = $conn->prepare('SELECT gambar FROM products WHERE id = ? LIMIT 1');
        $imgStmt->bind_param('i', $id);
        $imgStmt->execute();
        $row = $imgStmt->get_result()->fetch_assoc();
        $imgStmt->close();

        if ($row) {
            $delStmt = $conn->prepare('DELETE FROM products WHERE id = ?');
            $delStmt->bind_param('i', $id);
            $delStmt->execute();
            $delStmt->close();

            delete_product_image($row['gambar']);
            set_flash('success', 'Menu dan berkas gambarnya berhasil dihapus.');
        } else {
            set_flash('error', 'Menu tidak ditemukan.');
        }
        redirect('admin/products.php');
    }
}

$categories = get_all_categories();
$search = trim((string) ($_GET['q'] ?? ''));
$kategoriId = isset($_GET['kategori']) ? (int) $_GET['kategori'] : 0;
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$whereParts = [];
$types = '';
$params = [];

if ($search !== '') {
    $whereParts[] = '(p.nama_produk LIKE ? OR p.deskripsi LIKE ?)';
    $like = '%' . $search . '%';
    $types .= 'ss';
    $params[] = $like;
    $params[] = $like;
}

if ($kategoriId > 0) {
    $whereParts[] = 'p.kategori_id = ?';
    $types .= 'i';
    $params[] = $kategoriId;
}

$whereSql = !empty($whereParts) ? 'WHERE ' . implode(' AND ', $whereParts) : '';

$countStmt = $conn->prepare("SELECT COUNT(*) AS total FROM products p {$whereSql}");
if ($types !== '') {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$totalRows = (int) ($countStmt->get_result()->fetch_assoc()['total'] ?? 0);
$countStmt->close();

$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

$listSql = "SELECT p.id, p.nama_produk, p.harga, p.stok, p.gambar, p.is_signature, p.is_best_seller, p.created_at, c.nama_kategori
            FROM products p
            INNER JOIN categories c ON c.id = p.kategori_id
            {$whereSql}
            ORDER BY p.id DESC
            LIMIT ? OFFSET ?";
$listStmt = $conn->prepare($listSql);
$listTypes = $types . 'ii';
$listParams = array_merge($params, [$perPage, $offset]);
$listStmt->bind_param($listTypes, ...$listParams);
$listStmt->execute();
$products = $listStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$listStmt->close();

$adminTitle = 'Kelola Menu';
$adminNav = 'products';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<section class="panel-box">
  <div class="admin-panel-header">
    <h2 style="font-size: 1.35rem; font-weight: 800;">Daftar Menu (<span class="tabular-nums"><?= $totalRows ?></span>)</h2>
    <a class="btn btn-primary btn-sm" href="<?= e(url('admin/product_form.php')) ?>">+ Tambah Menu Baru</a>
  </div>

  <form method="get" action="<?= e(url('admin/products.php')) ?>" class="filter-form" style="margin-bottom: 1.25rem;">
    <div class="form-group">
      <label class="form-label" for="admin-q">Cari Menu</label>
      <input class="form-control" id="admin-q" name="q" type="search" value="<?= e($search) ?>" placeholder="Cari nama minuman atau kopi…">
    </div>

    <div class="form-group">
      <label class="form-label" for="admin-kat">Kategori</label>
      <select class="form-control" id="admin-kat" name="kategori">
        <option value="0">Semua Kategori</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= (int) $cat['id'] ?>" <?= $kategoriId === (int) $cat['id'] ? 'selected' : '' ?>>
            <?= e($cat['nama_kategori']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="action-row">
      <button type="submit" class="btn btn-primary">Filter</button>
      <?php if ($search !== '' || $kategoriId > 0): ?>
        <a class="btn" href="<?= e(url('admin/products.php')) ?>">Reset</a>
      <?php endif; ?>
    </div>
  </form>

  <?php if (empty($products)): ?>
    <div class="empty-state">
      <h3>Belum Ada Menu yang Cocok</h3>
      <p>Tambahkan menu baru atau ubah kata kunci pencarian Anda.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Foto</th>
            <th>Nama Menu</th>
            <th>Kategori &amp; Sorotan</th>
            <th>Harga</th>
            <th>Stok</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($products as $prod): ?>
            <?php $stockMeta = stock_status_meta((int) $prod['stok']); ?>
            <tr>
              <td>
                <img class="admin-thumb" src="<?= e(product_image_url($prod['gambar'])) ?>" alt="<?= e($prod['nama_produk']) ?>" width="56" height="44">
              </td>
              <td style="font-weight: 700;">
                <a href="<?= e(url('pages/product.php?id=' . (int) $prod['id'])) ?>" target="_blank" rel="noopener">
                  <?= e($prod['nama_produk']) ?>
                </a>
              </td>
              <td>
                <div class="action-row" style="gap: 0.35rem;">
                  <span class="badge badge-offwhite"><?= e($prod['nama_kategori']) ?></span>
                  <?php if ((int) $prod['is_signature'] === 1): ?>
                    <span class="badge badge-black">SIGNATURE</span>
                  <?php endif; ?>
                  <?php if ((int) $prod['is_best_seller'] === 1): ?>
                    <span class="badge badge-yellow">BEST SELLER</span>
                  <?php endif; ?>
                </div>
              </td>
              <td class="tabular-nums" style="font-weight: 700;"><?= e(format_rupiah($prod['harga'])) ?></td>
              <td><span class="badge <?= e($stockMeta['class']) ?> tabular-nums"><?= (int) $prod['stok'] ?></span></td>
              <td>
                <div class="action-row">
                  <a class="btn btn-sm" href="<?= e(url('admin/product_form.php?id=' . (int) $prod['id'])) ?>">Edit</a>
                  <form method="post" action="<?= e(url('admin/products.php')) ?>" data-confirm="Hapus menu ini secara permanen?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $prod['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if ($totalPages > 1): ?>
      <nav class="pagination" aria-label="Halaman menu admin">
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
          <?php
          $pgParams = ['page' => $p];
          if ($search !== '') $pgParams['q'] = $search;
          if ($kategoriId > 0) $pgParams['kategori'] = $kategoriId;
          ?>
          <a class="page-link tabular-nums <?= $p === $page ? 'is-active' : '' ?>" href="<?= e(url('admin/products.php?' . http_build_query($pgParams))) ?>">
            <?= $p ?>
          </a>
        <?php endfor; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>

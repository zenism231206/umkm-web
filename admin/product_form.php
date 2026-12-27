<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_admin();

$conn = db();
$categories = get_all_categories();

$id = isset($_GET['id']) ? (int) $_GET['id'] : (int) ($_POST['id'] ?? 0);
$isEdit = $id > 0;
$existing = null;

if ($isEdit) {
    $stmt = $conn->prepare('SELECT id, kategori_id, nama_produk, deskripsi, harga, stok, gambar, is_signature, is_best_seller, allow_customization FROM products WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$existing) {
        set_flash('error', 'Menu yang ingin diedit tidak ditemukan.');
        redirect('admin/products.php');
    }
}

$errors = [];
$formData = [
    'kategori_id' => $existing['kategori_id'] ?? ($categories[0]['id'] ?? 0),
    'nama_produk' => $existing['nama_produk'] ?? '',
    'deskripsi' => $existing['deskripsi'] ?? '',
    'harga' => $existing['harga'] ?? '',
    'stok' => $existing['stok'] ?? '25',
    'gambar' => $existing['gambar'] ?? null,
    'is_signature' => (int) ($existing['is_signature'] ?? 0),
    'is_best_seller' => (int) ($existing['is_best_seller'] ?? 0),
    'allow_customization' => (int) ($existing['allow_customization'] ?? 1),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_die();

    $kategoriId = (int) ($_POST['kategori_id'] ?? 0);
    $namaProduk = trim((string) ($_POST['nama_produk'] ?? ''));
    $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));
    $hargaRaw = str_replace([',', ' '], ['.', ''], trim((string) ($_POST['harga'] ?? '0')));
    $harga = is_numeric($hargaRaw) ? (float) $hargaRaw : -1;
    $stok = isset($_POST['stok']) && is_numeric($_POST['stok']) ? (int) $_POST['stok'] : -1;
    $isSignature = isset($_POST['is_signature']) ? 1 : 0;
    $isBestSeller = isset($_POST['is_best_seller']) ? 1 : 0;
    $allowCustom = isset($_POST['allow_customization']) ? 1 : 0;
    $removeImage = isset($_POST['remove_image']);

    $formData = [
        'kategori_id' => $kategoriId,
        'nama_produk' => $namaProduk,
        'deskripsi' => $deskripsi,
        'harga' => $_POST['harga'] ?? '',
        'stok' => $_POST['stok'] ?? '',
        'gambar' => $existing['gambar'] ?? null,
        'is_signature' => $isSignature,
        'is_best_seller' => $isBestSeller,
        'allow_customization' => $allowCustom,
    ];

    $catChk = $conn->prepare('SELECT id FROM categories WHERE id = ? LIMIT 1');
    $catChk->bind_param('i', $kategoriId);
    $catChk->execute();
    $catValid = $catChk->get_result()->num_rows === 1;
    $catChk->close();

    if (!$catValid) {
        $errors[] = 'Pilih kategori menu yang valid.';
    }
    if (mb_strlen($namaProduk) < 3 || mb_strlen($namaProduk) > 150) {
        $errors[] = 'Nama menu wajib antara 3 hingga 150 karakter.';
    }
    if (mb_strlen($deskripsi) < 10) {
        $errors[] = 'Deskripsi menu minimal 10 karakter.';
    }
    if ($harga <= 0) {
        $errors[] = 'Harga menu wajib lebih dari 0.';
    }
    if ($stok < 0) {
        $errors[] = 'Stok menu tidak boleh negatif.';
    }

    $newImageFilename = $existing['gambar'] ?? null;
    $uploadedNewFile = false;

    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE) {
        $uploadResult = upload_product_image($_FILES['gambar']);
        if (!$uploadResult['ok']) {
            $errors[] = (string) $uploadResult['error'];
        } else {
            $newImageFilename = $uploadResult['filename'];
            $uploadedNewFile = true;
        }
    } elseif ($isEdit && $removeImage) {
        $newImageFilename = null;
    }

    if (empty($errors)) {
        if ($isEdit) {
            $upd = $conn->prepare(
                'UPDATE products SET kategori_id = ?, nama_produk = ?, deskripsi = ?, harga = ?, stok = ?, gambar = ?, is_signature = ?, is_best_seller = ?, allow_customization = ? WHERE id = ?'
            );
            $upd->bind_param('issdisiiii', $kategoriId, $namaProduk, $deskripsi, $harga, $stok, $newImageFilename, $isSignature, $isBestSeller, $allowCustom, $id);
            $upd->execute();
            $upd->close();

            if (($uploadedNewFile || $removeImage) && !empty($existing['gambar']) && $existing['gambar'] !== $newImageFilename) {
                delete_product_image($existing['gambar']);
            }

            set_flash('success', 'Perubahan menu "' . $namaProduk . '" berhasil disimpan.');
        } else {
            $ins = $conn->prepare(
                'INSERT INTO products (kategori_id, nama_produk, deskripsi, harga, stok, gambar, is_signature, is_best_seller, allow_customization) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->bind_param('issdisiii', $kategoriId, $namaProduk, $deskripsi, $harga, $stok, $newImageFilename, $isSignature, $isBestSeller, $allowCustom);
            $ins->execute();
            $ins->close();

            set_flash('success', 'Menu baru "' . $namaProduk . '" berhasil ditambahkan.');
        }
        redirect('admin/products.php');
    } elseif ($uploadedNewFile && $newImageFilename !== null) {
        delete_product_image($newImageFilename);
    }
}

$adminTitle = $isEdit ? 'Edit Menu' : 'Tambah Menu Baru';
$adminNav = 'products';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<div class="panel-box" style="max-width: 820px;">
  <div class="admin-panel-header">
    <h2 style="font-size: 1.4rem; font-weight: 800;"><?= e($adminTitle) ?></h2>
    <a class="btn btn-sm" href="<?= e(url('admin/products.php')) ?>">Kembali ke Daftar Menu</a>
  </div>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-error" style="margin-bottom: 1.25rem; display: block;">
      <ul style="margin: 0; padding-left: 1.2rem;">
        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data" class="form-stack">
    <?= csrf_field() ?>
    <?php if ($isEdit): ?>
      <input type="hidden" name="id" value="<?= $id ?>">
    <?php endif; ?>

    <div class="form-group">
      <label class="form-label" for="prod-kategori">Kategori Menu</label>
      <select class="form-control" id="prod-kategori" name="kategori_id" required>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= (int) $cat['id'] ?>" <?= (int) $formData['kategori_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
            <?= e($cat['nama_kategori']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-group">
      <label class="form-label" for="prod-nama">Nama Menu</label>
      <input class="form-control" id="prod-nama" name="nama_produk" type="text" value="<?= e((string) $formData['nama_produk']) ?>" required minlength="3" maxlength="150" placeholder="Contoh: Zen Oat Flat White…" autocomplete="off">
    </div>

    <div class="admin-split-grid">
      <div class="form-group">
        <label class="form-label" for="prod-harga">Harga Dasar (Rp)</label>
        <input class="form-control tabular-nums" id="prod-harga" name="harga" type="number" step="500" min="1" value="<?= e((string) $formData['harga']) ?>" required placeholder="38000…">
      </div>

      <div class="form-group">
        <label class="form-label" for="prod-stok">Stok Harian</label>
        <input class="form-control tabular-nums" id="prod-stok" name="stok" type="number" min="0" value="<?= e((string) $formData['stok']) ?>" required>
      </div>
    </div>

    <div style="display: flex; flex-wrap: wrap; gap: 1rem; padding: 0.9rem; background: var(--offwhite); border: var(--border-sm);">
      <label style="display: flex; align-items: center; gap: 0.45rem; font-weight: 700; cursor: pointer;">
        <input type="checkbox" name="is_signature" value="1" <?= (int) $formData['is_signature'] === 1 ? 'checked' : '' ?> style="width: 18px; height: 18px;">
        <span>Tampilkan di Signature Coffee</span>
      </label>
      <label style="display: flex; align-items: center; gap: 0.45rem; font-weight: 700; cursor: pointer;">
        <input type="checkbox" name="is_best_seller" value="1" <?= (int) $formData['is_best_seller'] === 1 ? 'checked' : '' ?> style="width: 18px; height: 18px;">
        <span>Tampilkan di Best Seller</span>
      </label>
      <label style="display: flex; align-items: center; gap: 0.45rem; font-weight: 700; cursor: pointer;">
        <input type="checkbox" name="allow_customization" value="1" <?= (int) $formData['allow_customization'] === 1 ? 'checked' : '' ?> style="width: 18px; height: 18px;">
        <span>Aktifkan Ukuran / Gula / Es / Topping</span>
      </label>
    </div>

    <div class="form-group">
      <label class="form-label" for="prod-deskripsi">Deskripsi &amp; Profil Rasa</label>
      <textarea class="form-control" id="prod-deskripsi" name="deskripsi" required minlength="10" style="min-height: 130px;" placeholder="Jelaskan biji kopi, catatan rasa, dan cara penyajian…"><?= e((string) $formData['deskripsi']) ?></textarea>
    </div>

    <div class="form-group">
      <label class="form-label" for="prod-gambar">Foto Menu (JPG, PNG, WEBP — Maks. 2 MB)</label>
      <input class="form-control" id="prod-gambar" name="gambar" type="file" accept="image/jpeg,image/png,image/webp" data-preview-target="prod-preview-img">
      <div style="margin-top: 0.75rem; display: flex; flex-wrap: wrap; align-items: center; gap: 1rem;">
        <img id="prod-preview-img" src="<?= e(product_image_url($formData['gambar'])) ?>" alt="Pratinjau foto menu" width="160" height="120" style="width: 160px; height: 120px; object-fit: cover; border: var(--border-sm);">
        <?php if ($isEdit && !empty($existing['gambar'])): ?>
          <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
            <input type="checkbox" name="remove_image" value="1" style="width: 18px; height: 18px;">
            <span>Hapus foto saat ini</span>
          </label>
        <?php endif; ?>
      </div>
    </div>

    <div class="action-row">
      <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Simpan Perubahan Menu' : 'Simpan Menu Baru' ?></button>
      <a class="btn" href="<?= e(url('admin/products.php')) ?>">Batal</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>

<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    set_flash('error', 'Menu tidak ditemukan.');
    redirect('pages/catalog.php');
}

$conn = db();
$stmt = $conn->prepare(
    'SELECT p.id, p.kategori_id, p.nama_produk, p.deskripsi, p.harga, p.stok, p.gambar,
            p.is_signature, p.is_best_seller, p.allow_customization, p.created_at, c.nama_kategori
     FROM products p
     INNER JOIN categories c ON c.id = p.kategori_id
     WHERE p.id = ?
     LIMIT 1'
);
$stmt->bind_param('i', $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
    set_flash('error', 'Menu tidak ditemukan atau telah dihapus.');
    redirect('pages/catalog.php');
}

$stockCount = (int) $product['stok'];
$stockMeta = stock_status_meta($stockCount);
$allowCustom = (int) ($product['allow_customization'] ?? 1) === 1;
$variants = $allowCustom ? get_variants_by_group() : ['size' => [], 'sugar' => [], 'ice' => []];
$toppings = $allowCustom ? get_active_toppings() : [];

$catLabel = category_display_label((string) $product['nama_kategori']);
$catSlug = slugify_label((string) $product['nama_kategori']);
$isBest = (int) $product['is_best_seller'] === 1;
$isSignature = (int) $product['is_signature'] === 1;

$related = [];
foreach (get_home_menu_products() as $item) {
    if ((int) $item['id'] !== $id) {
        $related[] = $item;
    }
}
$related = array_slice($related, 0, 3);

$pageTitle = $product['nama_produk'];
$activeNav = 'catalog';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-section detail-wrap">
  <div class="container">
    <nav aria-label="Breadcrumb">
      <ol class="breadcrumb">
        <li><a href="<?= e(url('index.php')) ?>">Home</a></li>
        <li><a href="<?= e(url('pages/catalog.php')) ?>">Menu</a></li>
        <li><a href="<?= e(url('pages/catalog.php?kategori=' . rawurlencode($catSlug))) ?>"><?= e($catLabel) ?></a></li>
        <li aria-current="page"><?= e($product['nama_produk']) ?></li>
      </ol>
    </nav>

    <div class="detail-grid">
      <div class="detail-media" data-reveal>
        <div
          class="detail-image-frame"
          data-zoom-frame
          role="button"
          tabindex="0"
          aria-pressed="false"
          aria-label="Perbesar atau perkecil foto <?= e($product['nama_produk']) ?>"
        >
          <img
            src="<?= e(product_image_url($product['gambar'])) ?>"
            alt="<?= e($product['nama_produk']) ?>"
            width="800"
            height="600"
            fetchpriority="high"
            decoding="async"
          >
          <span class="zoom-chip" aria-hidden="true">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
              <circle cx="11" cy="11" r="7"></circle>
              <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              <line x1="11" y1="8" x2="11" y2="14"></line>
              <line x1="8" y1="11" x2="14" y2="11"></line>
            </svg>
            <span data-zoom-chip-text>Klik untuk perbesar</span>
          </span>
        </div>

        <div class="detail-note-card">
          <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
            <path d="M4 9h12v6a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5V9z"></path>
            <path d="M16 10h2.2a2.2 2.2 0 0 1 0 4.4H16"></path>
            <path d="M8 3.5v2M12 3.5v2"></path>
          </svg>
          <div>
            <strong>Diracik Segar Setiap Pesanan</strong>
            <span>Pilih ukuran, tingkat gula, es, dan topping favoritmu sebelum masuk keranjang.</span>
          </div>
        </div>
      </div>

      <div class="detail-info-panel" data-reveal>
        <div>
          <span class="eyebrow" style="margin-bottom: 0.55rem;"><?= e($catLabel) ?></span>
          <?php if ($isBest || $isSignature): ?>
            <div class="pc-badges" style="position: static; margin-bottom: 0.7rem; max-width: none;">
              <?php if ($isBest): ?><span class="pc-badge is-bestseller">Best Seller</span><?php endif; ?>
              <?php if ($isSignature): ?><span class="pc-badge is-signature">Signature</span><?php endif; ?>
            </div>
          <?php endif; ?>
          <h1><?= e($product['nama_produk']) ?></h1>
          <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.85rem; margin-top: 0.55rem;">
            <div class="detail-price tabular-nums"><?= e(format_rupiah($product['harga'])) ?></div>
            <span class="badge <?= e($stockMeta['class']) ?>"><?= e($stockMeta['label']) ?></span>
          </div>
        </div>

        <div class="detail-description"><?= e($product['deskripsi']) ?></div>

        <?php if (is_admin()): ?>
          <div class="alert alert-warning">
            <span>Anda masuk sebagai Admin Barista.</span>
            <a class="btn btn-sm btn-pill" href="<?= e(url('admin/product_form.php?id=' . (int) $product['id'])) ?>">Edit Menu Ini</a>
          </div>
        <?php elseif ($stockCount <= 0): ?>
          <div class="alert alert-error">
            <span>Stok sajian ini sedang habis untuk sementara.</span>
          </div>
          <a class="btn btn-primary btn-pill" href="<?= e(url('pages/catalog.php')) ?>">Lihat Menu Lainnya</a>
        <?php else: ?>
          <form
            method="post"
            action="<?= e(url('customer/cart.php')) ?>"
            class="form-stack"
            data-product-custom-form
            data-cart-form
            data-base-price="<?= e((string) (float) $product['harga']) ?>"
          >
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">

            <?php if ($allowCustom && !empty($variants['size'])): ?>
              <fieldset class="option-fieldset">
                <legend class="option-legend">Ukuran</legend>
                <div class="option-grid">
                  <?php foreach ($variants['size'] as $idx => $opt): ?>
                    <label class="option-chip">
                      <input
                        type="radio"
                        name="size_id"
                        value="<?= (int) $opt['id'] ?>"
                        data-extra-price="<?= e((string) (float) $opt['harga_tambahan']) ?>"
                        <?= $idx === 0 ? 'checked' : '' ?>
                      >
                      <span><?= e($opt['nama_opsi']) ?></span>
                      <?php if ((float) $opt['harga_tambahan'] > 0): ?>
                        <span class="tabular-nums">+<?= e(format_rupiah($opt['harga_tambahan'])) ?></span>
                      <?php endif; ?>
                    </label>
                  <?php endforeach; ?>
                </div>
              </fieldset>
            <?php endif; ?>

            <?php if ($allowCustom && !empty($variants['sugar'])): ?>
              <fieldset class="option-fieldset">
                <legend class="option-legend">Tingkat Gula</legend>
                <div class="option-grid">
                  <?php foreach ($variants['sugar'] as $idx => $opt): ?>
                    <label class="option-chip">
                      <input
                        type="radio"
                        name="sugar_id"
                        value="<?= (int) $opt['id'] ?>"
                        data-extra-price="<?= e((string) (float) $opt['harga_tambahan']) ?>"
                        <?= $idx === 0 ? 'checked' : '' ?>
                      >
                      <span><?= e($opt['nama_opsi']) ?></span>
                      <?php if ((float) $opt['harga_tambahan'] > 0): ?>
                        <span class="tabular-nums">+<?= e(format_rupiah($opt['harga_tambahan'])) ?></span>
                      <?php endif; ?>
                    </label>
                  <?php endforeach; ?>
                </div>
              </fieldset>
            <?php endif; ?>

            <?php if ($allowCustom && !empty($variants['ice'])): ?>
              <fieldset class="option-fieldset">
                <legend class="option-legend">Pilihan Es / Suhu</legend>
                <div class="option-grid">
                  <?php foreach ($variants['ice'] as $idx => $opt): ?>
                    <label class="option-chip">
                      <input
                        type="radio"
                        name="ice_id"
                        value="<?= (int) $opt['id'] ?>"
                        data-extra-price="<?= e((string) (float) $opt['harga_tambahan']) ?>"
                        <?= $idx === 0 ? 'checked' : '' ?>
                      >
                      <span><?= e($opt['nama_opsi']) ?></span>
                      <?php if ((float) $opt['harga_tambahan'] > 0): ?>
                        <span class="tabular-nums">+<?= e(format_rupiah($opt['harga_tambahan'])) ?></span>
                      <?php endif; ?>
                    </label>
                  <?php endforeach; ?>
                </div>
              </fieldset>
            <?php endif; ?>

            <?php if ($allowCustom && !empty($toppings)): ?>
              <fieldset class="option-fieldset">
                <legend class="option-legend">Topping</legend>
                <div style="display: grid; gap: 0.15rem;">
                  <?php foreach ($toppings as $top): ?>
                    <label class="option-chip is-topping">
                      <input
                        type="checkbox"
                        name="topping_ids[]"
                        value="<?= (int) $top['id'] ?>"
                        data-extra-price="<?= e((string) (float) $top['harga_tambahan']) ?>"
                      >
                      <span><?= e($top['nama_topping']) ?></span>
                      <span class="tabular-nums" style="color: var(--muted);">(+<?= e(format_rupiah($top['harga_tambahan'])) ?>)</span>
                    </label>
                  <?php endforeach; ?>
                </div>
              </fieldset>
            <?php endif; ?>

            <div class="summary-row" style="background: var(--yellow-soft); border: 1.5px solid var(--ink); border-radius: var(--radius-sm); padding: 0.8rem 1rem; align-items: center;">
              <span style="font-weight: 700;">Total Harga Sajian</span>
              <strong class="tabular-nums" data-live-total style="font-size: 1.3rem;"><?= e(format_rupiah($product['harga'])) ?></strong>
            </div>

            <div class="qty-row">
              <div>
                <label class="form-label" for="product-qty" style="display: block; margin-bottom: 0.3rem;">Jumlah</label>
                <div class="qty-stepper" data-qty-stepper>
                  <button type="button" class="qty-stepper-btn" data-qty-dec aria-label="Kurangi jumlah">−</button>
                  <input
                    class="qty-input tabular-nums"
                    id="product-qty"
                    name="qty"
                    type="number"
                    min="1"
                    max="<?= $stockCount ?>"
                    value="1"
                    inputmode="numeric"
                    required
                  >
                  <button type="button" class="qty-stepper-btn" data-qty-inc aria-label="Tambah jumlah">+</button>
                </div>
              </div>

              <button type="submit" class="btn btn-primary btn-pill" style="flex: 1; align-self: flex-end; min-height: 44px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                  <path d="M6 6h15l-1.5 9h-12z"></path>
                  <circle cx="9" cy="20" r="1.5"></circle>
                  <circle cx="18" cy="20" r="1.5"></circle>
                </svg>
                <span>Tambah ke Keranjang</span>
              </button>
            </div>
            <p class="form-help">Bayar dengan QRIS atau Virtual Account saat checkout. Butuh akun pelanggan untuk menyelesaikan pesanan.</p>
          </form>
        <?php endif; ?>
      </div>
    </div>

    <?php if (!empty($related)): ?>
      <section class="related-section" aria-labelledby="related-title">
        <div class="related-head">
          <div>
            <span class="eyebrow">You May Also Like</span>
            <h2 id="related-title">Racikan Lainnya</h2>
          </div>
          <a class="btn btn-sm btn-pill" href="<?= e(url('pages/catalog.php')) ?>">Semua Menu →</a>
        </div>
        <div class="catalog-grid">
          <?php foreach ($related as $idx => $item): ?>
            <?= render_product_card($item, ['order' => $idx + 1]) ?>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

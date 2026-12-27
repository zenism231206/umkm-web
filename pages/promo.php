<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$promos = get_active_promos();

$pageTitle = 'Promo Spesial';
$activeNav = 'promo';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-hero">
  <div class="container page-hero-inner">
    <nav aria-label="Breadcrumb">
      <ol class="breadcrumb">
        <li><a href="<?= e(url('index.php')) ?>">Home</a></li>
        <li aria-current="page">Promo</li>
      </ol>
    </nav>
    <span class="eyebrow">Promo &amp; Penawaran</span>
    <h1>Promo <span class="accent">Spesial.</span></h1>
    <p>Good coffee, better deal. Gunakan kode promo di bawah saat checkout dan nikmati potongan harga untuk racikan favoritmu.</p>
    <span class="page-hero-script">Sip more, pay less.</span>
  </div>
</section>

<section class="page-section">
  <div class="container">
    <?php if (empty($promos)): ?>
      <div class="empty-state">
        <h2>Belum Ada Promo Aktif</h2>
        <p>Promo baru sedang disiapkan. Berlangganan newsletter kami di bagian bawah halaman agar tidak ketinggalan kabar terbaru.</p>
        <a class="btn btn-primary btn-pill" href="<?= e(url('pages/catalog.php')) ?>">Lihat Menu</a>
      </div>
    <?php else: ?>
      <div class="promo-page-grid">
        <?php foreach ($promos as $idx => $promo): ?>
          <?php
          $hasExpiry = !empty($promo['berlaku_sampai']);
          $hasMax = isset($promo['maks_diskon']) && $promo['maks_diskon'] !== null && $promo['maks_diskon'] !== '' && (float) $promo['maks_diskon'] > 0;
          ?>
          <article class="promo-tile" data-reveal>
            <div class="promo-tile-top">
              <span class="promo-tile-kode"><?= e($promo['kode']) ?></span>
              <span class="badge badge-yellow"><?= $idx === 0 ? 'Promo Unggulan' : 'Aktif' ?></span>
            </div>

            <div class="promo-tile-value">
              <?= e(promo_value_label($promo)) ?>
              <small>Potongan</small>
            </div>

            <h2><?= e($promo['judul']) ?></h2>
            <p class="promo-tile-desc"><?= e($promo['deskripsi'] ?? '') ?></p>

            <ul class="promo-tile-meta">
              <li><span>Min. Belanja</span><strong class="tabular-nums"><?= e(format_rupiah($promo['min_pembelian'])) ?></strong></li>
              <li><span>Maks. Diskon</span><strong class="tabular-nums"><?= $hasMax ? e(format_rupiah($promo['maks_diskon'])) : 'Tanpa batas' ?></strong></li>
              <li><span>Berlaku Sampai</span><strong><?= $hasExpiry ? e(format_date_short($promo['berlaku_sampai'])) : 'Tanpa batas waktu' ?></strong></li>
            </ul>

            <div class="promo-tile-foot">
              <span class="promo-ticket promo-ticket-light">
                <span>Kode</span>
                <strong><?= e($promo['kode']) ?></strong>
              </span>
              <button type="button" class="btn btn-sm btn-pill" data-copy-text="<?= e($promo['kode']) ?>" data-copy-label="Kode promo <?= e($promo['kode']) ?> tersalin!">Salin Kode</button>
              <a class="btn btn-primary btn-sm btn-pill" href="<?= e(url('pages/catalog.php')) ?>">Pakai Sekarang →</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

      <div class="promo-how">
        <div class="promo-how-step" data-reveal>
          <span>01</span>
          <strong>Pilih Menu Favorit</strong>
          <p>Tambahkan racikan favoritmu ke keranjang. Pastikan subtotal memenuhi minimal belanja promo.</p>
        </div>
        <div class="promo-how-step" data-reveal>
          <span>02</span>
          <strong>Masukkan Kode Promo</strong>
          <p>Di halaman checkout, tulis kode promo pada kolom yang tersedia lalu tekan Terapkan.</p>
        </div>
        <div class="promo-how-step" data-reveal>
          <span>03</span>
          <strong>Hemat &amp; Nikmati</strong>
          <p>Diskon langsung mengurangi total pembayaran. Bayar via QRIS atau Virtual Account dan tunggu diracik.</p>
        </div>
      </div>
    <?php endif; ?>

    <div class="cta-band" style="margin-top: clamp(2.4rem, 5vw, 3.8rem);">
      <div>
        <h2>Siap Pakai Promomu?</h2>
        <p>Pilih menu, terapkan kode promo di checkout, dan biarkan kami meracik momenmu hari ini.</p>
      </div>
      <div class="action-row">
        <a class="btn btn-primary btn-pill" href="<?= e(url('pages/catalog.php')) ?>">Lihat Menu →</a>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$settings = get_store_settings();
$menuProducts = get_home_menu_products();
$activePromos = get_active_promos();
$bestPromo = $activePromos[0] ?? null;
$menuCount = count($menuProducts);

$filterTabs = [
    'all' => 'All',
    'coffee' => 'Coffee',
    'non-coffee' => 'Non-Coffee',
    'tea' => 'Tea',
    'signature' => 'Signature',
    'best-seller' => 'Best Seller',
];

$pageTitle = 'Good Coffee. Good Mood.';
$activeNav = 'home';
$bodyClass = 'page-home';
require_once __DIR__ . '/includes/header.php';
?>

<!-- ============================================================
     HERO
     ============================================================ -->
<section class="hero-section" aria-labelledby="hero-title">
  <div class="hero-grid-lines" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></div>
  <div class="container hero-split">
    <div class="hero-copy-col">
      <span class="hero-kicker">
        <span class="hero-kicker-dot" aria-hidden="true"></span>
        <span>Good Coffee. Good Mood. — Samarinda</span>
      </span>

      <h1 class="hero-title" id="hero-title">
        <span class="hero-line"><span>Good Coffee.</span></span>
        <span class="hero-line hero-line-accent"><span>Good Mood.</span></span>
      </h1>

      <div class="hero-script-row">
        <span class="hero-script">Brew Your Own Moment</span>
        <svg class="hero-script-arrow" viewBox="0 0 74 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M2 6c14-5 34-5 52 2"></path>
          <path d="M54 8l12-1-5 11"></path>
        </svg>
      </div>

      <p class="hero-lead">
        Nikmati setiap tegukan, untuk hari yang lebih baik. Biji kopi pilihan Nusantara, diracik teliti oleh barista kami di bar bernuansa retro industrial.
      </p>

      <div class="hero-cta-row">
        <a class="btn btn-primary btn-pill" href="#showcase">
          <span>Explore Menu</span>
          <span aria-hidden="true">→</span>
        </a>
        <a class="btn btn-ghost-light btn-pill" href="<?= e(url('pages/catalog.php')) ?>">
          <span>Order Now</span>
        </a>
      </div>

      <div class="hero-meta-row">
        <div class="hero-meta-item"><strong>100%</strong><span>Biji Pilihan</span></div>
        <div class="hero-meta-item"><strong><?= $menuCount ?>+</strong><span>Menu Andalan</span></div>
        <div class="hero-meta-item"><strong>07–22</strong><span>Buka Tiap Hari</span></div>
      </div>
    </div>

    <div class="hero-media-col">
      <div class="hero-media-backdrop" aria-hidden="true"></div>

      <svg class="hero-beans" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <ellipse cx="24" cy="24" rx="11" ry="17" transform="rotate(28 24 24)"></ellipse>
        <path d="M18 12c5 6 7 14 12 24"></path>
        <ellipse cx="43" cy="43" rx="10" ry="15" transform="rotate(-24 43 43)"></ellipse>
        <path d="M39 32c3 6 4 12 8 22"></path>
      </svg>

      <div class="hero-photo-frame">
        <figure class="hero-diagonal-photo">
          <img
            src="<?= e(url('assets/uploads/zen_hero_coffee.jpg')) ?>"
            alt="Iced Latte khas ZEN COFFEE di meja kayu bar kopi"
            width="800"
            height="600"
            fetchpriority="high"
            decoding="async"
          >
        </figure>
        <div class="hero-photo-tag">
          <span>House Favorite</span>
          <strong>Zen Oat Flat White</strong>
        </div>
      </div>

      <div class="hero-sticker" aria-hidden="true">
        <div class="hero-sticker-inner">
          <span>Fresh</span>
          <strong>Brewed</strong>
          <span class="hero-sticker-star">★ Daily ★</span>
        </div>
      </div>

      <svg class="hero-beans hero-beans-2" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <ellipse cx="24" cy="24" rx="10" ry="16" transform="rotate(28 24 24)"></ellipse>
        <path d="M19 13c4 6 6 13 10 22"></path>
        <ellipse cx="44" cy="44" rx="9" ry="14" transform="rotate(-24 44 44)"></ellipse>
        <path d="M40 34c3 5 4 11 7 20"></path>
      </svg>
    </div>
  </div>
</section>

<!-- ============================================================
     PROMO & ORDER TRACKING
     ============================================================ -->
<section class="promo-track-section" id="promo" aria-labelledby="promo-track-title">
  <div class="container">
    <div class="section-header" data-reveal>
      <div>
        <span class="eyebrow">Dari Bar Kami</span>
        <h2 class="section-title" id="promo-track-title">Promo &amp; Lacak Pesanan</h2>
      </div>
      <p class="section-subtitle" style="margin-top: 0;">Satu tempat untuk melihat penawaran terbaru dan memantau pesananmu dari bar kami sampai di tanganmu.</p>
    </div>

    <div class="promo-track-grid">
      <article class="promo-card" data-reveal>
        <div class="promo-card-top">
          <span class="eyebrow">Promo Spesial</span>
          <?php if ($bestPromo): ?>
            <span class="promo-expiry">Berlaku s/d <?= e(format_date_short($bestPromo['berlaku_sampai'] ?? null)) ?></span>
          <?php endif; ?>
        </div>

        <?php if ($bestPromo): ?>
          <h3 class="promo-card-title"><?= e($bestPromo['judul']) ?></h3>
          <p class="promo-card-desc"><?= e($bestPromo['deskripsi'] ?? '') ?></p>
          <div class="promo-card-bottom">
            <span class="promo-ticket">
              <span>Kode</span>
              <strong><?= e($bestPromo['kode']) ?></strong>
            </span>
            <button type="button" class="btn btn-sm btn-pill" data-copy-text="<?= e($bestPromo['kode']) ?>" data-copy-label="Kode promo <?= e($bestPromo['kode']) ?> tersalin!">Salin Kode</button>
            <a class="btn btn-primary btn-sm btn-pill" href="<?= e(url('pages/catalog.php')) ?>">Pakai di Checkout →</a>
          </div>
        <?php else: ?>
          <h3 class="promo-card-title">Promo Baru Segera Hadir</h3>
          <p class="promo-card-desc">Pantau terus halaman ini atau berlangganan newsletter kami untuk kabar promo berikutnya.</p>
          <div class="promo-card-bottom">
            <a class="btn btn-primary btn-sm btn-pill" href="<?= e(url('pages/promo.php')) ?>">Lihat Semua Promo →</a>
          </div>
        <?php endif; ?>
      </article>

      <article class="track-card" id="lacak" data-reveal data-track-wrap>
        <span class="eyebrow">Order Tracking</span>
        <h3 class="track-card-title">Lacak Pesananmu</h3>
        <p class="track-card-desc">Masukkan kode pesanan yang kamu terima setelah checkout, contoh: <strong>ZEN-20261215-AE79BE</strong>.</p>

        <form class="track-form" method="get" action="<?= e(url('pages/track.php')) ?>" data-track-form>
          <label class="sr-only" for="home-track-code">Kode pesanan</label>
          <input
            class="form-control"
            id="home-track-code"
            name="kode"
            type="text"
            placeholder="ZEN-XXXXXXXX-XXXXXX"
            autocomplete="off"
            spellcheck="false"
            maxlength="40"
            required
          >
          <button type="submit" class="btn btn-black btn-pill">Lacak</button>
        </form>

        <div class="track-result" data-track-result aria-live="polite">
          <p class="track-empty">Status pesanan akan muncul di sini — tanpa perlu login.</p>
        </div>
      </article>
    </div>
  </div>
</section>

<!-- ============================================================
     PRODUCT SHOWCASE
     ============================================================ -->
<section class="showcase-section" id="showcase" aria-labelledby="showcase-title" data-filter-scope data-initial-filter="all">
  <div class="container">
    <div class="showcase-head" data-reveal>
      <div>
        <span class="eyebrow">Our Menu</span>
        <h2 class="showcase-title" id="showcase-title">
          Find Your <span class="outline-word">Favorite</span> <span class="accent-word">Brew.</span>
        </h2>
        <p class="showcase-sub">Dari kopi klasik hingga signature kami, semua dibuat dengan cinta.</p>
      </div>
      <span class="showcase-head-note"><?= $menuCount ?> Racikan Pilihan</span>
    </div>

    <div class="showcase-toolbar" data-reveal>
      <div class="filter-tabs" role="group" aria-label="Filter kategori menu">
        <?php foreach ($filterTabs as $slug => $label): ?>
          <button
            type="button"
            class="filter-tab <?= $slug === 'all' ? 'is-active' : '' ?>"
            data-filter="<?= e($slug) ?>"
            aria-pressed="<?= $slug === 'all' ? 'true' : 'false' ?>"
          ><?= e($label) ?></button>
        <?php endforeach; ?>
      </div>

      <form class="showcase-search" role="search" onsubmit="return false;">
        <label class="sr-only" for="showcase-search-input">Cari di menu andalan</label>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
        <input
          class="form-control"
          id="showcase-search-input"
          type="search"
          placeholder="Cari menu, mis. latte…"
          autocomplete="off"
          data-showcase-search
        >
      </form>
    </div>

    <p class="showcase-count" data-showcase-count aria-live="polite"><?= $menuCount ?> menu ditemukan</p>

    <div class="showcase-grid-wrap" data-showcase-wrap>
      <div class="catalog-grid" data-showcase-grid>
        <?php foreach ($menuProducts as $idx => $item): ?>
          <?= render_product_card($item, ['order' => $idx + 1, 'eager' => $idx < 3]) ?>
        <?php endforeach; ?>
      </div>

      <div class="showcase-empty" data-showcase-empty hidden>
        <h3>Belum Ketemu</h3>
        <p>Coba kata kunci lain atau pilih kategori yang berbeda. Atau lihat seluruh menu di halaman katalog.</p>
        <a class="btn btn-primary btn-pill btn-sm" href="<?= e(url('pages/catalog.php')) ?>">Buka Katalog Lengkap</a>
      </div>
    </div>

    <div class="showcase-more">
      <a class="btn btn-black btn-pill" href="<?= e(url('pages/catalog.php')) ?>">Lihat Semua Menu <span aria-hidden="true">→</span></a>
    </div>
  </div>
</section>

<!-- ============================================================
     ABOUT — MORE THAN JUST COFFEE
     ============================================================ -->
<section class="about-band" id="about" aria-labelledby="about-title">
  <div class="container about-grid">
    <div class="about-media" data-reveal>
      <figure class="about-photo-main">
        <img
          src="<?= e(url('assets/uploads/zen_v60_pourover.jpg')) ?>"
          alt="Barista menuang V60 Pour Over di bar ZEN COFFEE"
          width="800"
          height="600"
          loading="lazy"
          decoding="async"
        >
      </figure>
      <figure class="about-photo-sub">
        <img
          src="<?= e(url('assets/uploads/zen_cold_brew_yuzu.jpg')) ?>"
          alt="Cold Brew Tonic Yuzu segar khas ZEN COFFEE"
          width="600"
          height="450"
          loading="lazy"
          decoding="async"
        >
      </figure>
      <div class="about-badge" aria-hidden="true">
        <span>Est. <?= e(APP_EST) ?><br><strong>ZEN</strong><br>Samarinda</span>
      </div>
    </div>

    <div class="about-copy" data-reveal>
      <span class="eyebrow">More Than Just Coffee</span>
      <h2 class="about-title" id="about-title">More Than <em>Just Coffee.</em></h2>
      <p>
        ZEN COFFEE lahir dari keyakinan sederhana: secangkir kopi yang baik mampu mengubah ritme hari. Kami menggabungkan <strong>standar ekstraksi modern</strong> dengan kehangatan bar klasik — tempat siapa pun bisa berhenti sejenak, menyeruput, dan kembali dengan pikiran yang lebih jernih.
      </p>
      <p>
        Setiap cangkir diracik sesuai pesananmu: pilihan susu oat, takaran gula, tingkat es, hingga topping. Tidak ada racikan yang sama untuk dua orang — karena momenmu juga unik.
      </p>

      <div class="about-facts">
        <div class="about-fact">
          <strong>100%</strong>
          <span>Biji Pilihan</span>
        </div>
        <div class="about-fact">
          <strong><?= $menuCount ?>+</strong>
          <span>Menu &amp; Musiman</span>
        </div>
        <div class="about-fact">
          <strong>07–22</strong>
          <span>Buka Tiap Hari</span>
        </div>
      </div>

      <div class="action-row">
        <a class="btn btn-primary btn-pill" href="<?= e(url('pages/story.php')) ?>">Baca Kisah Kami</a>
        <a class="btn btn-ghost-light btn-pill" href="<?= e(url('pages/location.php')) ?>">Kunjungi Coffee Bar</a>
      </div>
    </div>
  </div>
</section>

<!-- ============================================================
     WHY CHOOSE US
     ============================================================ -->
<section class="why-section" id="why" aria-labelledby="why-title">
  <div class="container why-inner">
    <div class="why-head" data-reveal>
      <div>
        <span class="eyebrow" style="color: var(--ink);">Why Choose Us</span>
        <h2 class="why-title" id="why-title">Kenapa ZEN COFFEE?</h2>
      </div>
      <p class="why-head-note">Empat alasan kenapa ribuan tamu kembali lagi ke bar kami — dan kenapa kamu juga akan jatuh cinta pada tegukan pertama.</p>
    </div>

    <div class="why-grid">
      <article class="why-item" data-reveal>
        <div class="why-item-top">
          <span class="why-icon" aria-hidden="true">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><ellipse cx="12" cy="12" rx="6" ry="9" transform="rotate(25 12 12)"></ellipse><path d="M9.5 6c1.5 3.5 1.5 8.5 0 12"></path></svg>
          </span>
          <span class="why-num">01</span>
        </div>
        <h3>Biji Kopi Berkualitas</h3>
        <p>Biji pilihan dari dataran tinggi Nusantara, disangrai dalam batch kecil dan digiling segar setiap pesanan.</p>
      </article>

      <article class="why-item" data-reveal>
        <div class="why-item-top">
          <span class="why-icon" aria-hidden="true">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 9h12v6a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5V9z"></path><path d="M16 10h2.2a2.2 2.2 0 0 1 0 4.4H16"></path><path d="M8 4v2M12 4v2"></path></svg>
          </span>
          <span class="why-num">02</span>
        </div>
        <h3>Racikan Profesional</h3>
        <p>Barista kami terlatih menyeimbangkan rasa, suhu, dan tekstur — dari espresso klasik sampai signature latte.</p>
      </article>

      <article class="why-item" data-reveal>
        <div class="why-item-top">
          <span class="why-icon" aria-hidden="true">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6l7-3z"></path><polyline points="9 12 11.2 14.2 15.2 10"></polyline></svg>
          </span>
          <span class="why-num">03</span>
        </div>
        <h3>Transaksi Aman</h3>
        <p>Checkout terlindungi, kode promo tervalidasi, dan pembayaran QRIS maupun transfer bank diproses rapi.</p>
      </article>

      <article class="why-item" data-reveal>
        <div class="why-item-top">
          <span class="why-icon" aria-hidden="true">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"></circle><polyline points="12 7 12 12 15.5 14"></polyline></svg>
          </span>
          <span class="why-num">04</span>
        </div>
        <h3>Pelayanan Terbaik</h3>
        <p>Dine In, Take Away, atau Delivery — pesananmu dilacak transparan dan disiapkan dengan sepenuh hati.</p>
      </article>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

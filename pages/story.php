<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'About — More Than Just Coffee';
$activeNav = 'story';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-hero">
  <div class="container page-hero-inner">
    <nav aria-label="Breadcrumb">
      <ol class="breadcrumb">
        <li><a href="<?= e(url('index.php')) ?>">Home</a></li>
        <li aria-current="page">About</li>
      </ol>
    </nav>
    <span class="eyebrow">Our Story</span>
    <h1>More Than <span class="accent">Just Coffee.</span></h1>
    <p>ZEN COFFEE dibangun di atas keyakinan sederhana: secangkir kopi yang diracik jujur dapat mengubah ritme hari seseorang menjadi lebih fokus, hangat, dan menyenangkan.</p>
    <span class="page-hero-script">Brew your own moment.</span>
  </div>
</section>

<section class="page-section">
  <div class="container">
    <div class="detail-grid" style="align-items: center;">
      <figure class="story-photo-frame" data-reveal>
        <img
          src="<?= e(url('assets/uploads/zen_hero_coffee.jpg')) ?>"
          alt="Iced Latte khas ZEN COFFEE di bar kayu"
          width="800"
          height="600"
          loading="lazy"
          decoding="async"
        >
      </figure>

      <div class="about-copy" style="color: var(--ink);" data-reveal>
        <span class="eyebrow">Dari Bar Kami</span>
        <h2 class="section-title" style="color: var(--ink); margin-bottom: 1rem;">Ruang Seduh untuk Mood yang Lebih Baik.</h2>
        <p style="color: var(--muted); margin-bottom: 0.9rem;">
          Berawal dari kecintaan pada kopi Nusantara dan suasana coffee house klasik, kami membangun bar kecil di Samarinda dengan satu tujuan: menyajikan minuman yang jujur, konsisten, dan bisa dinikmati siapa saja.
        </p>
        <p style="color: var(--muted); margin-bottom: 0.9rem;">
          Kami percaya kopi bukan sekadar kafein. Ia adalah jeda — momen untuk menarik napas, menyusun pikiran, atau berbagi cerita bersama orang lain. Karena itu setiap detail di bar kami dirancang agar terasa hangat dan personal.
        </p>
        <div class="about-facts" style="border-top-color: rgba(23, 21, 19, 0.16);">
          <div class="about-fact"><strong style="color: var(--brown);"><?= e(APP_EST) ?></strong><span style="color: var(--muted);">Berdiri Sejak</span></div>
          <div class="about-fact"><strong style="color: var(--brown);">8+</strong><span style="color: var(--muted);">Racikan Andalan</span></div>
          <div class="about-fact"><strong style="color: var(--brown);">07–22</strong><span style="color: var(--muted);">Buka Tiap Hari</span></div>
        </div>
        <div class="action-row">
          <a class="btn btn-primary btn-pill" href="<?= e(url('pages/catalog.php')) ?>">Explore Menu</a>
          <a class="btn btn-pill" href="<?= e(url('pages/location.php')) ?>">Kunjungi Coffee Bar</a>
        </div>
      </div>
    </div>

    <div class="story-values-grid" style="margin-top: clamp(2.5rem, 5vw, 4rem);">
      <article class="panel-box" data-reveal>
        <span class="badge badge-yellow" style="align-self: flex-start; margin-bottom: 0.4rem;">01 / Sourcing</span>
        <h2>Biji Sangrai Mingguan</h2>
        <p>Kami bekerja sama dengan roastery independen untuk menyangrai biji Gayo, Toraja, dan Malabar setiap pekan agar rasa karamel dan buahnya selalu hidup.</p>
      </article>

      <article class="panel-box" data-reveal>
        <span class="badge badge-offwhite" style="align-self: flex-start; margin-bottom: 0.4rem;">02 / Craft Bar</span>
        <h2>Kustomisasi Sesuai Selera</h2>
        <p>Setiap pelanggan berhak menentukan ukuran gelas, tingkat manis, kadar es, serta topping tambahan yang menyatu sempurna dengan mood hari itu.</p>
      </article>

      <article class="panel-box" data-reveal>
        <span class="badge badge-black" style="align-self: flex-start; margin-bottom: 0.4rem;">03 / Hospitality</span>
        <h2>Suasana Modern Retro</h2>
        <p>Terinspirasi coffee house klasik dengan efisiensi pemesanan digital modern — pesan dari meja, ambil di bar, atau antar ke ruang kerja Anda.</p>
      </article>
    </div>

    <div class="cta-band" style="margin-top: clamp(2.5rem, 5vw, 4rem);" data-reveal>
      <div>
        <h2>Siap Menemukan Racikan Favoritmu?</h2>
        <p>Dari Oat Flat White hingga V60 Pour Over — pilih, kustomisasi, dan biarkan barista kami meraciknya segar untukmu.</p>
      </div>
      <div class="action-row">
        <a class="btn btn-primary btn-pill" href="<?= e(url('pages/catalog.php')) ?>">Lihat Menu Lengkap →</a>
        <a class="btn btn-ghost-light btn-pill" href="<?= e(url('index.php#showcase')) ?>">Menu Andalan</a>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

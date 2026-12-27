<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$settings = get_store_settings();
$pageTitle = 'Contact — Kunjungi Coffee Bar';
$activeNav = 'location';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-hero">
  <div class="container page-hero-inner">
    <nav aria-label="Breadcrumb">
      <ol class="breadcrumb">
        <li><a href="<?= e(url('index.php')) ?>">Home</a></li>
        <li aria-current="page">Contact</li>
      </ol>
    </nav>
    <span class="eyebrow">Visit Us</span>
    <h1>Temukan Ruang Seduh <span class="accent">ZEN COFFEE.</span></h1>
    <p>Nikmati espresso bar, meja kerja tenang, dan koleksi menu dingin favorit langsung di flagship store kami di Samarinda.</p>
    <span class="page-hero-script">We saved you a seat.</span>
  </div>
</section>

<section class="page-section">
  <div class="container detail-grid">
    <div class="panel-box" data-reveal>
      <span class="badge badge-yellow" style="margin-bottom: 0.75rem;">Flagship Store</span>
      <h2 class="location-card-title">ZEN COFFEE — Samarinda</h2>

      <div class="summary-list">
        <div>
          <small style="color: var(--muted); display: block; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; font-size: 0.68rem;">Alamat Lengkap</small>
          <strong><?= e($settings['store_address']) ?></strong>
        </div>
        <div>
          <small style="color: var(--muted); display: block; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; font-size: 0.68rem;">Jam Operasional</small>
          <strong><?= e($settings['store_hours']) ?></strong>
        </div>
        <div>
          <small style="color: var(--muted); display: block; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; font-size: 0.68rem;">Telepon / WhatsApp Bar</small>
          <strong class="tabular-nums"><?= e($settings['store_phone']) ?></strong>
        </div>
        <div>
          <small style="color: var(--muted); display: block; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; font-size: 0.68rem;">Email</small>
          <strong><a href="mailto:<?= e($settings['store_email']) ?>" style="text-decoration: underline; text-underline-offset: 3px;"><?= e($settings['store_email']) ?></a></strong>
        </div>
      </div>

      <div class="action-row" style="margin-top: 1.25rem;">
        <a class="btn btn-primary btn-pill" href="<?= e(url('pages/catalog.php')) ?>">Pesan Dine In / Take Away</a>
        <a class="btn btn-pill" href="<?= e($settings['instagram_url']) ?>" target="_blank" rel="noopener">Instagram ↗</a>
        <a class="btn btn-pill" href="<?= e($settings['tiktok_url']) ?>" target="_blank" rel="noopener">TikTok ↗</a>
      </div>

      <p class="form-help" style="margin-top: 1rem;">
        Layanan Dine In, Take Away, dan Delivery tersedia setiap hari. Lacak pesananmu kapan saja di <a href="<?= e(url('pages/track.php')) ?>" style="text-decoration: underline;">halaman Lacak Pesanan</a>.
      </p>
    </div>

    <figure class="story-photo-frame" data-reveal>
      <img
        src="<?= e(url('assets/uploads/zen_hero_coffee.jpg')) ?>"
        alt="Suasana bar kopi ZEN COFFEE Samarinda"
        width="800"
        height="600"
        loading="lazy"
        decoding="async"
      >
    </figure>
  </div>

  <div class="container">
    <div class="promo-how" style="margin-top: clamp(2rem, 4vw, 3rem);">
      <div class="promo-how-step" data-reveal>
        <span>01</span>
        <strong>Dine In</strong>
        <p>Nikmati racikan langsung di bar kami. Pesan dari meja atau langsung di kasir, lalu duduk santai.</p>
      </div>
      <div class="promo-how-step" data-reveal>
        <span>02</span>
        <strong>Take Away</strong>
        <p>Pesan lebih dulu lewat website, pilih Take Away saat checkout, dan ambil pesananmu tanpa menunggu lama.</p>
      </div>
      <div class="promo-how-step" data-reveal>
        <span>03</span>
        <strong>Delivery</strong>
        <p>Kami antar ke alamatmu di area Samarinda. Ongkos kirim transparan dan dihitung otomatis saat checkout.</p>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
declare(strict_types=1);

$settings = get_store_settings();
?>
  </main>

  <footer class="site-footer" id="kontak">
    <div class="container">
      <section class="newsletter-band" aria-labelledby="newsletter-title">
        <div class="newsletter-copy">
          <span class="eyebrow eyebrow-light">Stay in the Loop</span>
          <h2 id="newsletter-title">FRESH BREWS, <span class="text-yellow">PROMOS</span> &amp; STORIES.</h2>
          <p>Dapatkan kabar menu musiman, promo bar, dan cerita dari balik bar ZEN COFFEE langsung di inbox-mu.</p>
        </div>
        <form class="newsletter-form" data-newsletter-form novalidate>
          <label class="sr-only" for="newsletter-email">Alamat email untuk newsletter</label>
          <div class="newsletter-field">
            <input
              class="form-control"
              id="newsletter-email"
              name="email"
              type="email"
              placeholder="nama@email.com"
              autocomplete="email"
              required
              data-newsletter-email
            >
            <button type="submit" class="btn btn-primary btn-pill">
              <span data-newsletter-btn-text>Langganan</span>
              <span aria-hidden="true">→</span>
            </button>
          </div>
          <p class="newsletter-msg" data-newsletter-msg role="status" aria-live="polite"></p>
          <p class="newsletter-fine">Tanpa spam. Bisa berhenti berlangganan kapan saja.</p>
        </form>
      </section>

      <div class="footer-grid">
        <div class="footer-brand-col">
          <a class="wordmark wordmark-light" href="<?= e(url('index.php')) ?>" translate="no">
            <span class="wordmark-mark" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                <path d="M4 8h12v7a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5V8z"></path>
                <path d="M16 10h2.5a2.5 2.5 0 0 1 0 5H16"></path>
              </svg>
            </span>
            <span class="wordmark-stack">
              <span class="wordmark-top">ZEN</span>
              <span class="wordmark-bottom">COFFEE <em>EST. <?= e(APP_EST) ?></em></span>
            </span>
          </a>
          <p class="footer-tagline"><?= e(APP_TAGLINE) ?></p>
          <p class="footer-blurb"><?= e(APP_STATEMENT) ?></p>
          <p class="footer-hand">Brew your own moment.</p>
        </div>

        <div>
          <h3 class="footer-heading">Explore</h3>
          <ul class="footer-links">
            <li><a href="<?= e(url('index.php')) ?>">Home</a></li>
            <li><a href="<?= e(url('pages/catalog.php')) ?>">Menu</a></li>
            <li><a href="<?= e(url('pages/story.php')) ?>">About</a></li>
            <li><a href="<?= e(url('pages/promo.php')) ?>">Promo</a></li>
            <li><a href="<?= e(url('pages/blog.php')) ?>">Blog</a></li>
            <li><a href="<?= e(url('pages/location.php')) ?>">Contact</a></li>
          </ul>
        </div>

        <div>
          <h3 class="footer-heading">Visit the Bar</h3>
          <ul class="footer-contact">
            <li>
              <span class="footer-contact-label">Address</span>
              <span><?= e($settings['store_address']) ?></span>
            </li>
            <li>
              <span class="footer-contact-label">Open Hours</span>
              <span><?= e($settings['store_hours']) ?></span>
            </li>
            <li>
              <span class="footer-contact-label">Phone / WA</span>
              <a class="tabular-nums" href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string) $settings['store_phone'])) ?>"><?= e($settings['store_phone']) ?></a>
            </li>
            <li>
              <span class="footer-contact-label">Email</span>
              <a href="mailto:<?= e($settings['store_email']) ?>"><?= e($settings['store_email']) ?></a>
            </li>
          </ul>
        </div>

        <div>
          <h3 class="footer-heading">Follow &amp; Order</h3>
          <ul class="footer-links">
            <li><a href="<?= e($settings['instagram_url']) ?>" target="_blank" rel="noopener">Instagram ↗</a></li>
            <li><a href="<?= e($settings['tiktok_url']) ?>" target="_blank" rel="noopener">TikTok ↗</a></li>
            <li><a href="<?= e(url('pages/track.php')) ?>">Lacak Pesanan</a></li>
            <?php if (!is_logged_in()): ?>
              <li><a href="<?= e(url('auth/login.php')) ?>">Login Pelanggan</a></li>
              <li><a href="<?= e(url('auth/register.php')) ?>">Daftar Akun</a></li>
            <?php elseif (is_admin()): ?>
              <li><a href="<?= e(url('admin/index.php')) ?>">Dashboard Admin</a></li>
            <?php else: ?>
              <li><a href="<?= e(url('customer/orders.php')) ?>">Pesanan Saya</a></li>
              <li><a href="<?= e(url('customer/cart.php')) ?>">Keranjang</a></li>
            <?php endif; ?>
          </ul>
        </div>
      </div>

      <div class="footer-bottom">
        <span>&copy; <?= date('Y') ?> ZEN COFFEE — <?= e(APP_TAGLINE) ?></span>
        <span>Modern Retro Coffee House · Samarinda</span>
      </div>
    </div>
  </footer>

  <script src="<?= e(asset_url('assets/js/app.js')) ?>" defer></script>
</body>
</html>

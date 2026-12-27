<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? APP_NAME;
$activeNav = $activeNav ?? '';
$user = current_user();
$flashes = get_flashes();
$totalCart = cart_count();
$settings = get_store_settings();
$bodyClass = $bodyClass ?? '';
$cartInitial = cart_detailed();

$navItems = [
    ['key' => 'home',    'label' => 'Home',    'href' => 'index.php'],
    ['key' => 'catalog', 'label' => 'Menu',    'href' => 'pages/catalog.php'],
    ['key' => 'story',   'label' => 'About',   'href' => 'pages/story.php'],
    ['key' => 'promo',   'label' => 'Promo',   'href' => 'pages/promo.php'],
    ['key' => 'blog',    'label' => 'Blog',    'href' => 'pages/blog.php'],
    ['key' => 'location','label' => 'Contact', 'href' => 'pages/location.php'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#171513">
  <meta name="description" content="ZEN COFFEE — Good Coffee. Good Mood. Kopi pilihan Nusantara, racikan barista teliti, dan ruang hangat bernuansa retro industrial di Samarinda.">
  <title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Caveat:wght@500;700&family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,700;1,9..40,400&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
  <script>
    window.ZEN_CONFIG = <?= json_encode([
        'baseUrl' => rtrim(url(''), '/'),
        'csrfToken' => csrf_token(),
        'isLoggedIn' => is_logged_in(),
        'isCustomer' => is_customer(),
        'isAdmin' => is_admin(),
        'cartCount' => $totalCart,
        'urls' => [
            'cartApi' => url('api/cart.php'),
            'searchApi' => url('api/search.php'),
            'promoApi' => url('api/promo.php'),
            'newsletterApi' => url('api/newsletter.php'),
            'trackApi' => url('api/track.php'),
            'catalog' => url('pages/catalog.php'),
            'cart' => url('customer/cart.php'),
            'checkout' => url('customer/checkout.php'),
            'login' => url('auth/login.php'),
            'track' => url('pages/track.php'),
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  </script>
</head>
<body class="<?= e(trim('site-body ' . $bodyClass)) ?>">
  <div class="zen-route-bar" id="zen-route-bar" aria-hidden="true"></div>

  <div class="zen-preloader" id="zen-preloader" aria-hidden="true">
    <div class="zen-loader-emblem">
      <svg class="zen-loader-ring" viewBox="0 0 100 100" fill="currentColor">
        <polygon points="50,2 58,24 80,12 70,34 94,42 74,56 90,76 66,72 62,96 46,78 24,90 30,66 6,62 24,46 10,26 34,30"/>
      </svg>
      <svg class="zen-loader-cup" width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M4 10h12v5.5a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5V10z"></path>
        <path d="M16 11h2.2a2.2 2.2 0 0 1 0 4.4H16"></path>
        <path class="zen-steam-1" d="M7 6.5c0-1.2 1-1.6 1-2.8"></path>
        <path class="zen-steam-2" d="M10.5 6.5c0-1.2 1-1.6 1-2.8"></path>
        <path class="zen-steam-3" d="M14 6.5c0-1.2 1-1.6 1-2.8"></path>
      </svg>
    </div>
    <div class="zen-loader-title" translate="no">ZEN COFFEE</div>
    <div class="zen-loader-sub">Brewing Your Mood…</div>
    <div class="zen-loader-track"><div class="zen-loader-fill"></div></div>
  </div>

  <div class="zen-toast" id="zen-toast" role="status" aria-live="polite">
    <span class="zen-toast-dot" aria-hidden="true"></span>
    <span data-toast-text></span>
  </div>

  <a class="skip-link" href="#main-content">Langsung ke konten utama</a>

  <header class="site-header" data-site-header>
    <div class="container navbar">
      <a class="wordmark" href="<?= e(url('index.php')) ?>" translate="no" aria-label="ZEN COFFEE — Beranda">
        <span class="wordmark-mark" aria-hidden="true">
          <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
            <path d="M4 9h12v6a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5V9z"></path>
            <path d="M16 10h2.2a2.2 2.2 0 0 1 0 4.4H16"></path>
            <path d="M8 3.5v2M12 3.5v2"></path>
          </svg>
        </span>
        <span class="wordmark-stack">
          <span class="wordmark-top">ZEN</span>
          <span class="wordmark-bottom">COFFEE <em>EST. <?= e(APP_EST) ?></em></span>
        </span>
      </a>

      <button
        type="button"
        class="nav-toggle"
        data-nav-toggle
        aria-expanded="false"
        aria-controls="store-nav"
        aria-label="Buka menu navigasi"
      >
        <span class="nav-toggle-bars" aria-hidden="true"><i></i><i></i><i></i></span>
      </button>

      <div class="nav-collapse" id="store-nav" data-nav-collapse>
        <nav class="nav-menu" aria-label="Navigasi utama">
          <?php foreach ($navItems as $item): ?>
            <a
              class="nav-link <?= $activeNav === $item['key'] ? 'is-active' : '' ?>"
              href="<?= e(url($item['href'])) ?>"
              <?= $activeNav === $item['key'] ? 'aria-current="page"' : '' ?>
            ><?= e($item['label']) ?></a>
          <?php endforeach; ?>
          <?php if (is_customer()): ?>
            <a class="nav-link nav-link-extra <?= $activeNav === 'orders' ? 'is-active' : '' ?>" href="<?= e(url('customer/orders.php')) ?>">Pesanan Saya</a>
          <?php endif; ?>
        </nav>

        <div class="nav-actions">
          <button
            type="button"
            class="nav-icon-btn"
            data-search-toggle
            aria-expanded="false"
            aria-controls="nav-search-drawer"
            aria-label="Cari menu"
          >
            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
              <circle cx="11" cy="11" r="7"></circle>
              <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
          </button>

          <?php if (!is_admin()): ?>
            <button
              type="button"
              class="nav-icon-btn nav-cart-btn"
              data-cart-open
              aria-controls="cart-drawer"
              aria-expanded="false"
              aria-label="Buka keranjang belanja"
            >
              <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                <path d="M6 6h15l-1.5 9h-12z"></path>
                <circle cx="9" cy="20" r="1.5"></circle>
                <circle cx="18" cy="20" r="1.5"></circle>
                <path d="M6 6L5 3H2"></path>
              </svg>
              <span class="nav-cart-count tabular-nums" data-cart-count><?= $totalCart ?></span>
            </button>
          <?php endif; ?>

          <?php if ($user === null): ?>
            <a class="btn btn-primary btn-pill btn-sm nav-login-btn" href="<?= e(url('auth/login.php')) ?>">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <circle cx="12" cy="8" r="4"></circle>
                <path d="M4 20c0-4 3.6-6 8-6s8 2 8 6"></path>
              </svg>
              <span>Login</span>
            </a>
          <?php elseif (is_admin()): ?>
            <a class="btn btn-primary btn-pill btn-sm" href="<?= e(url('admin/index.php')) ?>">Dashboard Admin</a>
            <form class="nav-inline-form" method="post" action="<?= e(url('auth/logout.php')) ?>">
              <?= csrf_field() ?>
              <button type="submit" class="btn btn-sm btn-pill">Logout</button>
            </form>
          <?php else: ?>
            <details class="account-menu">
              <summary class="account-trigger" aria-label="Menu akun <?= e($user['nama']) ?>">
                <span class="account-avatar" aria-hidden="true"><?= e(strtoupper(mb_substr($user['nama'], 0, 1))) ?></span>
                <span class="account-name"><?= e($user['nama']) ?></span>
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>
              </summary>
              <div class="account-dropdown">
                <span class="account-hello">Hai, <?= e($user['nama']) ?></span>
                <a href="<?= e(url('customer/orders.php')) ?>">Pesanan Saya</a>
                <a href="<?= e(url('customer/cart.php')) ?>">Keranjang Belanja</a>
                <form method="post" action="<?= e(url('auth/logout.php')) ?>">
                  <?= csrf_field() ?>
                  <button type="submit">Logout</button>
                </form>
              </div>
            </details>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="nav-search-drawer" id="nav-search-drawer" data-search-drawer>
      <div class="container">
        <div class="nav-search-inner">
          <form class="nav-search-form" method="get" action="<?= e(url('pages/catalog.php')) ?>" role="search">
            <label class="sr-only" for="quick-menu-search">Cari menu ZEN COFFEE</label>
            <span class="search-field-icon" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><circle cx="11" cy="11" r="7"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
            </span>
            <input
              class="form-control"
              id="quick-menu-search"
              name="q"
              type="search"
              placeholder="Cari espresso, oat latte, matcha, atau teh…"
              autocomplete="off"
              data-search-input
              aria-autocomplete="list"
              aria-controls="search-suggest"
            >
            <button type="submit" class="btn btn-primary btn-pill btn-sm">Cari</button>
          </form>
          <div class="search-suggest" id="search-suggest" data-search-suggest hidden></div>
        </div>
      </div>
    </div>
  </header>

  <?php if (!is_admin()): ?>
    <div class="drawer-overlay" data-cart-overlay hidden></div>
    <aside class="cart-drawer" id="cart-drawer" data-cart-drawer aria-label="Keranjang belanja" aria-hidden="true">
      <div class="cart-drawer-head">
        <div>
          <span class="eyebrow">Your Order</span>
          <h2 class="cart-drawer-title">Keranjang <span class="tabular-nums" data-cart-drawer-count>(<?= $totalCart ?>)</span></h2>
        </div>
        <button type="button" class="icon-close" data-cart-close aria-label="Tutup keranjang">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><line x1="5" y1="5" x2="19" y2="19"></line><line x1="19" y1="5" x2="5" y2="19"></line></svg>
        </button>
      </div>
      <div class="cart-drawer-body" data-cart-items>
        <?php if (empty($cartInitial['items'])): ?>
          <div class="cart-empty">
            <span class="cart-empty-icon" aria-hidden="true">
              <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M6 6h15l-1.5 9h-12z"></path><circle cx="9" cy="20" r="1.5"></circle><circle cx="18" cy="20" r="1.5"></circle><path d="M6 6L5 3H2"></path></svg>
            </span>
            <strong>Keranjang masih kosong.</strong>
            <p>Pilih racikan favoritmu dari menu ZEN COFFEE.</p>
            <a class="btn btn-primary btn-pill btn-sm" href="<?= e(url('pages/catalog.php')) ?>">Lihat Menu</a>
          </div>
        <?php else: ?>
          <?php foreach ($cartInitial['items'] as $ci): ?>
            <article class="drawer-item" data-cart-key="<?= e($ci['key']) ?>">
              <img src="<?= e($ci['gambar']) ?>" alt="<?= e($ci['nama']) ?>" width="64" height="64" loading="lazy">
              <div class="drawer-item-info">
                <a class="drawer-item-name" href="<?= e($ci['url']) ?>"><?= e($ci['nama']) ?></a>
                <?php if (!empty($ci['options']) || !empty($ci['toppings'])): ?>
                  <span class="drawer-item-meta"><?= e(implode(' · ', array_merge($ci['options'], $ci['toppings']))) ?></span>
                <?php endif; ?>
                <div class="drawer-item-row">
                  <div class="qty-stepper qty-stepper-sm" data-qty-stepper>
                    <button type="button" class="qty-stepper-btn" data-qty-dec aria-label="Kurangi jumlah">−</button>
                    <input class="qty-input tabular-nums" type="number" value="<?= (int) $ci['qty'] ?>" min="1" max="<?= max(1, (int) $ci['max_qty']) ?>" data-drawer-qty aria-label="Jumlah <?= e($ci['nama']) ?>">
                    <button type="button" class="qty-stepper-btn" data-qty-inc aria-label="Tambah jumlah">+</button>
                  </div>
                  <strong class="tabular-nums"><?= e($ci['subtotal_formatted']) ?></strong>
                </div>
              </div>
              <button type="button" class="drawer-item-remove" data-drawer-remove aria-label="Hapus <?= e($ci['nama']) ?> dari keranjang">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14H6L5 6"></path><path d="M10 11v6M14 11v6"></path></svg>
              </button>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
      <div class="cart-drawer-foot" data-cart-footer <?= empty($cartInitial['items']) ? 'hidden' : '' ?>>
        <div class="drawer-subtotal">
          <span>Subtotal</span>
          <strong class="tabular-nums" data-cart-subtotal><?= e($cartInitial['subtotal_formatted']) ?></strong>
        </div>
        <p class="drawer-note">Ongkos kirim dan kode promo dihitung saat checkout.</p>
        <a class="btn btn-primary btn-block btn-pill" href="<?= e(url('customer/cart.php')) ?>">Lihat Keranjang &amp; Checkout</a>
        <a class="btn btn-block btn-pill drawer-continue" href="<?= e(url('pages/catalog.php')) ?>">Tambah Menu Lain</a>
      </div>
    </aside>
  <?php endif; ?>

  <div class="quick-modal" data-quick-modal hidden role="dialog" aria-modal="true" aria-labelledby="quick-modal-title">
    <div class="quick-modal-backdrop" data-quick-close></div>
    <div class="quick-modal-card">
      <button type="button" class="icon-close quick-modal-close" data-quick-close aria-label="Tutup pratinjau menu">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><line x1="5" y1="5" x2="19" y2="19"></line><line x1="19" y1="5" x2="5" y2="19"></line></svg>
      </button>
      <div class="quick-modal-media"><img alt="" data-quick-image width="640" height="480"></div>
      <div class="quick-modal-body">
        <span class="eyebrow" data-quick-category></span>
        <h2 id="quick-modal-title" data-quick-name></h2>
        <p class="quick-modal-desc" data-quick-desc></p>
        <div class="quick-modal-row">
          <strong class="quick-modal-price tabular-nums" data-quick-price></strong>
          <span class="badge badge-yellow" data-quick-stock></span>
        </div>
        <div class="quick-modal-actions">
          <button type="button" class="btn btn-primary btn-pill" data-quick-add>+ Tambah ke Keranjang</button>
          <a class="btn btn-pill" data-quick-link href="#">Lihat Detail &amp; Kustomisasi</a>
        </div>
      </div>
    </div>
  </div>

  <main id="main-content">
    <?php if (!empty($flashes)): ?>
      <div class="container flash-stack" aria-live="polite">
        <?php foreach ($flashes as $flash): ?>
          <?php
          $typeClass = match ($flash['type']) {
              'success' => 'alert-success',
              'warning' => 'alert-warning',
              'error' => 'alert-error',
              default => '',
          };
          ?>
          <div class="alert <?= e($typeClass) ?>" role="status">
            <span><?= e($flash['message']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

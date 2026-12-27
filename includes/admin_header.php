<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_admin();

$adminTitle = $adminTitle ?? 'Dashboard';
$adminNav = $adminNav ?? 'dashboard';
$user = current_user();
$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#141413">
  <title><?= e($adminTitle) ?> — Admin <?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Caveat:wght@500;700&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/admin.css')) ?>">
</head>
<body class="admin-body">
  <div class="zen-route-bar" id="zen-route-bar" aria-hidden="true"></div>
  <div class="zen-toast" id="zen-toast" role="status" aria-live="polite">
    <span class="zen-toast-dot" aria-hidden="true"></span>
    <span data-toast-text></span>
  </div>
  <a class="skip-link" href="#admin-main-content">Langsung ke konten admin</a>

  <div class="admin-shell">
    <aside class="admin-sidebar" id="admin-sidebar" data-admin-sidebar aria-label="Navigasi Admin ZEN COFFEE">
      <div class="admin-brand">
        <a class="wordmark" href="<?= e(url('admin/index.php')) ?>" translate="no">
          <span class="wordmark-mark" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
              <path d="M4 9h12v6a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5V9z"></path>
              <path d="M16 10h2.2a2.2 2.2 0 0 1 0 4.4H16"></path>
              <path d="M8 3.5v2M12 3.5v2"></path>
            </svg>
          </span>
          <span>ZEN COFFEE</span>
        </a>
        <span class="admin-role-tag">Bar &amp; Roastery Admin</span>
      </div>

      <nav class="admin-nav">
        <a class="admin-nav-link <?= $adminNav === 'dashboard' ? 'is-active' : '' ?>" href="<?= e(url('admin/index.php')) ?>">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
          <span>Dashboard</span>
        </a>
        <a class="admin-nav-link <?= $adminNav === 'products' ? 'is-active' : '' ?>" href="<?= e(url('admin/products.php')) ?>">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 9h12v6a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5V9z"/><path d="M16 10h2.2a2.2 2.2 0 0 1 0 4.4H16"/></svg>
          <span>Kelola Menu</span>
        </a>
        <a class="admin-nav-link <?= $adminNav === 'categories' ? 'is-active' : '' ?>" href="<?= e(url('admin/categories.php')) ?>">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h10"/></svg>
          <span>Kategori</span>
        </a>
        <a class="admin-nav-link <?= $adminNav === 'variants' ? 'is-active' : '' ?>" href="<?= e(url('admin/variants.php')) ?>">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="4" y1="6" x2="20" y2="6"/><circle cx="9" cy="6" r="2"/><line x1="4" y1="12" x2="20" y2="12"/><circle cx="15" cy="12" r="2"/><line x1="4" y1="18" x2="20" y2="18"/><circle cx="11" cy="18" r="2"/></svg>
          <span>Variasi Produk</span>
        </a>
        <a class="admin-nav-link <?= $adminNav === 'toppings' ? 'is-active' : '' ?>" href="<?= e(url('admin/toppings.php')) ?>">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
          <span>Topping</span>
        </a>
        <a class="admin-nav-link <?= $adminNav === 'orders' ? 'is-active' : '' ?>" href="<?= e(url('admin/orders.php')) ?>">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 7h12l1 13H5L6 7z"/><path d="M9 7V5a3 3 0 0 1 6 0v2"/></svg>
          <span>Pesanan</span>
        </a>
        <a class="admin-nav-link <?= $adminNav === 'payments' ? 'is-active' : '' ?>" href="<?= e(url('admin/payments.php')) ?>">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
          <span>Pembayaran</span>
        </a>
        <a class="admin-nav-link <?= $adminNav === 'customers' ? 'is-active' : '' ?>" href="<?= e(url('admin/customers.php')) ?>">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-6 8-6s8 2 8 6"/></svg>
          <span>Pelanggan</span>
        </a>
        <a class="admin-nav-link <?= $adminNav === 'reports' ? 'is-active' : '' ?>" href="<?= e(url('admin/reports.php')) ?>">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
          <span>Laporan Penjualan</span>
        </a>
        <a class="admin-nav-link <?= $adminNav === 'settings' ? 'is-active' : '' ?>" href="<?= e(url('admin/settings.php')) ?>">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
          <span>Pengaturan</span>
        </a>
      </nav>

      <div class="admin-sidebar-footer">
        <span style="font-size: 0.82rem; color: #C5C0B6;">Barista Admin: <strong style="color: #FFFFFF;"><?= e($user['nama'] ?? 'Admin') ?></strong></span>
        <a class="btn btn-secondary btn-sm btn-block" href="<?= e(url('index.php')) ?>">Lihat Storefront</a>
        <form method="post" action="<?= e(url('auth/logout.php')) ?>">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-primary btn-sm btn-block">Logout</button>
        </form>
      </div>
    </aside>

    <div class="admin-main">
      <header class="admin-topbar">
        <div style="display: flex; align-items: center; gap: 0.85rem;">
          <button
            type="button"
            class="admin-mobile-toggle"
            data-admin-toggle
            aria-expanded="false"
            aria-controls="admin-sidebar"
            aria-label="Buka menu panel admin"
          >
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" aria-hidden="true">
              <line x1="3" y1="6" x2="21" y2="6"></line>
              <line x1="3" y1="12" x2="21" y2="12"></line>
              <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
          </button>
          <h1 class="admin-topbar-title"><?= e($adminTitle) ?></h1>
        </div>

        <div class="action-row">
          <a class="btn btn-primary btn-pill btn-sm" href="<?= e(url('admin/product_form.php')) ?>">+ Tambah Menu</a>
        </div>
      </header>

      <main class="admin-content" id="admin-main-content">
        <?php if (!empty($flashes)): ?>
          <div class="flash-stack" style="margin-block: 0;" aria-live="polite">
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

<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$allProducts = get_home_menu_products();

$search = trim((string) ($_GET['q'] ?? ''));
$rawKat = trim((string) ($_GET['kategori'] ?? ''));
$sort = trim((string) ($_GET['sort'] ?? 'default'));

$allowedSorts = ['default', 'newest', 'price-asc', 'price-desc', 'bestseller'];
if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'default';
}

/**
 * Map a category query (label, slug, or legacy "Signature"/"Best Seller" names) to a filter token.
 */
$resolveFilter = static function (string $raw): string {
    $slug = slugify_label($raw);
    $map = [
        'coffee' => 'coffee',
        'kopi' => 'coffee',
        'non-coffee' => 'non-coffee',
        'non-coffee-' => 'non-coffee',
        'noncoffee' => 'non-coffee',
        'tea' => 'tea',
        'teh' => 'tea',
        'signature' => 'signature',
        'best-seller' => 'best-seller',
        'bestseller' => 'best-seller',
    ];
    return $map[$slug] ?? $slug;
};

$activeFilter = $rawKat !== '' ? $resolveFilter($rawKat) : 'all';
$filterTabs = [
    'all' => 'Semua',
    'coffee' => 'Coffee',
    'non-coffee' => 'Non-Coffee',
    'tea' => 'Tea',
    'signature' => 'Signature',
    'best-seller' => 'Best Seller',
];
if (!array_key_exists($activeFilter, $filterTabs)) {
    $activeFilter = 'all';
}

// Server-side match is rendered as a `hidden` attribute so no-JS/shared links still see filtered results;
// app.js re-evaluates every card on load for instant, reload-free filtering and sorting.
$tokenMatches = static function (array $item) use ($activeFilter): bool {
    if ($activeFilter === 'all') {
        return true;
    }
    return in_array($activeFilter, product_card_tokens($item), true);
};
$searchLower = mb_strtolower($search);
$queryMatches = static function (array $item) use ($searchLower): bool {
    if ($searchLower === '') {
        return true;
    }
    $hay = mb_strtolower(
        (string) $item['nama_produk'] . ' ' . (string) ($item['deskripsi'] ?? '') . ' ' . category_display_label((string) $item['nama_kategori'])
    );
    return str_contains($hay, $searchLower);
};
$isVisible = static fn(array $item): bool => $tokenMatches($item) && $queryMatches($item);
$initialCount = count(array_filter($allProducts, $isVisible));

$sortOptions = [
    'default' => 'Rekomendasi',
    'newest' => 'Terbaru',
    'price-asc' => 'Harga Terendah',
    'price-desc' => 'Harga Tertinggi',
    'bestseller' => 'Terlaris',
];

$pageTitle = 'Our Menu';
$activeNav = 'catalog';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-hero">
  <div class="container page-hero-inner">
    <nav aria-label="Breadcrumb">
      <ol class="breadcrumb">
        <li><a href="<?= e(url('index.php')) ?>">Home</a></li>
        <li aria-current="page">Menu</li>
      </ol>
    </nav>
    <span class="eyebrow">Our Menu</span>
    <h1>Our <span class="accent">Menu</span></h1>
    <p>Dari kopi klasik hingga signature kami, semua dibuat dengan cinta. Pilih racikan favoritmu, kustomisasi sesuai selera, dan biarkan barista kami mengantar momenmu.</p>
    <span class="page-hero-script">Find your favorite brew.</span>
  </div>
</section>

<section class="page-section" data-filter-scope data-initial-filter="<?= e($activeFilter) ?>">
  <div class="container">
    <div class="catalog-toolbar">
      <div class="catalog-toolbar-row">
        <div class="filter-tabs" role="group" aria-label="Filter kategori menu">
          <?php foreach ($filterTabs as $slug => $label): ?>
            <button
              type="button"
              class="filter-tab <?= $slug === $activeFilter ? 'is-active' : '' ?>"
              data-filter="<?= e($slug) ?>"
              aria-pressed="<?= $slug === $activeFilter ? 'true' : 'false' ?>"
            ><?= e($label) ?></button>
          <?php endforeach; ?>
        </div>

        <label class="catalog-sort">
          <span>Urutkan</span>
          <select class="form-control" data-sort-select aria-label="Urutkan menu">
            <?php foreach ($sortOptions as $value => $label): ?>
              <option value="<?= e($value) ?>" <?= $sort === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>

      <div class="catalog-toolbar-row">
        <form class="menu-search-inline" role="search" onsubmit="return false;" style="flex: 1 1 260px; max-width: 420px;">
          <label class="sr-only" for="catalog-search">Cari menu</label>
          <input
            class="form-control"
            id="catalog-search"
            type="search"
            value="<?= e($search) ?>"
            placeholder="Cari espresso, matcha, teh…"
            autocomplete="off"
            data-showcase-search
            style="flex: 1; width: auto;"
          >
        </form>
        <p class="showcase-count" style="margin: 0;" data-showcase-count aria-live="polite">
          <?= $initialCount ?> menu ditemukan
        </p>
      </div>
    </div>

    <div class="showcase-grid-wrap" data-showcase-wrap>
      <div class="catalog-grid" data-showcase-grid>
        <?php foreach ($allProducts as $idx => $item): ?>
          <?= render_product_card($item, ['order' => $idx + 1, 'eager' => $idx < 3, 'hidden' => !$isVisible($item)]) ?>
        <?php endforeach; ?>
      </div>

      <div class="showcase-empty" data-showcase-empty <?= $initialCount > 0 ? 'hidden' : '' ?>>
        <h3>Menu Tidak Ditemukan</h3>
        <p>Tidak ada menu yang cocok dengan pencarian atau kategori yang dipilih. Coba kata kunci lain atau lihat semua menu.</p>
        <a class="btn btn-primary btn-pill btn-sm" href="<?= e(url('pages/catalog.php')) ?>">Lihat Semua Menu</a>
      </div>
    </div>

    <noscript>
      <style>
        .filter-tabs, .catalog-sort, .menu-search-inline { display: none !important; }
      </style>
    </noscript>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

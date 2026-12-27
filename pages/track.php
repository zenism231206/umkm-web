<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$kode = strtoupper(trim((string) ($_GET['kode'] ?? '')));
$order = null;
$lookupError = '';

if ($kode !== '') {
    try {
        $order = track_order_by_code($kode);
    } catch (Throwable) {
        $order = null;
    }
    if ($order === null) {
        $lookupError = 'Kode pesanan tidak ditemukan. Periksa kembali kode dari konfirmasi pesanan Anda.';
    }
}

if (!function_exists('zen_track_result_html')) {
    function zen_track_result_html(array $order): string
    {
        $stage = (int) $order['stage'];
        $cancelled = (bool) $order['cancelled'];
        $steps = ['Diterima', 'Dibayar', 'Diracik', 'Siap'];

        $nodes = '';
        foreach ($steps as $i => $label) {
            $idx = $i + 1;
            $cls = '';
            if ($cancelled) {
                $cls = $idx === 1 ? 'is-cancelled' : '';
            } elseif ($stage >= 4) {
                $cls = 'is-done';
            } elseif ($idx <= $stage) {
                $cls = 'is-done';
            } elseif ($idx === $stage + 1) {
                $cls = 'is-current';
            }
            $dot = ($cancelled && $idx === 1) ? '×' : (string) $idx;
            $nodes .= '<div class="timeline-node ' . $cls . '"><span class="timeline-dot">' . e($dot) . '</span><strong>' . e($label) . '</strong></div>';
        }

        $items = '';
        foreach (($order['items'] ?? []) as $it) {
            $meta = implode(' · ', array_filter(array_merge($it['options'] ?? [], $it['toppings'] ?? [])));
            $items .= '<div class="track-item">'
                . '<img src="' . e($it['gambar']) . '" alt="" width="44" height="44" loading="lazy">'
                . '<div class="track-item-info"><strong>' . e($it['nama']) . ' × ' . (int) $it['qty'] . '</strong>'
                . ($meta !== '' ? '<span>' . e($meta) . '</span>' : '')
                . '</div>'
                . '<strong class="tabular-nums">' . e($it['subtotal_formatted']) . '</strong>'
                . '</div>';
        }

        $promoMeta = '';
        if (!empty($order['promo_code'])) {
            $promoMeta = '<div class="track-meta-item"><span>Promo</span><strong>' . e($order['promo_code'])
                . (!empty($order['discount_formatted']) ? ' (−' . e($order['discount_formatted']) . ')' : '')
                . '</strong></div>';
        }

        return '<div class="track-result-head">'
            . '<span class="track-result-code tabular-nums">' . e($order['kode_pesanan']) . '</span>'
            . '<span class="badge ' . ($cancelled ? 'badge-danger' : 'badge-yellow') . '">' . e($order['status_label']) . '</span>'
            . '</div>'
            . '<div class="timeline-track" aria-label="Progres pesanan">' . $nodes . '</div>'
            . '<div class="track-meta">'
            . '<div class="track-meta-item"><span>Layanan</span><strong>' . e($order['order_type_label']) . '</strong></div>'
            . '<div class="track-meta-item"><span>Pembayaran</span><strong>' . e($order['payment_label']) . '</strong></div>'
            . '<div class="track-meta-item"><span>Total</span><strong class="tabular-nums">' . e($order['total_formatted']) . '</strong></div>'
            . '<div class="track-meta-item"><span>Dibuat</span><strong>' . e($order['created_at']) . '</strong></div>'
            . $promoMeta
            . '<div class="track-meta-item"><span>Diperbarui</span><strong>' . e($order['updated_at']) . '</strong></div>'
            . '</div>'
            . ($items !== '' ? '<div class="track-items">' . $items . '</div>' : '');
    }
}

$pageTitle = 'Lacak Pesanan';
$activeNav = '';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="page-hero">
  <div class="container page-hero-inner">
    <nav aria-label="Breadcrumb">
      <ol class="breadcrumb">
        <li><a href="<?= e(url('index.php')) ?>">Home</a></li>
        <li aria-current="page">Lacak Pesanan</li>
      </ol>
    </nav>
    <span class="eyebrow">Order Tracking</span>
    <h1>Lacak <span class="accent">Pesananmu.</span></h1>
    <p>Masukkan kode pesanan dari konfirmasi checkout untuk melihat status terkini — tanpa perlu login dan tanpa membuka data pribadi.</p>
    <span class="page-hero-script">From our bar to your hand.</span>
  </div>
</section>

<section class="page-section">
  <div class="container">
    <div class="track-card track-page-card" data-track-wrap data-reveal>
      <span class="eyebrow">Cek Status</span>
      <h2 class="track-card-title">Status Pesanan</h2>
      <p class="track-card-desc">Kode pesanan berformat <strong>ZEN-YYYYMMDD-XXXXXX</strong>, contoh: <strong>ZEN-20261215-AE79BE</strong>.</p>

      <form class="track-form" method="get" action="<?= e(url('pages/track.php')) ?>" data-track-form>
        <label class="sr-only" for="track-code">Kode pesanan</label>
        <input
          class="form-control"
          id="track-code"
          name="kode"
          type="text"
          value="<?= e($kode) ?>"
          placeholder="ZEN-XXXXXXXX-XXXXXX"
          autocomplete="off"
          spellcheck="false"
          maxlength="40"
          required
        >
        <button type="submit" class="btn btn-black btn-pill">Lacak Pesanan</button>
      </form>

      <div class="track-page-result" data-track-result aria-live="polite">
        <?php if ($order !== null): ?>
          <?= zen_track_result_html($order) ?>
        <?php elseif ($lookupError !== ''): ?>
          <p class="track-error"><?= e($lookupError) ?></p>
        <?php else: ?>
          <p class="track-empty">Masukkan kode pesanan di atas, lalu tekan “Lacak Pesanan”. Status akan muncul di sini.</p>
        <?php endif; ?>
      </div>

      <?php if ($order !== null): ?>
        <div class="action-row" style="margin-top: 0.5rem;">
          <a class="btn btn-primary btn-pill" href="<?= e(url('pages/catalog.php')) ?>">Pesan Lagi</a>
          <a class="btn btn-pill" href="<?= e(url('pages/promo.php')) ?>">Lihat Promo</a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

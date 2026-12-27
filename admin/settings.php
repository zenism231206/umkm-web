<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_admin();

$conn = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_die();

    $fields = [
        'brand_name' => trim((string) ($_POST['brand_name'] ?? 'ZEN COFFEE')),
        'tagline' => trim((string) ($_POST['tagline'] ?? 'Good Coffee. Better Mood.')),
        'store_address' => trim((string) ($_POST['store_address'] ?? '')),
        'store_hours' => trim((string) ($_POST['store_hours'] ?? '')),
        'store_phone' => trim((string) ($_POST['store_phone'] ?? '')),
        'store_email' => trim((string) ($_POST['store_email'] ?? '')),
        'delivery_fee' => (string) max(0, (int) ($_POST['delivery_fee'] ?? 10000)),
        'instagram_url' => trim((string) ($_POST['instagram_url'] ?? '')),
        'tiktok_url' => trim((string) ($_POST['tiktok_url'] ?? '')),
    ];

    if ($fields['brand_name'] === '' || $fields['store_address'] === '') {
        set_flash('error', 'Nama brand dan alamat toko wajib diisi.');
        redirect('admin/settings.php');
    }

    $stmt = $conn->prepare(
        'INSERT INTO store_settings (setting_key, setting_value)
         VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );

    foreach ($fields as $k => $v) {
        $stmt->bind_param('ss', $k, $v);
        $stmt->execute();
    }
    $stmt->close();

    set_flash('success', 'Pengaturan toko ZEN COFFEE berhasil disimpan.');
    redirect('admin/settings.php');
}

$settings = get_store_settings();

$adminTitle = 'Pengaturan Toko';
$adminNav = 'settings';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<section class="panel-box" style="max-width: 780px;">
  <h2 style="font-size: 1.4rem; font-weight: 800; margin-bottom: 0.4rem;">Identitas &amp; Operasional ZEN COFFEE</h2>
  <p style="font-size: 0.9rem; color: var(--muted); margin-bottom: 1.25rem;">
    Nilai di sini tampil pada footer storefront, halaman lokasi, serta perhitungan ongkos kirim saat checkout Delivery.
  </p>

  <form method="post" action="<?= e(url('admin/settings.php')) ?>" class="form-stack">
    <?= csrf_field() ?>

    <div class="form-row-2">
      <div class="form-group">
        <label class="form-label" for="set-brand">Nama Brand</label>
        <input class="form-control" id="set-brand" name="brand_name" type="text" value="<?= e($settings['brand_name']) ?>" required>
      </div>

      <div class="form-group">
        <label class="form-label" for="set-tagline">Tagline</label>
        <input class="form-control" id="set-tagline" name="tagline" type="text" value="<?= e($settings['tagline']) ?>" required>
      </div>
    </div>

    <div class="form-group">
      <label class="form-label" for="set-addr">Alamat Kedai Utama</label>
      <textarea class="form-control" id="set-addr" name="store_address" required><?= e($settings['store_address']) ?></textarea>
    </div>

    <div class="form-row-2">
      <div class="form-group">
        <label class="form-label" for="set-hours">Jam Operasional</label>
        <input class="form-control" id="set-hours" name="store_hours" type="text" value="<?= e($settings['store_hours']) ?>" required>
      </div>

      <div class="form-group">
        <label class="form-label" for="set-fee">Biaya Pengantaran Delivery (Rp)</label>
        <input class="form-control tabular-nums" id="set-fee" name="delivery_fee" type="number" min="0" step="1000" value="<?= (int) $settings['delivery_fee'] ?>" required>
      </div>
    </div>

    <div class="form-row-2">
      <div class="form-group">
        <label class="form-label" for="set-phone">Nomor WhatsApp / Telepon</label>
        <input class="form-control tabular-nums" id="set-phone" name="store_phone" type="text" value="<?= e($settings['store_phone']) ?>" required>
      </div>

      <div class="form-group">
        <label class="form-label" for="set-email">Email Resmi</label>
        <input class="form-control" id="set-email" name="store_email" type="email" value="<?= e($settings['store_email']) ?>" required>
      </div>
    </div>

    <div class="form-row-2">
      <div class="form-group">
        <label class="form-label" for="set-ig">URL Instagram</label>
        <input class="form-control" id="set-ig" name="instagram_url" type="url" value="<?= e($settings['instagram_url']) ?>">
      </div>

      <div class="form-group">
        <label class="form-label" for="set-tt">URL TikTok</label>
        <input class="form-control" id="set-tt" name="tiktok_url" type="url" value="<?= e($settings['tiktok_url']) ?>">
      </div>
    </div>

    <div>
      <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
    </div>
  </form>
</section>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>

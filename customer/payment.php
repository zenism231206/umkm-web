<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_customer();

$orderId = isset($_GET['order_id']) ? (int) $_GET['order_id'] : (int) ($_POST['order_id'] ?? 0);
if ($orderId <= 0) {
    set_flash('error', 'Pesanan tidak ditemukan.');
    redirect('customer/orders.php');
}

$conn = db();
$userId = (int) current_user()['id'];

// Verify order ownership
$orderStmt = $conn->prepare(
    'SELECT o.*, p.id AS payment_id, p.payment_reference, p.method AS pay_method, p.va_number, p.qris_payload, p.status AS pay_row_status, p.expires_at, p.paid_at
     FROM orders o
     LEFT JOIN payments p ON p.order_id = o.id
     WHERE o.id = ? AND o.user_id = ?
     LIMIT 1'
);
$orderStmt->bind_param('ii', $orderId, $userId);
$orderStmt->execute();
$order = $orderStmt->get_result()->fetch_assoc();
$orderStmt->close();

if (!$order) {
    set_flash('error', 'Pesanan tidak ditemukan atau Anda tidak memiliki akses.');
    redirect('customer/orders.php');
}

// Handle payment confirmation / local simulation via POST + CSRF
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_die();

    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'confirm_payment') {
        if ($order['status'] === 'dibatalkan') {
            set_flash('error', 'Pesanan telah dibatalkan dan tidak dapat dibayar.');
            redirect('customer/order_detail.php?id=' . $orderId);
        }

        try {
            $conn->begin_transaction();

            $lockOrder = $conn->prepare('SELECT id, status, payment_status FROM orders WHERE id = ? AND user_id = ? FOR UPDATE');
            $lockOrder->bind_param('ii', $orderId, $userId);
            $lockOrder->execute();
            $locked = $lockOrder->get_result()->fetch_assoc();
            $lockOrder->close();

            if (!$locked || $locked['status'] === 'dibatalkan') {
                throw new RuntimeException('Pesanan tidak valid untuk pembayaran.');
            }

            if ($locked['payment_status'] !== 'paid') {
                $updPay = $conn->prepare("UPDATE payments SET status = 'paid', paid_at = NOW() WHERE order_id = ?");
                $updPay->bind_param('i', $orderId);
                $updPay->execute();
                $updPay->close();

                $nextStatus = $locked['status'] === 'pending' ? 'diproses' : $locked['status'];
                $updOrd = $conn->prepare("UPDATE orders SET payment_status = 'paid', status = ? WHERE id = ?");
                $updOrd->bind_param('si', $nextStatus, $orderId);
                $updOrd->execute();
                $updOrd->close();
            }

            $conn->commit();
            set_flash('success', 'Pembayaran berhasil dikonfirmasi! Barista kami mulai meracik pesanan Anda.');
        } catch (Throwable $e) {
            $conn->rollback();
            set_flash('error', $e->getMessage());
        }

        redirect('customer/order_detail.php?id=' . $orderId);
    }
}

if ($order['payment_status'] === 'paid') {
    redirect('customer/order_detail.php?id=' . $orderId);
}

/**
 * Deterministic 21x21 QR-style visual SVG generated from payment_reference.
 */
function render_qris_svg(string $seedText): string
{
    $hash = hash('sha256', $seedText, true);
    $size = 21;
    $cell = 9;
    $pad = 12;
    $dim = $size * $cell + $pad * 2;
    $rects = '';

    $isFinder = static function (int $r, int $c) use ($size): ?bool {
        $corners = [[0, 0], [0, $size - 7], [$size - 7, 0]];
        foreach ($corners as [$sr, $sc]) {
            if ($r >= $sr && $r < $sr + 7 && $c >= $sc && $c < $sc + 7) {
                $dr = $r - $sr;
                $dc = $c - $sc;
                if ($dr === 0 || $dr === 6 || $dc === 0 || $dc === 6) return true;
                if ($dr >= 2 && $dr <= 4 && $dc >= 2 && $dc <= 4) return true;
                return false;
            }
        }
        return null;
    };

    $bitIdx = 0;
    for ($r = 0; $r < $size; $r++) {
        for ($c = 0; $c < $size; $c++) {
            $finder = $isFinder($r, $c);
            if ($finder !== null) {
                $fill = $finder;
            } else {
                $byte = ord($hash[($bitIdx >> 3) % strlen($hash)]);
                $fill = (($byte >> ($bitIdx & 7)) & 1) === 1;
                $bitIdx++;
            }
            if ($fill) {
                $x = $pad + $c * $cell;
                $y = $pad + $r * $cell;
                $rects .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"{$cell}\" height=\"{$cell}\" fill=\"#111111\"/>";
            }
        }
    }

    return "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 {$dim} {$dim}\" width=\"210\" height=\"210\" role=\"img\" aria-label=\"Kode QRIS ZEN COFFEE\"><rect width=\"{$dim}\" height=\"{$dim}\" fill=\"#FFFFFF\"/>{$rects}</svg>";
}

$method = (string) ($order['pay_method'] ?? $order['payment_method'] ?? 'qris');
$ref = (string) ($order['payment_reference'] ?? $order['kode_pesanan']);

$pageTitle = 'Pembayaran ' . $order['kode_pesanan'];
$activeNav = 'orders';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section-block">
  <div class="container">
    <div class="section-header">
      <div>
        <span class="badge badge-yellow" style="margin-bottom: 0.5rem;">PEMBAYARAN PESANAN</span>
        <h1 class="section-title tabular-nums"><?= e($order['kode_pesanan']) ?></h1>
        <p class="section-subtitle">Selesaikan pembayaran agar pesanan segera masuk ke antrean barista.</p>
      </div>
      <a class="btn btn-sm" href="<?= e(url('customer/order_detail.php?id=' . $orderId)) ?>">Lihat Status Pesanan</a>
    </div>

    <div class="cart-layout">
      <div class="payment-box">
        <div class="action-row" style="justify-content: space-between;">
          <span class="badge badge-black"><?= e(payment_method_label($method)) ?></span>
          <span class="badge badge-yellow tabular-nums">Ref: <?= e($ref) ?></span>
        </div>

        <div style="text-align: center;">
          <small style="color: var(--muted); display: block;">Total Tagihan</small>
          <div style="font-size: 2rem; font-weight: 900;" class="tabular-nums">
            <?= e(format_rupiah($order['total_harga'])) ?>
          </div>
        </div>

        <?php if ($method === 'qris'): ?>
          <div class="qris-frame">
            <?= render_qris_svg($ref . '|' . $order['total_harga']) ?>
          </div>
          <p style="text-align: center; font-size: 0.9rem; color: var(--charcoal);">
            Pindai QRIS di atas melalui aplikasi mobile banking atau e-wallet (GoPay, OVO, DANA, ShopeePay, BCA Mobile).
          </p>
        <?php else: ?>
          <div>
            <small style="color: var(--muted); display: block; margin-bottom: 0.35rem;">Nomor Virtual Account</small>
            <div class="va-number-box tabular-nums"><?= e((string) $order['va_number']) ?></div>
            <div style="text-align: center; margin-top: 0.65rem;">
              <button
                type="button"
                class="btn btn-sm btn-pill"
                data-copy-text="<?= e((string) $order['va_number']) ?>"
                data-copy-label="Nomor Virtual Account berhasil disalin!"
              >
                Salin Nomor VA
              </button>
            </div>
          </div>
          <p style="font-size: 0.9rem; color: var(--charcoal);">
            Lakukan transfer tepat sebesar <strong><?= e(format_rupiah($order['total_harga'])) ?></strong> ke nomor Virtual Account di atas sebelum batas waktu berakhir.
          </p>
        <?php endif; ?>

        <?php if (!empty($order['expires_at'])): ?>
          <div style="text-align: center; font-size: 0.85rem; color: var(--muted);" class="tabular-nums">
            Batas waktu pembayaran: <strong style="color: var(--black);"><?= e(format_date_id($order['expires_at'])) ?></strong>
          </div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('customer/payment.php')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="order_id" value="<?= $orderId ?>">
          <input type="hidden" name="action" value="confirm_payment">
          <button type="submit" class="btn btn-primary btn-block">
            Konfirmasi / Simulasikan Pembayaran Berhasil
          </button>
        </form>
      </div>

      <aside class="panel-box">
        <h2 style="font-size: 1.35rem; font-weight: 800; margin-bottom: 0.75rem;">Detail Pesanan</h2>
        <div class="summary-list">
          <div class="summary-row">
            <span>Jenis Layanan</span>
            <strong><?= e(order_type_label((string) $order['order_type'])) ?></strong>
          </div>
          <div class="summary-row">
            <span>Penerima</span>
            <strong><?= e($order['nama_penerima']) ?></strong>
          </div>
          <div class="summary-row">
            <span>Telepon</span>
            <strong class="tabular-nums"><?= e($order['no_telepon']) ?></strong>
          </div>
          <div class="summary-row summary-total">
            <span>Total</span>
            <span class="tabular-nums"><?= e(format_rupiah($order['total_harga'])) ?></span>
          </div>
        </div>
        <p class="form-help">
          Dalam lingkungan produksi, status pembayaran diperbarui otomatis melalui webhook gateway. Tombol di samping memungkinkan Anda menguji alur pelunasan secara langsung di XAMPP.
        </p>
      </aside>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

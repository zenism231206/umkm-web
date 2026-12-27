<?php
declare(strict_types=1);

/**
 * ZEN COFFEE — Local Payment Webhook Endpoint (QRIS / Virtual Account Callback)
 * Expects JSON POST with payment_reference, status ('paid'|'expired'|'failed'), and HMAC-SHA256 signature.
 */

require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$payload = json_decode((string) $raw, true);

if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid JSON payload']);
    exit;
}

$ref = trim((string) ($payload['payment_reference'] ?? ''));
$status = trim((string) ($payload['status'] ?? ''));
$signature = trim((string) ($payload['signature'] ?? ''));

if ($ref === '' || !in_array($status, ['paid', 'expired', 'failed'], true) || $signature === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Missing required fields']);
    exit;
}

$expectedSignature = hash_hmac('sha256', $ref . '|' . $status, ZEN_WEBHOOK_SECRET);
if (!hash_equals($expectedSignature, $signature)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Invalid webhook signature']);
    exit;
}

$conn = db();

try {
    $conn->begin_transaction();

    $stmt = $conn->prepare('SELECT id, order_id, status FROM payments WHERE payment_reference = ? FOR UPDATE');
    $stmt->bind_param('s', $ref);
    $stmt->execute();
    $payment = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$payment) {
        $conn->rollback();
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Payment reference not found']);
        exit;
    }

    $orderId = (int) $payment['order_id'];
    $paidAtSql = $status === 'paid' ? date('Y-m-d H:i:s') : null;

    $updPay = $conn->prepare('UPDATE payments SET status = ?, paid_at = COALESCE(?, paid_at) WHERE id = ?');
    $pid = (int) $payment['id'];
    $updPay->bind_param('ssi', $status, $paidAtSql, $pid);
    $updPay->execute();
    $updPay->close();

    if ($status === 'paid') {
        $updOrd = $conn->prepare(
            "UPDATE orders SET payment_status = 'paid', status = IF(status = 'pending', 'diproses', status) WHERE id = ?"
        );
    } else {
        $updOrd = $conn->prepare('UPDATE orders SET payment_status = ? WHERE id = ?');
        $updOrd->bind_param('si', $status, $orderId);
        $updOrd->execute();
        $updOrd->close();
        $updOrd = null;
    }

    if ($updOrd !== null) {
        $updOrd->bind_param('i', $orderId);
        $updOrd->execute();
        $updOrd->close();
    }

    $conn->commit();
    echo json_encode(['ok' => true, 'payment_reference' => $ref, 'status' => $status, 'order_id' => $orderId]);
} catch (Throwable $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Webhook processing error']);
}

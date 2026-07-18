<?php
require_once __DIR__ . '/../includes/payment.php';
header('Content-Type: application/json; charset=utf-8');
require_app_access();
start_session_once();
if (empty($_SESSION['user_id'])) {
    echo json_encode(['ok' => false, 'message' => '请先登录'], JSON_UNESCAPED_UNICODE);
    exit;
}
ensure_payment_schema();
$orderNo = trim((string)($_GET['order_no'] ?? ''));
$stmt = db()->prepare('SELECT * FROM orders WHERE order_no = ? AND user_id = ? LIMIT 1');
$stmt->execute([$orderNo, $_SESSION['user_id']]);
$order = $stmt->fetch();
if (!$order) {
    echo json_encode(['ok' => false, 'message' => '订单不存在'], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($order['status'] !== 'paid') {
    try {
        $sync = sync_hupijiao_order($orderNo);
        $order = $sync['order'] ?: $order;
    } catch (Throwable $e) {
        payment_debug_log('payment_query_error', [
            'order_no' => $orderNo,
            'user_id' => $_SESSION['user_id'] ?? 0,
            'error' => $e->getMessage(),
        ]);
        echo json_encode(['ok' => false, 'message' => $e->getMessage(), 'status' => $order['status'] ?? 'pending'], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
payment_debug_log('payment_query_result', [
    'order_no' => $orderNo,
    'user_id' => $_SESSION['user_id'] ?? 0,
    'status' => $order['status'] ?? '',
]);
echo json_encode(['ok' => true, 'status' => $order['status'] ?? '', 'paid_at' => $order['paid_at'] ?? null, 'vip_expire_at' => $order['vip_expire_at'] ?? null], JSON_UNESCAPED_UNICODE);

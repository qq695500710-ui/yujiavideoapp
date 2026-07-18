<?php
require_once __DIR__ . '/../includes/payment.php';
header('Content-Type: application/json; charset=utf-8');
require_app_access();
start_session_once();
$isAjax = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
$respond = function (array $payload, ?string $redirectUrl = null) use ($isAjax): void {
    if ($isAjax) {
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (!empty($payload['ok']) && $redirectUrl) {
        header('Location: ' . $redirectUrl, true, 302);
        exit;
    }
    $_SESSION['payment_error'] = (string)($payload['message'] ?? '支付跳转失败');
    header('Location: ../profile.php', true, 302);
    exit;
};
if (!isset($_SESSION['user_id'])) {
    $respond(['ok' => false, 'message' => '请先登录']);
}
$agreementAccepted = (string)($_POST['vip_agreement_agreed'] ?? '') === '1';
if (!$agreementAccepted) {
    payment_debug_log('buy_vip_agreement_rejected', [
        'user_id' => (int)($_SESSION['user_id'] ?? 0),
        'package_id' => (int)($_POST['package_id'] ?? 0),
        'post_keys' => array_keys($_POST),
    ]);
    $respond(['ok' => false, 'message' => '请先勾选已阅读并同意《会员服务协议》']);
}
$packageId = (int)($_POST['package_id'] ?? 1);
$pdo = db();
$order = [];
$stmt = $pdo->prepare('SELECT * FROM vip_packages WHERE id = ? AND status = 1 LIMIT 1');
$stmt->execute([$packageId]);
$selected = $stmt->fetch();
if (!$selected) {
    $respond(['ok' => false, 'message' => '套餐不存在']);
}
try {
    ensure_payment_schema($pdo);
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        throw new RuntimeException('用户不存在，请重新登录');
    }
    $orderNo = create_order_no();
    $pdo->prepare('INSERT INTO orders (user_id, package_id, amount, pay_type, status, order_no) VALUES (?, ?, ?, "hupijiao", "pending", ?)')->execute([$user['id'], $selected['id'], $selected['price'], $orderNo]);
    $order = [
        'id' => (int)$pdo->lastInsertId(),
        'order_no' => $orderNo,
        'amount' => $selected['price'],
    ];
    $pdo->commit();
    payment_debug_log('buy_vip_order_created', [
        'user_id' => $user['id'] ?? 0,
        'package_id' => $selected['id'] ?? 0,
        'order_no' => $orderNo,
        'amount' => $selected['price'],
    ]);
    $payment = create_hupijiao_payment($order, $selected);
    $pdo->prepare('UPDATE orders SET notify_payload = ? WHERE id = ?')->execute([
        json_encode([
            'stage' => 'create_payment_success',
            'response' => $payment['raw'] ?? null,
        ], JSON_UNESCAPED_UNICODE),
        $order['id'],
    ]);
    $_SESSION['pending_order_no'] = $orderNo;
    $respond(['ok' => true, 'message' => '订单已创建，请继续支付', 'order_no' => $orderNo, 'pay_url' => $payment['pay_url']], $payment['pay_url']);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (!empty($order['id'])) {
        try {
            $pdo->prepare('UPDATE orders SET status = ?, notify_payload = ? WHERE id = ?')->execute([
                'failed',
                json_encode([
                    'stage' => 'create_payment_error',
                    'message' => $e->getMessage(),
                ], JSON_UNESCAPED_UNICODE),
                $order['id'],
            ]);
        } catch (Throwable $updateError) {
        }
    }
    payment_debug_log('buy_vip_error', [
        'package_id' => $selected['id'] ?? 0,
        'order_no' => $order['order_no'] ?? '',
        'error' => $e->getMessage(),
    ]);
    $respond(['ok' => false, 'message' => $e->getMessage()]);
}

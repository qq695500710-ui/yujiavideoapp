<?php
require_once __DIR__ . '/includes/payment.php';
start_session_once();
$orderNo = trim((string)($_GET['order_no'] ?? $_GET['trade_order_id'] ?? ''));
$order = null;
if ($orderNo !== '') {
    ensure_payment_schema();
    try {
        sync_hupijiao_order($orderNo);
    } catch (Throwable $e) {
        payment_debug_log('payment_return_sync_error', [
            'order_no' => $orderNo,
            'error' => $e->getMessage(),
        ]);
    }
    $stmt = db()->prepare('SELECT o.*, p.name AS package_name FROM orders o LEFT JOIN vip_packages p ON p.id = o.package_id WHERE o.order_no = ? LIMIT 1');
    $stmt->execute([$orderNo]);
    $order = $stmt->fetch();
}
$settings = app_settings();
$pageTitle = '支付结果';
$activeNav = 'profile';
include __DIR__ . '/includes/header.php';
?>
<main class="page page-profile">
    <section class="profile-card payment-result-card">
        <h2 id="paymentTitle"><?= ($order && $order['status'] === 'paid') ? '支付成功' : '等待支付确认' ?></h2>
        <p class="payment-meta">订单号：<?= htmlspecialchars($orderNo ?: '-') ?><br>套餐：<?= htmlspecialchars($order['package_name'] ?? '-') ?><br>状态：<span id="paymentStatus"><?= htmlspecialchars($order['status'] ?? '未知') ?></span></p>
        <?php if ($orderNo !== '' && (!$order || $order['status'] !== 'paid')): ?>
            <p id="paymentHint" class="payment-hint">正在自动确认支付结果，请勿关闭页面...</p>
        <?php endif; ?>
        <a class="confirm-buy" href="profile.php">返回个人中心</a>
    </section>
</main>
<?php if ($orderNo !== '' && (!$order || $order['status'] !== 'paid')): ?>
<script>
(() => {
    const orderNo = <?= json_encode($orderNo, JSON_UNESCAPED_UNICODE) ?>;
    const title = document.getElementById('paymentTitle');
    const status = document.getElementById('paymentStatus');
    const hint = document.getElementById('paymentHint');
    let count = 0;
    const timer = setInterval(async () => {
        count++;
        try {
            const response = await fetch('api/payment_query.php?order_no=' + encodeURIComponent(orderNo), {cache: 'no-store'});
            const data = await response.json();
            if (!data.ok) {
                if (hint) hint.textContent = data.message || '查单失败，请稍后重试或联系客服。';
                return;
            }
            if (data.ok && status) status.textContent = data.status || 'pending';
            if (data.ok && data.status === 'paid') {
                clearInterval(timer);
                if (title) title.textContent = '支付成功';
                if (hint) hint.textContent = '会员权益已到账，即将返回个人中心。';
                setTimeout(() => window.location.href = 'profile.php', 1200);
            }
        } catch (e) {}
        if (count >= 30) {
            clearInterval(timer);
            if (hint) hint.textContent = '暂未确认到账，如已付款请稍后刷新或联系客服。';
        }
    }, 2000);
})();
</script>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
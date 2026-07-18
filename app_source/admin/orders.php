<?php
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../includes/payment.php';
ensure_payment_schema($pdo ?? null);

$pdo = db();
$status = trim((string) ($_GET['status'] ?? ''));
$keyword = trim((string) ($_GET['keyword'] ?? ''));

function admin_order_where(string $alias, string $status, string $keyword, array &$params): array
{
    $where = [];
    if ($status !== '') {
        $where[] = $alias . '.status = ?';
        $params[] = $status;
    }
    if ($keyword !== '') {
        $where[] = '(u.username LIKE ? OR u.phone LIKE ? OR ' . $alias . '.order_no LIKE ? OR ' . $alias . '.transaction_id LIKE ?)';
        $params[] = '%' . $keyword . '%';
        $params[] = '%' . $keyword . '%';
        $params[] = '%' . $keyword . '%';
        $params[] = '%' . $keyword . '%';
    }
    return $where;
}

$params = [];
$where = admin_order_where('o', $status, $keyword, $params);
$sql = 'SELECT o.*, u.username, u.phone, p.name AS package_name, p.days FROM orders o LEFT JOIN users u ON u.id=o.user_id LEFT JOIN vip_packages p ON p.id=o.package_id';
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY o.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$paidTotal = (float) $pdo->query("SELECT COALESCE(SUM(amount),0) FROM orders WHERE status='paid'")->fetchColumn();
$paidCount = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status='paid'")->fetchColumn();

admin_header('订单流水');
admin_page_intro('会员订单流水', '订单流水用于核对会员套餐购买、支付金额和客服售后问题。', [
    '会员订单来自购买 VIP 套餐接口，状态 paid 表示已支付成功。',
    '金额以后端套餐价格为准，前端不会参与价格计算。',
    '支持按用户名、手机号、订单号、第三方交易号进行模糊查询。',
]);
?>

<div class="admin-stats compact">
    <div><span>会员订单收入</span><strong><?= number_format($paidTotal, 2) ?></strong></div>
    <div><span>已支付订单</span><strong><?= $paidCount ?></strong></div>
</div>

<section class="admin-panel">
    <form class="admin-filter" method="get">
        <select name="status"><option value="">全部状态</option><option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>pending</option><option value="paid" <?= $status === 'paid' ? 'selected' : '' ?>>paid</option><option value="failed" <?= $status === 'failed' ? 'selected' : '' ?>>failed</option></select>
        <input name="keyword" value="<?= htmlspecialchars($keyword) ?>" placeholder="搜索用户 / 手机 / 订单号 / 交易号">
        <button class="admin-btn small">筛选</button>
    </form>

    <div class="admin-table-wrap"><table class="admin-table">
        <tr><th>ID</th><th>订单号</th><th>用户</th><th>套餐</th><th>金额</th><th>支付方式</th><th>状态</th><th>交易号</th><th>会员到期</th><th>创建时间</th><th>支付时间</th></tr>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td><?= (int) $row['id'] ?></td>
                <td><code><?= htmlspecialchars($row['order_no'] ?? '-') ?></code></td>
                <td><strong><?= htmlspecialchars($row['username'] ?? '-') ?></strong><small><?= htmlspecialchars($row['phone'] ?? '') ?></small></td>
                <td><?= htmlspecialchars($row['package_name'] ?? '套餐已删除') ?><small><?= (int) ($row['days'] ?? 0) ?> 天</small></td>
                <td><strong><?= number_format((float) $row['amount'], 2) ?></strong><small>实付：<?= $row['paid_amount'] !== null ? number_format((float) $row['paid_amount'], 2) : '-' ?></small></td>
                <td><?= htmlspecialchars($row['pay_type']) ?></td>
                <td><span class="admin-badge <?= $row['status'] === 'paid' ? 'vip' : ($row['status'] === 'failed' ? 'danger' : 'muted') ?>"><?= htmlspecialchars($row['status']) ?></span></td>
                <td><code><?= htmlspecialchars($row['transaction_id'] ?? '-') ?></code></td>
                <td><?= htmlspecialchars($row['vip_expire_at'] ?? '-') ?></td>
                <td><?= htmlspecialchars($row['created_at']) ?></td>
                <td><?= htmlspecialchars($row['paid_at'] ?? '-') ?></td>
            </tr>
        <?php endforeach; ?>
    </table></div>
</section>
<?php admin_footer(); ?>
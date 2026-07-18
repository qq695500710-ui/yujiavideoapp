<?php
require_once __DIR__ . '/_bootstrap.php';
ensure_front_config_schema();

$pdo = db();
$stats = [
    ['视频总数', (int) $pdo->query('SELECT COUNT(*) FROM videos')->fetchColumn(), '🎬', '已上架内容量'],
    ['注册用户', (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(), '👤', '可登录用户数'],
    ['有效会员', (int) $pdo->query("SELECT COUNT(*) FROM users WHERE vip_expire_at IS NOT NULL AND vip_expire_at > CURRENT_TIMESTAMP")->fetchColumn(), '💎', '当前可观看 VIP'],
    ['已支付订单', (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status='paid'")->fetchColumn(), '🧾', '会员购买成功数'],
];
$revenue = (float) $pdo->query("SELECT COALESCE(SUM(amount),0) FROM orders WHERE status='paid'")->fetchColumn();
$latestOrders = $pdo->query('SELECT o.*, u.username, p.name AS package_name FROM orders o LEFT JOIN users u ON u.id=o.user_id LEFT JOIN vip_packages p ON p.id=o.package_id ORDER BY o.id DESC LIMIT 6')->fetchAll();
$latestVideos = $pdo->query('SELECT v.*, c.name AS category_name FROM videos v LEFT JOIN video_categories c ON c.id=v.category_id ORDER BY v.id DESC LIMIT 6')->fetchAll();

admin_header('轻瑜后台管理');
admin_page_intro('运营工作台', '这里是 PHP 版“轻瑜”付费视频网站的后台首页，用于快速掌握内容、会员和订单的运营状态。', [
    '先在界面配置中调整截图仿制文案，再维护分类、视频和套餐。',
    '用户与订单页用于处理 VIP 有效期、订单核验和客服查询。',
]);
?>

<section class="admin-grid stats-grid">
    <?php foreach ($stats as [$label, $count, $icon, $desc]): ?>
        <div class="admin-card metric-card"><em><?= htmlspecialchars($icon) ?></em><strong><?= $count ?></strong><span><?= htmlspecialchars($label) ?></span><small><?= htmlspecialchars($desc) ?></small></div>
    <?php endforeach; ?>
</section>

<section class="admin-two-col">
    <div class="admin-panel admin-kpi-panel">
        <h2>收益概览</h2>
        <div class="admin-kpi"><span>会员订单收入</span><strong><?= number_format($revenue, 2) ?></strong><small>元</small></div>
        <a class="admin-btn" href="orders.php">查看订单流水</a>
    </div>
    <div class="admin-panel admin-workflow">
        <h2>推荐维护流程</h2>
        <ol>
            <li><strong>界面配置</strong><span>设置名称、公告、头像横滑区和客服信息</span></li>
            <li><strong>分类 / 套餐</strong><span>配置基础指导、进阶动作和 VIP 价格</span></li>
            <li><strong>视频管理</strong><span>上传封面和视频，设置 VIP 权限与展示布局</span></li>
            <li><strong>用户 / 订单</strong><span>核对会员有效期和购买记录</span></li>
        </ol>
    </div>
</section>

<section class="admin-two-col">
    <div class="admin-panel">
        <div class="admin-panel-title"><h2>最新视频</h2><a href="videos.php">管理视频</a></div>
        <div class="admin-list">
            <?php foreach ($latestVideos as $video): ?>
                <a href="videos.php?edit=<?= (int) $video['id'] ?>"><img src="../<?= htmlspecialchars($video['cover']) ?>" alt=""><span><strong><?= htmlspecialchars($video['title']) ?></strong><small><?= htmlspecialchars(($video['category_name'] ?? '-') . ' · ' . $video['publish_date']) ?></small></span><em><?= htmlspecialchars($video['layout_type']) ?></em></a>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="admin-panel">
        <div class="admin-panel-title"><h2>最新订单</h2><a href="orders.php">查看全部</a></div>
        <div class="admin-list simple">
            <?php foreach ($latestOrders as $order): ?>
                <a href="orders.php"><span><strong><?= htmlspecialchars($order['username'] ?? '未知用户') ?> · <?= htmlspecialchars($order['package_name'] ?? '套餐') ?></strong><small><?= htmlspecialchars($order['created_at']) ?></small></span><em><?= number_format((float) $order['amount'], 2) ?></em></a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="admin-actions professional-actions">
    <a href="settings.php"><strong>界面配置</strong><span>前台文案、公告、头像区</span></a>
    <a href="videos.php"><strong>视频管理</strong><span>上传、编辑、排序、权限</span></a>
    <a href="users.php"><strong>用户管理</strong><span>VIP、手机号核验</span></a>
    <a href="orders.php"><strong>订单流水</strong><span>会员购买记录</span></a>
</section>
<?php admin_footer(); ?>
<?php
require_once __DIR__ . '/includes/functions.php';
$settings = app_settings();
$pageTitle = '设置';
$showHeaderBack = true;
$headerBackHref = 'profile.php';
$activeNav = 'profile';
$user = current_user();
include __DIR__ . '/includes/header.php';
?>
<main class="page sub-page">
    <section class="menu-list settings-list">
        <a class="menu-item" href="privacy.php">隐私政策<span>›</span></a>
        <a class="menu-item" href="about.php">关于<?= htmlspecialchars($settings['site_name'] ?? '轻瑜') ?><span>›</span></a>
        <?php if ($user): ?>
            <a class="menu-item danger" href="delete_account.php" onclick="return confirm('确认注销账号？此操作不可恢复。')">注销账号<span>›</span></a>
            <a class="logout-btn" href="logout.php">退出登录</a>
        <?php else: ?>
            <a class="logout-btn" href="login.php">去登录</a>
        <?php endif; ?>
    </section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
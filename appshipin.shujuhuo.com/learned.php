<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$user = current_user();
$records = learned_videos((int)$user['id']);
$pageTitle = '最近浏览';
$showHeaderTitle = false;
$showHeaderBack = true;
$headerBackHref = 'profile.php';
$activeNav = 'profile';
include __DIR__ . '/includes/header.php';
?>
<main class="page sub-page learned-page">
    <?php if (!$records): ?>
        <div class="empty-state">还没有浏览记录<br><a href="index.php">去休息区看看</a></div>
    <?php else: ?>
        <section class="learned-list">
            <?php foreach ($records as $record): ?>
                <a class="learned-item" href="video.php?id=<?= (int)$record['video_id'] ?>">
                    <img src="<?= htmlspecialchars($record['cover']) ?>" alt="">
                    <div><strong><?= htmlspecialchars($record['title']) ?></strong><small><?= htmlspecialchars($record['updated_at'] ?? '') ?> · <?= htmlspecialchars($record['content_type'] === 'advanced' ? '进阶动作' : '基础指导') ?></small></div>
                    <span>›</span>
                </a>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
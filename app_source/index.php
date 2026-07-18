<?php
require_once __DIR__ . '/includes/functions.php';
$tab = normalize_content_type($_GET['tab'] ?? 'basic');
$avatarId = max(0, (int) ($_GET['avatar_id'] ?? 0));
$settings = app_settings();
$pageTitle = $settings['site_name'];
$activeNav = 'home';
$dbReady = db_available();
$user = current_user();
$videos = $dbReady ? videos_by_tab($tab, $avatarId) : [];
$avatars = home_avatar_items();
$contentTypes = fixed_content_types();
$packages = vip_packages();
include __DIR__ . '/includes/header.php';
?>
<main class="page page-home">
    <?php if (!$dbReady): ?>
        <div class="setup-tip">数据库未连接。请先创建 MySQL 数据库并导入 <code>database/schema.sql</code>，再修改 <code>config/database.php</code>。</div>
    <?php endif; ?>
    <section class="course-tabs">
        <?php foreach ($contentTypes as $type => $meta): ?>
            <a class="<?= $tab === $type ? 'active' : '' ?>" href="?tab=<?= htmlspecialchars($type) ?><?= $avatarId > 0 ? '&avatar_id=' . $avatarId : '' ?>"><?= htmlspecialchars($meta['label']) ?></a>
        <?php endforeach; ?>
    </section>

    <section class="notice-bar">
        <span><?= htmlspecialchars($settings['notice_icon']) ?></span>
        <div class="notice-marquee">
            <div class="notice-track">
                <b><?= htmlspecialchars($settings['notice_text']) ?></b>
                <b aria-hidden="true"><?= htmlspecialchars($settings['notice_text']) ?></b>
            </div>
        </div>
    </section>

    <section class="avatar-row">
        <?php foreach ($avatars as $avatar): ?>
            <?php $id = (int) ($avatar['id'] ?? 0); ?>
            <a class="avatar-item <?= $avatarId === $id ? 'active' : '' ?>" href="?tab=<?= htmlspecialchars($tab) ?>&avatar_id=<?= $id ?>">
                <div class="avatar" style="background-image:url('<?= htmlspecialchars($avatar['avatar'] ?: 'assets/uploads/covers/avatar.svg') ?>')"></div>
                <?php if (!empty($avatar['badge'])): ?><em><?= htmlspecialchars($avatar['badge']) ?></em><?php endif; ?>
                <strong><?= htmlspecialchars($avatar['name']) ?></strong>
            </a>
        <?php endforeach; ?>
    </section>

    <?php if (!$videos): ?>
        <div class="home-empty"><span><?= htmlspecialchars($settings['home_empty_icon']) ?></span><p>内容正在加载中</p></div>
    <?php endif; ?>

    <?php foreach ($videos as $date => $items): ?>
        <h2 class="date-title"><?= htmlspecialchars($date) ?></h2>
        <?php if ($tab === 'advanced'): ?>
            <section class="video-grid">
                <?php foreach ($items as $video): ?>
                    <?php $locked = !can_watch_video($user, $video); ?>
                    <a class="video-card grid-card <?= $locked ? 'is-locked' : '' ?>" href="video.php?id=<?= (int) $video['id'] ?>" <?= $locked ? ($user ? 'data-open-vip' : 'data-login-required="login.php"') : '' ?>><img src="<?= htmlspecialchars($video['cover']) ?>" alt="<?= htmlspecialchars($video['title']) ?>"><span><?= htmlspecialchars($video['duration']) ?></span><?php if ($locked): ?><i>VIP</i><?php endif; ?></a>
                <?php endforeach; ?>
            </section>
        <?php else: ?>
            <section class="video-large-list">
                <?php foreach ($items as $video): ?>
                    <?php $locked = !can_watch_video($user, $video); ?>
                    <a class="video-card large-card <?= $locked ? 'is-locked' : '' ?>" href="video.php?id=<?= (int) $video['id'] ?>" <?= $locked ? ($user ? 'data-open-vip' : 'data-login-required="login.php"') : '' ?>><img src="<?= htmlspecialchars($video['cover']) ?>" alt="<?= htmlspecialchars($video['title']) ?>"><span><?= htmlspecialchars($video['duration']) ?></span><?php if ($locked): ?><i>VIP</i><?php endif; ?></a>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    <?php endforeach; ?>
</main>
<?php if ($user && !is_vip($user)): ?>
    <?php render_vip_sheet($packages, $settings); ?>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>

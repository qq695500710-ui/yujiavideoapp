<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = '视频播放';
$activeNav = 'home';
$user = current_user();
$video = find_video((int)($_GET['id'] ?? 0));
$packages = vip_packages();
$settings = app_settings();
include __DIR__ . '/includes/header.php';
?>
<main class="page video-page">
    <?php if (!$video): ?>
        <div class="locked-tip">视频不存在或已下架。</div>
    <?php elseif (!$user): ?>
        <div class="locked-tip">请先登录后观看视频。<a href="login.php">去登录</a></div>
    <?php else: ?>
        <?php record_study((int)$user['id'], (int)$video['id']); ?>
        <?php if (!can_watch_video($user, $video)): ?>
            <div class="player-cover"><img src="<?= htmlspecialchars($video['cover']) ?>" alt=""><div>VIP会员可观看</div></div>
            <button class="confirm-buy" data-open-vip>开通会员观看</button>
        <?php else: ?>
            <div class="video-stage">
                <video class="real-player" src="<?= htmlspecialchars($video['video_url']) ?>" poster="<?= htmlspecialchars($video['cover']) ?>" controls playsinline webkit-playsinline controlsList="nodownload" oncontextmenu="return false"></video>
            </div>
            <h2><?= htmlspecialchars($video['title']) ?></h2>
        <?php endif; ?>
    <?php endif; ?>
</main>
<?php if ($user && $video && !can_watch_video($user, $video)): ?>
    <?php render_vip_sheet($packages, $settings); ?>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>

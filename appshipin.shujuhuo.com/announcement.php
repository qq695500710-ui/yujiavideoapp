<?php
require_once __DIR__ . '/includes/functions.php';
$settings = app_settings();
$pageTitle = $settings['announcement_title'] ?? '重要公告';
$showHeaderBack = true;
$headerBackHref = 'profile.php';
$activeNav = 'profile';
include __DIR__ . '/includes/header.php';
?>
<main class="page sub-page">
    <article class="content-card">
        <h2><?= htmlspecialchars($settings['announcement_title'] ?? '重要公告') ?></h2>
        <p><?= nl2br(htmlspecialchars($settings['announcement_content'] ?? '暂无公告')) ?></p>
    </article>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
<?php
require_once __DIR__ . '/includes/functions.php';
$settings = app_settings();
$pageTitle = $settings['about_title'] ?? '关于轻瑜';
$showHeaderBack = true;
$headerBackHref = 'profile.php';
$activeNav = 'profile';
include __DIR__ . '/includes/header.php';
?>
<main class="page sub-page"><article class="content-card"><h2><?= htmlspecialchars($pageTitle) ?></h2><p><?= nl2br(htmlspecialchars($settings['about_content'] ?? '')) ?></p></article></main>
<?php include __DIR__ . '/includes/footer.php'; ?>
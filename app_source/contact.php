<?php
require_once __DIR__ . '/includes/functions.php';
$settings = app_settings();
$pageTitle = $settings['contact_title'] ?? '联系客服';
$showHeaderBack = true;
$headerBackHref = 'profile.php';
$activeNav = 'profile';
include __DIR__ . '/includes/header.php';
?>
<main class="page sub-page">
    <section class="content-card contact-card">
        <h2><?= htmlspecialchars($settings['contact_title'] ?? '联系客服') ?></h2>
        <p><?= nl2br(htmlspecialchars($settings['contact_text'] ?? '请联系客服')) ?></p>
        <?php $contactWechat = trim((string)($settings['contact_wechat'] ?? '')); ?>
        <?php $contactEmail = trim((string)($settings['contact_qq'] ?? '')); ?>
        <?php if ($contactWechat !== ''): ?>
            <button data-copy="<?= htmlspecialchars($contactWechat) ?>">复制微信：<?= htmlspecialchars($contactWechat) ?></button>
        <?php endif; ?>
        <?php if ($contactEmail !== ''): ?>
            <button data-copy="<?= htmlspecialchars($contactEmail) ?>">复制邮箱：<?= htmlspecialchars($contactEmail) ?></button>
        <?php endif; ?>
    </section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
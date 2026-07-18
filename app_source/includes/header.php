<?php
require_once __DIR__ . '/functions.php';
require_app_access();
$settings = app_settings();
$pageTitle = $pageTitle ?? $settings['site_name'];
$showHeaderTitle = $showHeaderTitle ?? true;
$showHeaderBack = $showHeaderBack ?? false;
$headerBackHref = $headerBackHref ?? 'profile.php';
$activeNav = $activeNav ?? '';
$headerClass = 'phone-header' . ($activeNav === 'home' && $showHeaderTitle ? ' phone-header-home' : '');
?>
<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
    <meta name="format-detection" content="telephone=no,email=no,address=no">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= asset_with_version('css/app.css') ?>">
</head>
<body>
<div class="app">
    <header class="<?= htmlspecialchars($headerClass) ?>">
        <?php if ($showHeaderBack): ?>
            <a class="app-back-link" href="<?= htmlspecialchars($headerBackHref) ?>">‹ 返回</a>
        <?php endif; ?>
        <?php if ($showHeaderTitle): ?>
            <h1><?= htmlspecialchars($pageTitle) ?></h1>
        <?php endif; ?>
    </header>

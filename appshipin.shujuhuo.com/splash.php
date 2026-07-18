<?php require_once __DIR__ . '/includes/functions.php'; require_app_access(); $settings = app_settings(); $logoImage = brand_logo_image(); ?>
<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($settings['splash_title']) ?>启动页</title>
    <link rel="stylesheet" href="<?= asset_with_version('css/app.css') ?>">
    <meta http-equiv="refresh" content="<?= htmlspecialchars($settings['splash_delay']) ?>;url=index.php">
</head>
<body class="splash-body">
<main class="splash-screen">
    <div class="splash-logo">
        <?php if ($logoImage !== ''): ?>
            <img src="<?= htmlspecialchars($logoImage) ?>" alt="<?= htmlspecialchars($settings['splash_title']) ?> logo" style="width:100%;height:100%;object-fit:cover;display:block;">
        <?php else: ?>
            <span><?= htmlspecialchars($settings['splash_logo_text']) ?></span>
        <?php endif; ?>
    </div>
    <h1><?= htmlspecialchars($settings['splash_title']) ?></h1>
    <div class="spinner"></div>
    <div class="home-indicator"></div>
</main>
</body>
</html>

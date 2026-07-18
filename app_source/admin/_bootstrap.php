<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();

function admin_header(string $title): void
{
    $current = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
    $settings = app_settings();
    $siteName = trim((string)($settings['site_name'] ?? '轻瑜')) ?: '轻瑜';
    $menus = [
        ['index.php', '后台首页', '🏠'],
        ['settings.php', '界面配置', '🎨'],
        ['videos.php', '视频管理', '🎬'],
        ['categories.php', '头像/类型说明', '人'],
        ['packages.php', '套餐管理', '💎'],
        ['users.php', '用户管理', '👤'],
        ['orders.php', '订单流水', '🧾'],
    ];

    echo '<!doctype html><html lang="zh-CN"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . htmlspecialchars($title) . ' - ' . htmlspecialchars($siteName) . '</title><link rel="stylesheet" href="../' . htmlspecialchars(asset_with_version('css/app.css')) . '"></head><body class="admin-body"><div class="admin-layout"><aside class="admin-sidebar"><div class="admin-brand"><strong>' . htmlspecialchars($siteName) . '</strong><span>内容会员运营后台</span></div><nav class="admin-nav">';

    foreach ($menus as [$href, $label, $icon]) {
        $active = $current === $href ? ' class="active"' : '';
        echo '<a href="' . htmlspecialchars($href) . '"' . $active . '><span>' . htmlspecialchars($icon) . '</span>' . htmlspecialchars($label) . '</a>';
    }

    echo '</nav><div class="admin-sidebar-note">建议流程：先配置界面头像和套餐，再发布基础/进阶视频内容，最后查看用户与订单数据。</div></aside><main class="admin-main"><header class="admin-topbar"><div><p>当前模块</p><h1>' . htmlspecialchars($title) . '</h1></div></header><section class="admin-content">';
}

function admin_page_intro(string $title, string $description, array $tips = []): void
{
    echo '<section class="admin-panel admin-intro"><div><h2>' . htmlspecialchars($title) . '</h2><p>' . htmlspecialchars($description) . '</p></div>';
    if ($tips) {
        echo '<ul>';
        foreach ($tips as $tip) {
            echo '<li>' . htmlspecialchars($tip) . '</li>';
        }
        echo '</ul>';
    }
    echo '</section>';
}

function admin_flash(?string $message, string $type = 'success'): void
{
    if ($message) {
        echo '<div class="admin-flash ' . htmlspecialchars($type) . '">' . htmlspecialchars($message) . '</div>';
    }
}

function admin_footer(): void
{
    echo '</section></main></div></body></html>';
}

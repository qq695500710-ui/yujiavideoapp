<?php
require_once __DIR__ . '/_bootstrap.php';
ensure_front_config_schema();
ensure_video_content_schema();

$contentTypes = fixed_content_types();
$avatars = home_avatar_items();
$legacyCategories = categories();

admin_header('头像/类型说明');
admin_page_intro('首页结构说明', '截图中的“基础指导 / 进阶动作”应设计为固定内容类型，横向头像才是可运营维护的筛选入口。', [
    '基础指导：固定为大卡片列表，用于长条沉浸视频封面。',
    '进阶动作：固定为三列宫格，用于短视频动作集合。',
    '头像列表请到“界面配置”中维护；发布视频时在“视频管理”中绑定头像。',
]);
?>

<section class="admin-panel">
    <div class="admin-panel-title">
        <h2>固定内容类型</h2>
        <a href="videos.php">去发布视频</a>
    </div>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <tr><th>标识</th><th>前台文案</th><th>展示布局</th><th>用途</th></tr>
            <?php foreach ($contentTypes as $type => $meta): ?>
                <tr>
                    <td><span class="admin-badge"><?= htmlspecialchars($type) ?></span></td>
                    <td><?= htmlspecialchars($meta['label']) ?></td>
                    <td><?= htmlspecialchars($meta['layout']) ?></td>
                    <td><?= $type === 'basic' ? '首页大图视频流' : '首页三列宫格视频流' ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</section>

<section class="admin-panel">
    <div class="admin-panel-title">
        <h2>当前首页头像</h2>
        <a href="settings.php">去界面配置维护</a>
    </div>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <tr><th>ID</th><th>头像</th><th>名称</th><th>徽标</th><th>排序</th><th>状态</th></tr>
            <?php foreach ($avatars as $avatar): ?>
                <tr>
                    <td><?= (int) ($avatar['id'] ?? 0) ?></td>
                    <td><img class="admin-thumb" src="../<?= htmlspecialchars($avatar['avatar'] ?: 'assets/uploads/covers/avatar.svg') ?>" alt=""></td>
                    <td><strong><?= htmlspecialchars($avatar['name']) ?></strong></td>
                    <td><?= htmlspecialchars($avatar['badge'] ?? '') ?></td>
                    <td><?= (int) ($avatar['sort_order'] ?? 0) ?></td>
                    <td><?= !empty($avatar['status']) ? '<span class="admin-badge free">启用</span>' : '<span class="admin-badge muted">停用</span>' ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</section>

<section class="admin-panel">
    <h2>兼容数据表说明</h2>
    <p class="admin-desc">系统仍保留 <code>video_categories</code> 表用于兼容旧数据和数据库约束，但前台与后台发布流程已经改为固定内容类型。通常不需要再手动新增或删除分类。</p>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <tr><th>ID</th><th>名称</th><th>标识</th><th>排序</th></tr>
            <?php foreach ($legacyCategories as $row): ?>
                <tr>
                    <td><?= (int) $row['id'] ?></td>
                    <td><?= htmlspecialchars($row['name']) ?></td>
                    <td><?= htmlspecialchars($row['slug']) ?></td>
                    <td><?= (int) $row['sort_order'] ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</section>

<?php admin_footer(); ?>
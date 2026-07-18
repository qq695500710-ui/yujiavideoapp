<?php
require_once __DIR__ . '/includes/functions.php';
$settings = app_settings();
$pageTitle = $settings['site_name'] ?? '轻瑜';
$showHeaderTitle = true;
$activeNav = 'profile';
$user = current_user();
$menuItems = profile_menu_items((bool) $user);
$packages = vip_packages();
include __DIR__ . '/includes/header.php';
?>
<main class="page page-profile">
    <section class="profile-card">
        <div class="profile-avatar avatar" style="background-image:url('<?= htmlspecialchars(user_avatar_image($user['avatar'] ?? '')) ?>')"></div>
        <?php if ($user): ?>
            <div class="profile-info"><p><?= htmlspecialchars($user['username']) ?></p><strong><?= htmlspecialchars(mask_phone($user['phone'] ?? '')) ?></strong><?php if (is_vip($user)): ?><em>VIP到期：<?= htmlspecialchars($user['vip_expire_at']) ?></em><?php endif; ?></div>
        <?php else: ?>
            <a class="login-entry" href="login.php"><?= htmlspecialchars($settings['profile_guest_text']) ?></a>
        <?php endif; ?>
    </section>
    <section class="menu-list">
        <?php foreach ($menuItems as $item): ?>
            <?php if (($item['action'] ?? '') === 'open_vip'): ?>
                <button class="menu-item" data-open-vip><?= htmlspecialchars($item['title']) ?><?php if (!empty($item['subtitle'])): ?><small><?= htmlspecialchars($item['subtitle']) ?></small><?php endif; ?><span>›</span></button>
            <?php else: ?>
                <a class="menu-item" href="<?= htmlspecialchars(profile_menu_href($item)) ?>"><?= htmlspecialchars($item['title']) ?><?php if (!empty($item['subtitle'])): ?><small><?= htmlspecialchars($item['subtitle']) ?></small><?php endif; ?><span>›</span></a>
            <?php endif; ?>
        <?php endforeach; ?>
    </section>
</main>
<?php if ($user): ?>
    <?php render_vip_sheet($packages, $settings); ?>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>

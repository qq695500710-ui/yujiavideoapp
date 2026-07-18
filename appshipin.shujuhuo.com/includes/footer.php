<?php
$activeNav = $activeNav ?? 'home';
$homeIcon = trim(app_setting('nav_home_icon', '☕')) ?: '☕';
$homeLabel = trim(app_setting('nav_home_label', '休息区')) ?: '休息区';
$profileIcon = trim(app_setting('nav_profile_icon', '♡')) ?: '♡';
$profileLabel = trim(app_setting('nav_profile_label', '个人中心')) ?: '个人中心';
?>
    <nav class="bottom-nav">
        <a class="<?= $activeNav === 'home' ? 'active' : '' ?>" href="index.php"><b><?= htmlspecialchars($homeIcon) ?></b><span><?= htmlspecialchars($homeLabel) ?></span></a>
        <a class="<?= $activeNav === 'profile' ? 'active' : '' ?>" href="profile.php"><b><?= htmlspecialchars($profileIcon) ?></b><span><?= htmlspecialchars($profileLabel) ?></span></a>
    </nav>
</div>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>

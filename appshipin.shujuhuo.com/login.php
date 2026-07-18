<?php
session_start();
require_once __DIR__ . '/includes/functions.php';

function random_english_username(int $length = 8): string
{
    $letters = 'abcdefghijklmnopqrstuvwxyz';
    $maxIndex = strlen($letters) - 1;
    $username = '';
    for ($i = 0; $i < $length; $i++) {
        $username .= $letters[random_int(0, $maxIndex)];
    }
    return $username;
}

$error = '';
$redirectTarget = $_POST['redirect'] ?? ($_GET['redirect'] ?? '');
$isAdminLogin = $redirectTarget === 'admin';
$pageMode = (($_POST['mode'] ?? $_GET['mode'] ?? 'login') === 'register') ? 'register' : 'login';
$settings = app_settings();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $phone = trim($_POST['phone'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $normalizedPassword = trim($password);
        $mode = $_POST['mode'] ?? 'login';
        $redirect = $_POST['redirect'] ?? ($_GET['redirect'] ?? '');
        if ($phone === '' || $normalizedPassword === '') {
            throw new RuntimeException('请输入手机号和密码');
        }
        $stmt = db()->prepare('SELECT * FROM users WHERE phone = ? LIMIT 1');
        $stmt->execute([$phone]);
        $user = $stmt->fetch();
        if ($mode === 'register') {
            if ($user) {
                throw new RuntimeException('手机号已注册，请直接登录');
            }
            $username = random_english_username(8);
            $hash = password_hash($normalizedPassword, PASSWORD_DEFAULT);
            $stmt = db()->prepare('INSERT INTO users (username, phone, password, avatar) VALUES (?, ?, ?, ?)');
            $stmt->execute([$username, $phone, $hash, default_user_avatar_image()]);
            $_SESSION['user_id'] = (int)db()->lastInsertId();
        } else {
            $verified = false;
            if ($user) {
                $storedPassword = (string)($user['password'] ?? '');
                $verified = password_verify($password, $storedPassword)
                    || ($normalizedPassword !== $password && password_verify($normalizedPassword, $storedPassword));
                if (!$verified && $storedPassword !== '' && $storedPassword[0] !== '$' && hash_equals($storedPassword, $normalizedPassword)) {
                    $verified = true;
                    db()->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($normalizedPassword, PASSWORD_DEFAULT), $user['id']]);
                }
            }
            if (!$user || !$verified) {
                throw new RuntimeException('手机号或密码错误');
            }
            $_SESSION['user_id'] = (int)$user['id'];
        }
        if ($redirect === 'admin' && !current_user_is_admin()) {
            unset($_SESSION['user_id']);
            throw new RuntimeException('当前账号不是管理员，请使用安装时创建的管理员账号登录');
        }
        header('Location: ' . ($redirect === 'admin' ? 'admin/index.php' : 'profile.php'));
        exit;
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
$siteName = $settings['site_name'] ?? '轻瑜';
$loginPageTitle = trim((string)($settings['login_page_title'] ?? '登录')) ?: '登录';
$loginPageHeading = trim((string)($settings['login_page_heading'] ?? ('登录' . $siteName))) ?: ('登录' . $siteName);
$loginSubmitText = trim((string)($settings['login_page_submit_text'] ?? '立即登录')) ?: '立即登录';
$loginSwitchText = trim((string)($settings['login_page_switch_text'] ?? '注册账号')) ?: '注册账号';
$loginSwitchText = $loginSwitchText === '注册这里' ? '注册账号' : $loginSwitchText;
$loginTip = trim((string)($settings['login_page_tip'] ?? '请妥善保管账号密码，会员权益将绑定到当前手机号。')) ?: '请妥善保管账号密码，会员权益将绑定到当前手机号。';
$registerPageTitle = trim((string)($settings['register_page_title'] ?? '注册')) ?: '注册';
$registerPageHeading = trim((string)($settings['register_page_heading'] ?? ('注册' . $siteName))) ?: ('注册' . $siteName);
$registerSubmitText = trim((string)($settings['register_page_submit_text'] ?? '立即注册')) ?: '立即注册';
$registerSwitchText = trim((string)($settings['register_page_switch_text'] ?? '返回登录')) ?: '返回登录';
$registerTip = trim((string)($settings['register_page_tip'] ?? $loginTip)) ?: $loginTip;
$phonePlaceholder = trim((string)($settings['login_phone_placeholder'] ?? '请输入手机号')) ?: '请输入手机号';
$passwordPlaceholder = trim((string)($settings['login_password_placeholder'] ?? '请输入密码')) ?: '请输入密码';
$adminLoginPageTitle = trim((string)($settings['admin_login_page_title'] ?? '管理员登录')) ?: '管理员登录';
$adminLoginHeading = trim((string)($settings['admin_login_heading'] ?? ($siteName . '后台登录'))) ?: ($siteName . '后台登录');
$adminLoginDescription = trim((string)($settings['admin_login_description'] ?? '请使用安装时创建的管理员手机号和密码登录。后台入口不受 APP 门禁影响，可直接在电脑浏览器打开。')) ?: '请使用安装时创建的管理员手机号和密码登录。后台入口不受 APP 门禁影响，可直接在电脑浏览器打开。';
$adminLoginButtonText = trim((string)($settings['admin_login_button_text'] ?? '登录后台')) ?: '登录后台';
$adminLoginPhonePlaceholder = trim((string)($settings['admin_login_phone_placeholder'] ?? '管理员手机号')) ?: '管理员手机号';
$adminLoginPasswordPlaceholder = trim((string)($settings['admin_login_password_placeholder'] ?? '管理员密码')) ?: '管理员密码';
$adminLoginTip = trim((string)($settings['admin_login_tip'] ?? '如果忘记管理员账号，请到数据库 users 表确认 is_admin=1 的用户。')) ?: '如果忘记管理员账号，请到数据库 users 表确认 is_admin=1 的用户。';
$adminLoginLogoImage = admin_login_logo_image();
$loginLogoImage = brand_logo_image();
$isRegisterPage = $pageMode === 'register';
$pageTitle = $isRegisterPage ? $registerPageTitle : $loginPageTitle;
$activeNav = 'profile';
if ($isAdminLogin) {
    ?>
    <!doctype html>
    <html lang="zh-CN">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= htmlspecialchars($adminLoginPageTitle) ?> - <?= htmlspecialchars($siteName) ?></title>
        <style>
            * { box-sizing: border-box; }
            body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #15161a; color: #fff; font-family: -apple-system, BlinkMacSystemFont, "PingFang SC", "Microsoft YaHei", sans-serif; }
            .admin-login-card { width: 100%; max-width: 420px; padding: 34px 30px; border-radius: 24px; background: #202126; box-shadow: 0 24px 60px rgba(0,0,0,.35); border: 1px solid rgba(255,255,255,.08); }
            .admin-login-logo { width: 82px; height: 82px; margin: 0 auto 16px; border-radius: 24px; background: linear-gradient(135deg,#57159a,#fb7a45); display: grid; place-items: center; overflow: hidden; box-shadow: 0 16px 38px rgba(0,0,0,.32); font-size: 34px; font-weight: 900; }
            .admin-login-logo img { width: 100%; height: 100%; object-fit: cover; display: block; }
            .admin-login-card h1 { margin: 0 0 8px; font-size: 28px; }
            .admin-login-card p { margin: 0 0 22px; color: #9da0a6; line-height: 1.7; }
            .admin-login-card input { width: 100%; height: 48px; margin-bottom: 14px; padding: 0 14px; border: 1px solid #343741; border-radius: 14px; background: #15161a; color: #fff; font-size: 16px; outline: none; }
            .admin-login-card input:focus { border-color: #6857ff; }
            .admin-login-card button { width: 100%; height: 50px; border: 0; border-radius: 15px; background: #5650a8; color: #fff; font-size: 17px; font-weight: 700; cursor: pointer; }
            .admin-login-card button:hover { background: #655ee8; }
            .form-error { margin-bottom: 14px; padding: 12px 14px; border-radius: 12px; background: rgba(255,76,76,.14); color: #ff9a9a; }
            .admin-login-tip { margin-top: 18px !important; font-size: 13px; }
        </style>
    </head>
    <body>
        <form class="admin-login-card" method="post">
            <div class="admin-login-logo">
                <?php if ($adminLoginLogoImage !== ''): ?>
                    <img src="<?= htmlspecialchars($adminLoginLogoImage) ?>" alt="<?= htmlspecialchars($adminLoginHeading) ?> logo">
                <?php else: ?>
                    <?= htmlspecialchars(trim((string)($settings['splash_logo_text'] ?? 'F')) ?: 'F') ?>
                <?php endif; ?>
            </div>
            <h1><?= htmlspecialchars($adminLoginHeading) ?></h1>
            <p><?= nl2br(htmlspecialchars($adminLoginDescription)) ?></p>
            <?php if ($error): ?><div class="form-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <input type="hidden" name="redirect" value="admin">
            <input name="phone" placeholder="<?= htmlspecialchars($adminLoginPhonePlaceholder) ?>" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" autocomplete="username">
            <input name="password" type="password" placeholder="<?= htmlspecialchars($adminLoginPasswordPlaceholder) ?>" autocomplete="current-password">
            <button name="mode" value="login" type="submit"><?= htmlspecialchars($adminLoginButtonText) ?></button>
            <p class="admin-login-tip"><?= nl2br(htmlspecialchars($adminLoginTip)) ?></p>
        </form>
    </body>
    </html>
    <?php
    exit;
}
include __DIR__ . '/includes/header.php';
?>
<main class="page login-page">
    <form class="login-form" method="post">
        <div class="login-form-logo">
            <?php if ($loginLogoImage !== ''): ?>
                <img src="<?= htmlspecialchars($loginLogoImage) ?>" alt="<?= htmlspecialchars($siteName) ?> logo">
            <?php else: ?>
                <?= htmlspecialchars(trim((string)($settings['splash_logo_text'] ?? 'F')) ?: 'F') ?>
            <?php endif; ?>
        </div>
        <h2><?= htmlspecialchars($isRegisterPage ? $registerPageHeading : $loginPageHeading) ?></h2>
        <?php if ($error): ?><div class="form-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <input type="hidden" name="redirect" value="<?= htmlspecialchars($_GET['redirect'] ?? $_POST['redirect'] ?? '') ?>">
        <input type="hidden" name="mode" value="<?= htmlspecialchars($pageMode) ?>">
        <input name="phone" placeholder="<?= htmlspecialchars($phonePlaceholder) ?>" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
        <input name="password" type="password" placeholder="<?= htmlspecialchars($passwordPlaceholder) ?>">
        <button type="submit"><?= htmlspecialchars($isRegisterPage ? $registerSubmitText : $loginSubmitText) ?></button>
        <?php if ($isRegisterPage): ?>
            <a class="confirm-link ghost-btn" href="login.php"><?= htmlspecialchars($registerSwitchText) ?></a>
            <p><?= htmlspecialchars($registerTip) ?></p>
        <?php else: ?>
            <a class="confirm-link ghost-btn" href="login.php?mode=register"><?= htmlspecialchars($loginSwitchText) ?></a>
            <p><?= htmlspecialchars($loginTip) ?></p>
        <?php endif; ?>
    </form>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>

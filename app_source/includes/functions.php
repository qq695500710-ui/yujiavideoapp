<?php
require_once __DIR__ . '/db.php';

function start_session_once(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function asset(string $path): string
{
    return 'assets/' . ltrim($path, '/');
}

function asset_with_version(string $path): string
{
    $relativePath = 'assets/' . ltrim($path, '/');
    $absolutePath = QINGYU_ROOT . '/' . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
    if (!is_file($absolutePath)) {
        return $relativePath;
    }
    return $relativePath . '?v=' . filemtime($absolutePath);
}

function front_config_defaults(): array
{
    return [
        'site_name' => '轻瑜',
        'splash_title' => '轻瑜',
        'splash_logo_text' => 'F',
        'site_logo_image' => '',
        'admin_login_logo_image' => '',
        'default_user_avatar_image' => 'assets/uploads/covers/avatar.svg',
        'splash_delay' => '1.5',
        'notice_icon' => '♡',
        'notice_text' => '会员视频享全免！永久会员限时优惠中',
        'home_empty_icon' => '⚙️',
        'home_basic_tab' => '基础指导',
        'home_advanced_tab' => '进阶动作',
        'nav_home_icon' => '☕',
        'nav_home_label' => '休息区',
        'nav_profile_icon' => '♡',
        'nav_profile_label' => '个人中心',
        'vip_rights_title' => 'VIP权益',
        'vip_rights_text' => '购买成功当天即时生效，生效时间1天内可享受VIP会员优惠，一次购买，不存在自动续费，购买成功可免费观看、无损音质、高清画质。',
        'vip_agreement_title' => '会员服务协议',
        'vip_agreement_content' => "购买会员即视为您已阅读并同意本协议。\n会员权益在支付成功后即时生效，到期后自动失效，不存在自动续费。\n如因平台服务调整导致权益说明更新，将以当前平台展示内容为准。",
        'profile_guest_text' => '点击去登录',
        'profile_coin_label' => '瑜伽币',
        'profile_coin_value' => '0',
        'announcement_title' => '重要公告',
        'announcement_content' => "欢迎使用轻瑜。会员视频开通后即可观看，购买成功后不自动续费。\n如遇播放或登录问题，请联系在线客服。",
        'contact_title' => '联系客服',
        'contact_wechat' => 'qingyu_service',
        'contact_qq' => 'service@example.com',
        'contact_text' => '工作时间 09:00-22:00，请复制客服方式添加咨询。',
        'login_page_title' => '登录',
        'login_page_heading' => '登录轻瑜',
        'login_page_submit_text' => '立即登录',
        'login_page_switch_text' => '注册账号',
        'login_page_tip' => '请妥善保管账号密码，会员权益将绑定到当前手机号。',
        'login_phone_placeholder' => '请输入手机号',
        'login_password_placeholder' => '请输入密码',
        'register_page_title' => '注册',
        'register_page_heading' => '注册轻瑜',
        'register_page_submit_text' => '立即注册',
        'register_page_switch_text' => '返回登录',
        'register_page_tip' => '请妥善保管账号密码，会员权益将绑定到当前手机号。',
        'admin_login_page_title' => '管理员登录',
        'admin_login_heading' => '轻瑜后台登录',
        'admin_login_description' => '请使用安装时创建的管理员手机号和密码登录。后台入口不受 APP 门禁影响，可直接在电脑浏览器打开。',
        'admin_login_button_text' => '登录后台',
        'admin_login_phone_placeholder' => '管理员手机号',
        'admin_login_password_placeholder' => '管理员密码',
        'admin_login_tip' => '如果忘记管理员账号，请到数据库 users 表确认 is_admin=1 的用户。',
        'privacy_title' => '隐私政策',
        'privacy_content' => '我们仅收集登录、购买、学习记录等必要信息，用于账号识别、会员权益和内容服务。',
        'about_title' => '关于轻瑜',
        'about_content' => '轻瑜是一个移动端风格的视频学习平台，支持课程分类、会员权益、个人中心与内容管理。',
        'hupijiao_gateway' => 'https://api.xunhupay.com/payment/do.html',
        'hupijiao_query_gateway' => 'https://api.xunhupay.com/payment/query.html',
        'hupijiao_appid' => '',
        'hupijiao_appsecret' => '',
        'hupijiao_payment' => 'wechat',
        'app_access_key' => 'yunqiyu-app-entry',
        'app_access_cookie_days' => '365',
        'app_access_denied_message' => '请下载官方APP后，从APP内打开访问。',
        'app_access_page_title' => '请下载轻瑜APP',
        'app_access_page_subtitle' => '当前页面仅支持从官方APP内访问，请使用系统浏览器下载后进入。',
        'app_android_qr_image' => '',
        'app_ios_qr_image' => '',
        'app_android_label' => '下载安卓APP',
        'app_ios_label' => '下载苹果APP',
    ];
}

function ensure_admin_schema(?PDO $pdo = null): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    $pdo = $pdo ?: db();
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'mysql') {
        $dbName = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $stmt->execute([$dbName, 'users', 'is_admin']);
        if ((int) $stmt->fetchColumn() === 0) {
            $pdo->exec('ALTER TABLE users ADD COLUMN is_admin TINYINT DEFAULT 0');
        }
    } else {
        $hasColumn = false;
        foreach ($pdo->query('PRAGMA table_info(users)')->fetchAll() as $field) {
            if (($field['name'] ?? '') === 'is_admin') {
                $hasColumn = true;
                break;
            }
        }
        if (!$hasColumn) {
            $pdo->exec('ALTER TABLE users ADD COLUMN is_admin INTEGER DEFAULT 0');
        }
    }

    $adminCount = (int) $pdo->query('SELECT COUNT(*) FROM users WHERE is_admin = 1')->fetchColumn();
    if ($adminCount === 0) {
        $firstUserId = (int) $pdo->query('SELECT id FROM users ORDER BY id ASC LIMIT 1')->fetchColumn();
        if ($firstUserId > 0) {
            $stmt = $pdo->prepare('UPDATE users SET is_admin = 1 WHERE id = ?');
            $stmt->execute([$firstUserId]);
        }
    }
}

function ensure_front_config_schema(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    try {
        $pdo = db();
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $idType = $driver === 'mysql' ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
        $insertIgnore = $driver === 'mysql'
            ? 'INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES (?, ?)'
            : 'INSERT OR IGNORE INTO site_settings (setting_key, setting_value) VALUES (?, ?)';

        $pdo->exec("CREATE TABLE IF NOT EXISTS site_settings (setting_key VARCHAR(80) PRIMARY KEY, setting_value TEXT)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS home_avatar_items (id {$idType}, name VARCHAR(50) NOT NULL, avatar VARCHAR(255), badge VARCHAR(20), sort_order INTEGER DEFAULT 0, status INTEGER DEFAULT 1)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS profile_menu_items (id {$idType}, title VARCHAR(50) NOT NULL, subtitle VARCHAR(120), url VARCHAR(255) DEFAULT '#', action VARCHAR(50), visibility VARCHAR(20) DEFAULT 'all', sort_order INTEGER DEFAULT 0, status INTEGER DEFAULT 1)");

        ensure_video_content_schema($pdo);

        $defaults = front_config_defaults();
        $stmt = $pdo->prepare($insertIgnore);
        foreach ($defaults as $key => $value) {
            $stmt->execute([$key, $value]);
        }
        $pdo->prepare("UPDATE site_settings SET setting_value = ? WHERE setting_key = ? AND setting_value = ?")->execute(['注册账号', 'login_page_switch_text', '注册这里']);
        $pdo->prepare("UPDATE site_settings SET setting_value = ? WHERE setting_key = ? AND setting_value = ?")->execute(['yunqiyu-app-entry', 'app_access_key', 'qingyu-app-entry']);
        $pdo->prepare("UPDATE site_settings SET setting_value = ? WHERE setting_key = ? AND setting_value = ?")->execute(['当前页面仅支持从官方APP内访问，请使用系统浏览器下载后进入。', 'app_access_page_subtitle', '当前页面仅支持从官方APP内访问，请扫码下载安装后进入。']);
        $pdo->prepare("UPDATE site_settings SET setting_value = ? WHERE setting_key = ? AND setting_value = ?")->execute(['下载安卓APP', 'app_android_label', '安卓APP下载']);
        $pdo->prepare("UPDATE site_settings SET setting_value = ? WHERE setting_key = ? AND setting_value = ?")->execute(['下载苹果APP', 'app_ios_label', '苹果APP下载']);

        $count = (int) $pdo->query('SELECT COUNT(*) FROM home_avatar_items')->fetchColumn();
        if ($count === 0) {
            $stmt = $pdo->prepare('INSERT INTO home_avatar_items (name, avatar, badge, sort_order, status) VALUES (?, ?, ?, ?, 1)');
            $items = [
                ['🧊 🧊', 'assets/uploads/covers/avatar.svg', '', 1],
                ['小🐷', 'assets/uploads/covers/avatar.svg', '', 2],
                ['鱼鱼', 'assets/uploads/covers/avatar.svg', '', 3],
                ['苏苏', 'assets/uploads/covers/avatar.svg', '', 4],
                ['米娜', 'assets/uploads/covers/avatar.svg', '', 5],
            ];
            foreach ($items as $item) {
                $stmt->execute($item);
            }
        }

        $count = (int) $pdo->query('SELECT COUNT(*) FROM profile_menu_items')->fetchColumn();
        if ($count === 0) {
            $stmt = $pdo->prepare('INSERT INTO profile_menu_items (title, subtitle, url, action, visibility, sort_order, status) VALUES (?, ?, ?, ?, ?, ?, 1)');
            $items = [
                ['购买会员', '点击打开查看更多优惠活动', '#', 'open_vip', 'user', 1],
                ['已学习', '', 'learned.php', '', 'user', 2],
                ['账号设置', '', 'account.php', '', 'user', 3],
                ['重要公告', '', 'announcement.php', '', 'all', 4],
                ['联系客服', '', 'contact.php', '', 'all', 5],
                ['设置', '', 'settings.php', '', 'all', 6],
            ];
            foreach ($items as $item) {
                $stmt->execute($item);
            }
        }

        $defaultMenuUrls = [
            '已学习' => 'learned.php',
            '账号设置' => 'account.php',
            '重要公告' => 'announcement.php',
            '联系客服' => 'contact.php',
            '设置' => 'settings.php',
        ];
        $stmt = $pdo->prepare("UPDATE profile_menu_items SET url = ? WHERE title = ? AND (url IS NULL OR url = '' OR url = '#')");
        foreach ($defaultMenuUrls as $title => $url) {
            $stmt->execute([$url, $title]);
        }
    } catch (Throwable $e) {
        // Front configuration is optional; pages fall back to hard-coded defaults.
    }
}

function ensure_video_content_schema(?PDO $pdo = null): void
{
    $pdo = $pdo ?: db();
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

    if ($driver === 'mysql') {
        $dbName = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $hasColumn = function (string $table, string $column) use ($stmt, $dbName): bool {
            $stmt->execute([$dbName, $table, $column]);
            return (int) $stmt->fetchColumn() > 0;
        };
    } else {
        $hasColumn = function (string $table, string $column) use ($pdo): bool {
            foreach ($pdo->query("PRAGMA table_info({$table})")->fetchAll() as $field) {
                if (($field['name'] ?? '') === $column) {
                    return true;
                }
            }
            return false;
        };
    }

    if (!$hasColumn('videos', 'content_type')) {
        $pdo->exec("ALTER TABLE videos ADD COLUMN content_type VARCHAR(20) DEFAULT 'basic'");
    }
    if (!$hasColumn('videos', 'avatar_item_id')) {
        $pdo->exec('ALTER TABLE videos ADD COLUMN avatar_item_id INTEGER NULL');
    }

    $pdo->exec("UPDATE videos SET content_type = 'basic' WHERE content_type IS NULL OR content_type = ''");
    try {
        $pdo->exec("UPDATE videos SET content_type = (SELECT slug FROM video_categories WHERE video_categories.id = videos.category_id LIMIT 1) WHERE content_type IN ('basic','advanced') AND category_id IN (SELECT id FROM video_categories)");
    } catch (Throwable $e) {
    }
}

function fixed_content_types(): array
{
    return [
        'basic' => ['label' => app_setting('home_basic_tab', '基础指导'), 'layout' => 'large'],
        'advanced' => ['label' => app_setting('home_advanced_tab', '进阶动作'), 'layout' => 'grid'],
    ];
}

function normalize_content_type(string $type): string
{
    return array_key_exists($type, fixed_content_types()) ? $type : 'basic';
}

function category_id_for_content_type(string $type): int
{
    $type = normalize_content_type($type);
    try {
        $stmt = db()->prepare('SELECT id FROM video_categories WHERE slug = ? LIMIT 1');
        $stmt->execute([$type]);
        $id = (int) $stmt->fetchColumn();
        if ($id > 0) {
            return $id;
        }
        $label = fixed_content_types()[$type]['label'];
        db()->prepare('INSERT INTO video_categories (name, slug, sort_order) VALUES (?, ?, ?)')->execute([$label, $type, $type === 'basic' ? 1 : 2]);
        return (int) db()->lastInsertId();
    } catch (Throwable $e) {
        return $type === 'basic' ? 1 : 2;
    }
}

function app_setting(string $key, ?string $fallback = null): string
{
    $defaults = front_config_defaults();
    $fallback = $fallback ?? ($defaults[$key] ?? '');
    try {
        ensure_front_config_schema();
        $stmt = db()->prepare('SELECT setting_value FROM site_settings WHERE setting_key = ? LIMIT 1');
        $stmt->execute([$key]);
        $value = $stmt->fetchColumn();
        return $value !== false ? (string) $value : $fallback;
    } catch (Throwable $e) {
        return $fallback;
    }
}

function app_settings(): array
{
    $settings = front_config_defaults();
    try {
        ensure_front_config_schema();
        foreach (db()->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll() as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    } catch (Throwable $e) {
    }
    return $settings;
}

function app_setting_image(string $key, string $fallback = ''): string
{
    return trim(app_setting($key, $fallback));
}

function brand_logo_image(): string
{
    return app_setting_image('site_logo_image', '');
}

function admin_login_logo_image(): string
{
    $image = app_setting_image('admin_login_logo_image', '');
    return $image !== '' ? $image : brand_logo_image();
}

function default_user_avatar_image(): string
{
    return app_setting_image('default_user_avatar_image', 'assets/uploads/covers/avatar.svg') ?: 'assets/uploads/covers/avatar.svg';
}

function user_avatar_image(?string $avatar = ''): string
{
    $avatar = trim((string) $avatar);
    return $avatar !== '' ? $avatar : default_user_avatar_image();
}

function current_request_path(): string
{
    return str_replace('\\', '/', parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
}

function app_public_url(string $path): string
{
    $path = ltrim($path, '/');
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    if ($base === '/' || $base === '.') {
        $base = '';
    }
    return $scheme . '://' . $host . $base . '/' . $path;
}

function app_qr_image_url(string $url): string
{
    return 'https://api.qrserver.com/v1/create-qr-code/?size=260x260&margin=10&data=' . rawurlencode($url);
}

function app_valid_qr_image_or_fallback(string $image, string $fallback): string
{
    $image = trim($image);
    if ($image === '') {
        return $fallback;
    }
    $path = strtolower((string) parse_url($image, PHP_URL_PATH));
    if (preg_match('/\.(apk|mobileconfig|ipa)(\?.*)?$/i', $path)) {
        return $fallback;
    }
    return $image;
}

function is_app_access_exempt_path(?string $path = null): bool
{
    $path = $path ?? current_request_path();
    $base = basename($path);
    if (strpos($path, '/admin/') !== false || strpos($path, '/assets/') !== false || strpos($path, '/app/') !== false) {
        return true;
    }
    return in_array($base, [
        'install.php',
        'ios_install.php',
        'ios_profile.php',
        'payment_notify.php',
    ], true);
}

function app_access_cookie_name(): string
{
    return 'qy_app_access';
}

function app_access_signature(string $key): string
{
    return hash_hmac('sha256', 'qingyu-app-access', $key);
}

function issue_app_access_cookie(string $key): void
{
    $days = max(1, (int) app_setting('app_access_cookie_days', '365'));
    setcookie(app_access_cookie_name(), app_access_signature($key), [
        'expires' => time() + $days * 86400,
        'path' => '/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $_COOKIE[app_access_cookie_name()] = app_access_signature($key);
}

function has_app_access(): bool
{
    $key = trim(app_setting('app_access_key', ''));
    if ($key === '') {
        return false;
    }
    $cookie = (string)($_COOKIE[app_access_cookie_name()] ?? '');
    return $cookie !== '' && hash_equals(app_access_signature($key), $cookie);
}

function require_app_access(): void
{
    if (is_app_access_exempt_path()) {
        return;
    }
    $key = trim(app_setting('app_access_key', ''));
    $incoming = trim((string)($_GET['app_key'] ?? $_GET['app_token'] ?? ''));
    if ($key !== '' && $incoming !== '' && hash_equals($key, $incoming)) {
        issue_app_access_cookie($key);
        $clean = strtok($_SERVER['REQUEST_URI'] ?? '/', '?') ?: '/';
        $query = $_GET;
        unset($query['app_key'], $query['app_token']);
        if ($query) {
            $clean .= '?' . http_build_query($query);
        }
        header('Location: ' . $clean, true, 302);
        exit;
    }
    if (has_app_access()) {
        return;
    }
    http_response_code(403);
    $title = app_setting('app_access_page_title', '请下载轻瑜APP');
    $subtitle = app_setting('app_access_page_subtitle', '当前页面仅支持从官方APP内访问，请使用系统浏览器下载后进入。');
    $message = app_setting('app_access_denied_message', '请下载官方APP后，从APP内打开访问。');
    $logoImage = brand_logo_image();
    $logoText = trim(app_setting('splash_logo_text', 'F')) ?: 'F';
    $androidDownloadUrl = app_public_url('app/yun.apk');
    $iosDownloadUrl = app_public_url('ios_install.php');
    $androidLabel = app_setting('app_android_label', '下载安卓APP');
    $iosLabel = app_setting('app_ios_label', '下载苹果APP');
    $renderDownloadButton = function (string $label, string $downloadUrl, string $type): void {
        ?>
        <a class="download-btn" href="<?= htmlspecialchars($downloadUrl) ?>" data-download-type="<?= htmlspecialchars($type) ?>" data-download-url="<?= htmlspecialchars($downloadUrl) ?>"><?= htmlspecialchars($label) ?></a>
        <?php
    };
    ?>
    <!doctype html>
    <html lang="zh-CN">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <title><?= htmlspecialchars($title) ?></title>
        <style>
            *{box-sizing:border-box}
            body{margin:0;background:linear-gradient(180deg,#f1e6d8,#eadbcb);color:#2f2a26;font-family:-apple-system,BlinkMacSystemFont,"PingFang SC","Microsoft YaHei",sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:28px 18px}
            .app-gate{width:100%;max-width:430px;text-align:center}
            .logo{width:82px;height:82px;margin:0 auto 18px;border-radius:24px;background:linear-gradient(135deg,#28314e,#aa2b3a);display:grid;place-items:center;font-size:34px;font-weight:900;color:#f1e6d8;box-shadow:0 16px 38px rgba(40,49,78,.22);overflow:hidden}
            .logo img{width:100%;height:100%;object-fit:cover;display:block}
            h1{margin:0 0 10px;font-size:26px;letter-spacing:.5px;color:#28314e}
            .sub{margin:0 auto 22px;color:#7a6e65;font-size:15px;line-height:1.8;max-width:340px}
            .download-wrap{display:grid;grid-template-columns:1fr 1fr;gap:14px}
            .download-btn{display:grid;place-items:center;min-height:56px;padding:0 14px;border-radius:18px;background:#28314e;color:#f7eee4;text-decoration:none;font-size:15px;font-weight:800;border:1px solid rgba(40,49,78,.14);box-shadow:0 12px 28px rgba(40,49,78,.12)}
            .download-btn[data-download-type="ios"]{background:#aa2b3a}
            .open-browser-mask{position:fixed;inset:0;display:none;align-items:flex-start;justify-content:center;padding:20px 16px;background:rgba(40,49,78,.72);z-index:20}
            .open-browser-mask.show{display:flex}
            .open-browser-card{width:100%;max-width:430px;padding:18px 16px 16px;border-radius:20px;background:#f7eee4;color:#28314e;border:1px solid rgba(40,49,78,.12);box-shadow:0 18px 40px rgba(0,0,0,.18);text-align:left;line-height:1.85}
            .open-browser-card strong{display:block;margin-bottom:8px;color:#aa2b3a;font-size:17px}
            .open-browser-card em{display:block;margin-bottom:10px;color:#28314e;font-style:normal;font-size:13px;font-weight:700}
            .open-browser-card p{margin:0;color:#5f564f;font-size:14px}
            .open-browser-close{margin-top:14px;display:inline-grid;place-items:center;min-width:96px;height:40px;padding:0 16px;border:0;border-radius:999px;background:#28314e;color:#f7eee4;font-size:14px;font-weight:800;cursor:pointer}
            .tip{margin:18px auto 0;color:#7a6e65;font-size:13px;line-height:1.7}
            @media (max-width:360px){.download-wrap{grid-template-columns:1fr}}
        </style>
    </head>
    <body>
    <main class="app-gate">
        <div class="logo">
            <?php if ($logoImage !== ''): ?>
                <img src="<?= htmlspecialchars($logoImage) ?>" alt="<?= htmlspecialchars($title) ?> logo">
            <?php else: ?>
                <?= htmlspecialchars($logoText) ?>
            <?php endif; ?>
        </div>
        <h1><?= htmlspecialchars($title) ?></h1>
        <p class="sub"><?= nl2br(htmlspecialchars($subtitle)) ?></p>
        <div class="download-wrap">
            <?php $renderDownloadButton($androidLabel, $androidDownloadUrl, 'android'); ?>
            <?php $renderDownloadButton($iosLabel, $iosDownloadUrl, 'ios'); ?>
        </div>
        <p class="tip"><?= nl2br(htmlspecialchars($message)) ?></p>
        <section class="open-browser-mask" id="openBrowserMask" aria-hidden="true">
            <div class="open-browser-card">
                <strong>请使用系统浏览器打开</strong>
                <em>当前是在微信或 QQ 内打开</em>
                <p>下载可能被拦截。请点击右上角菜单，选择“在浏览器打开”或“使用默认浏览器打开”后，再返回继续下载。</p>
                <button type="button" class="open-browser-close" id="openBrowserClose">我知道了</button>
            </div>
        </section>
        <script>
            (function () {
                var ua = navigator.userAgent || '';
                var inWechat = /MicroMessenger/i.test(ua);
                var inQQ = /QQ\//i.test(ua) && !/MQQBrowser/i.test(ua);
                var blocked = inWechat || inQQ;
                var mask = document.getElementById('openBrowserMask');
                var close = document.getElementById('openBrowserClose');
                var showMask = function () {
                    if (!mask) return;
                    mask.classList.add('show');
                    mask.setAttribute('aria-hidden', 'false');
                };
                var hideMask = function () {
                    if (!mask) return;
                    mask.classList.remove('show');
                    mask.setAttribute('aria-hidden', 'true');
                };
                document.querySelectorAll('[data-download-url]').forEach(function (link) {
                    link.addEventListener('click', function (event) {
                        if (!blocked) {
                            return;
                        }
                        event.preventDefault();
                        showMask();
                    });
                });
                close && close.addEventListener('click', hideMask);
                mask && mask.addEventListener('click', function (event) {
                    if (event.target === mask) {
                        hideMask();
                    }
                });
            })();
        </script>
    </main>
    </body>
    </html>
    <?php
    exit;
}

function home_avatar_items(): array
{
    try {
        ensure_front_config_schema();
        $items = db()->query('SELECT * FROM home_avatar_items WHERE status = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
        return $items ?: demo_avatars();
    } catch (Throwable $e) {
        return demo_avatars();
    }
}

function profile_menu_items(bool $loggedIn): array
{
    try {
        ensure_front_config_schema();
        $visibility = $loggedIn ? ['all', 'user'] : ['all', 'guest'];
        $stmt = db()->prepare('SELECT * FROM profile_menu_items WHERE status = 1 AND visibility IN (?, ?) ORDER BY sort_order ASC, id ASC');
        $stmt->execute($visibility);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function profile_menu_href(array $item): string
{
    $url = trim((string)($item['url'] ?? ''));
    if ($url !== '' && $url !== '#') {
        return $url;
    }
    $map = [
        '已学习' => 'learned.php',
        '账号设置' => 'account.php',
        '重要公告' => 'announcement.php',
        '联系客服' => 'contact.php',
        '设置' => 'settings.php',
    ];
    return $map[(string)($item['title'] ?? '')] ?? '#';
}

function learned_videos(int $userId): array
{
    try {
        ensure_video_content_schema();
        $stmt = db()->prepare('SELECT sr.*, v.title, v.cover, v.duration, v.content_type FROM study_records sr INNER JOIN videos v ON v.id = sr.video_id WHERE sr.user_id = ? ORDER BY sr.updated_at DESC, sr.id DESC');
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function record_study(int $userId, int $videoId): void
{
    try {
        $driver = db()->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'mysql') {
            db()->prepare('INSERT INTO study_records (user_id, video_id, progress) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE progress = GREATEST(progress, 1), updated_at = CURRENT_TIMESTAMP')->execute([$userId, $videoId]);
            return;
        }
        $stmt = db()->prepare('SELECT id FROM study_records WHERE user_id = ? AND video_id = ? LIMIT 1');
        $stmt->execute([$userId, $videoId]);
        $id = (int)$stmt->fetchColumn();
        if ($id > 0) {
            db()->prepare('UPDATE study_records SET progress = CASE WHEN progress < 1 THEN 1 ELSE progress END, updated_at = CURRENT_TIMESTAMP WHERE id = ?')->execute([$id]);
        } else {
            db()->prepare('INSERT INTO study_records (user_id, video_id, progress) VALUES (?, ?, 1)')->execute([$userId, $videoId]);
        }
    } catch (Throwable $e) {
    }
}

function current_user(): ?array
{
    start_session_once();
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    try {
        $stmt = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        if (!$user) {
            unset($_SESSION['user_id']);
            return null;
        }
        return $user;
    } catch (Throwable $e) {
        return null;
    }
}

function current_user_is_admin(): bool
{
    try {
        ensure_admin_schema();
    } catch (Throwable $e) {
        return false;
    }
    $user = current_user();
    return $user && (int)($user['is_admin'] ?? 0) === 1;
}

function is_vip(?array $user): bool
{
    return $user && !empty($user['vip_expire_at']) && strtotime($user['vip_expire_at']) > time();
}

function mask_phone(?string $phone): string
{
    return $phone && strlen($phone) >= 7 ? substr($phone, 0, 3) . '****' . substr($phone, -4) : '未绑定手机号';
}

function demo_avatars(): array
{
    try {
        return db()->query('SELECT username AS name, avatar FROM users ORDER BY id DESC LIMIT 12')->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function videos_by_tab(string $tab, int $avatarId = 0): array
{
    ensure_video_content_schema();
    $tab = normalize_content_type($tab);
    $where = ['v.content_type = ?'];
    $params = [$tab];
    if ($avatarId > 0) {
        $where[] = 'v.avatar_item_id = ?';
        $params[] = $avatarId;
    }
    $stmt = db()->prepare('SELECT v.*, v.content_type AS category_slug, h.name AS avatar_name, h.avatar AS avatar_image FROM videos v LEFT JOIN home_avatar_items h ON h.id = v.avatar_item_id WHERE ' . implode(' AND ', $where) . ' ORDER BY v.publish_date DESC, v.sort_order ASC, v.id DESC');
    $stmt->execute($params);
    $grouped = [];
    foreach ($stmt->fetchAll() as $video) {
        $date = $video['publish_date'] ?: date('Y-m-d');
        $grouped[$date][] = $video;
    }
    return $grouped;
}

function vip_packages(): array
{
    try {
        return db()->query('SELECT * FROM vip_packages WHERE status = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function categories(): array
{
    return db()->query('SELECT * FROM video_categories ORDER BY sort_order ASC, id ASC')->fetchAll();
}

function find_video(int $id): ?array
{
    ensure_video_content_schema();
    $stmt = db()->prepare('SELECT v.*, v.content_type AS category_slug, h.name AS avatar_name FROM videos v LEFT JOIN home_avatar_items h ON h.id = v.avatar_item_id WHERE v.id = ? LIMIT 1');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function can_watch_video(?array $user, array $video): bool
{
    return empty($video['is_vip']) || is_vip($user);
}

function upload_file(array $file, string $type): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('上传失败');
    }
    $allow = $type === 'video'
        ? ['mp4' => 'video/mp4', 'webm' => 'video/webm', 'mov' => 'video/quicktime']
        : ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'svg' => 'image/svg+xml'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!isset($allow[$ext])) {
        throw new RuntimeException('文件格式不支持');
    }
    $dir = $type === 'video' ? 'assets/uploads/videos' : 'assets/uploads/covers';
    if (!is_dir(__DIR__ . '/../' . $dir)) {
        mkdir(__DIR__ . '/../' . $dir, 0777, true);
    }
    $name = date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $target = __DIR__ . '/../' . $dir . '/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        throw new RuntimeException('保存文件失败');
    }
    return $dir . '/' . $name;
}

function render_vip_sheet(array $packages = [], ?array $settings = null): void
{
    $settings = $settings ?: app_settings();
    $packages = $packages ?: vip_packages();
    $firstPackage = $packages[0] ?? null;
    start_session_once();
    $paymentError = (string)($_SESSION['payment_error'] ?? '');
    $agreementNoticeText = '请先勾选已阅读并同意《会员服务协议》';
    $agreementTitle = trim((string)($settings['vip_agreement_title'] ?? '会员服务协议')) ?: '会员服务协议';
    $agreementContent = trim((string)($settings['vip_agreement_content'] ?? '购买会员即视为您已阅读并同意本协议。')) ?: '购买会员即视为您已阅读并同意本协议。';
    unset($_SESSION['payment_error']);
    ?>
    <section class="vip-mask" id="vipMask">
        <div class="vip-sheet">
            <button type="button" class="vip-close" data-close-vip>×</button>
            <form id="vipPayForm" action="api/buy_vip.php" method="post">
                <input type="hidden" name="package_id" id="selectedPackageId" value="<?= (int)($firstPackage['id'] ?? 0) ?>">
                <div class="vip-sheet-content">
                    <?php if ($paymentError !== '' && $paymentError !== $agreementNoticeText): ?>
                        <div class="form-error"><?= htmlspecialchars($paymentError) ?></div>
                    <?php endif; ?>
                    <div class="form-error vip-agreement-notice" id="vipAgreementNotice"><?= htmlspecialchars($agreementNoticeText) ?></div>
                    <div class="package-row">
                        <?php foreach ($packages as $index => $package): ?>
                            <button type="button" name="package_id" value="<?= (int)$package['id'] ?>" class="package-card <?= $index === 0 ? 'selected' : '' ?>" data-price="<?= htmlspecialchars($package['price']) ?>" data-id="<?= (int)$package['id'] ?>">
                                <strong><?= htmlspecialchars($package['name']) ?></strong><span>¥<?= htmlspecialchars($package['price']) ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <div class="vip-rights"><h3><?= htmlspecialchars($settings['vip_rights_title'] ?? 'VIP权益') ?></h3><p><?= nl2br(htmlspecialchars($settings['vip_rights_text'] ?? '开通会员后可观看会员内容。')) ?></p></div>
                </div>
                <div class="vip-agreement-wrap">
                    <div class="vip-agreement-head">
                        <label class="vip-agreement-check" for="vipAgreementCheckbox">
                            <input type="checkbox" id="vipAgreementCheckbox" name="vip_agreement_agreed" value="1">
                            <span class="vip-agreement-icon" aria-hidden="true"></span>
                            <span>已阅读并同意</span>
                        </label>
                        <button type="button" class="vip-agreement-link" data-open-vip-agreement>《<?= htmlspecialchars($agreementTitle) ?>》</button>
                    </div>
                </div>
            </form>
        </div>
    </section>
    <section class="vip-agreement-mask" id="vipAgreementMask" aria-hidden="true">
        <div class="vip-agreement-page">
            <header class="vip-agreement-page-header">
                <button type="button" class="vip-agreement-back" data-close-vip-agreement>‹ 返回</button>
                <h2><?= htmlspecialchars($agreementTitle) ?></h2>
            </header>
            <div class="vip-agreement-page-body">
                <p><?= nl2br(htmlspecialchars($agreementContent)) ?></p>
            </div>
        </div>
    </section>
    <?php
}

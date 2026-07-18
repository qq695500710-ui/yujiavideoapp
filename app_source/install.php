<?php
declare(strict_types=1);

define('QINGYU_ROOT', __DIR__);
require_once __DIR__ . '/includes/db.php';

$lockFile = install_lock_file();
$configFile = database_config_file();
$errors = [];
$success = false;
$installedBeforeSubmit = app_installed();

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function installer_default(string $key, string $fallback = ''): string
{
    return isset($_POST[$key]) ? trim((string) $_POST[$key]) : $fallback;
}

function installer_config_php(array $config): string
{
    $export = var_export($config, true);
    return "<?php\nreturn {$export};\n";
}

function installer_connect(array $config, bool $createDatabase = true): PDO
{
    if (($config['driver'] ?? 'sqlite') === 'mysql') {
        $charset = $config['charset'] ?: 'utf8mb4';
        if ($createDatabase) {
            $serverDsn = sprintf('mysql:host=%s;port=%d;charset=%s', $config['host'], (int) $config['port'], $charset);
            $server = new PDO($serverDsn, $config['username'], $config['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $dbName = str_replace('`', '``', $config['database']);
            $server->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` DEFAULT CHARACTER SET {$charset} COLLATE {$charset}_unicode_ci");
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            (int) $config['port'],
            $config['database'],
            $charset
        );
        return new PDO($dsn, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }

    $dbPath = $config['path'];
    if (!is_dir(dirname($dbPath))) {
        mkdir(dirname($dbPath), 0777, true);
    }
    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    return $pdo;
}

function installer_create_tables(PDO $pdo): void
{
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'mysql') {
        $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    phone VARCHAR(20),
    password VARCHAR(255),
    avatar VARCHAR(255),
    is_admin TINYINT DEFAULT 0,
    vip_expire_at DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS video_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    slug VARCHAR(50) NOT NULL,
    sort_order INT DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS videos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    content_type VARCHAR(20) DEFAULT 'basic',
    avatar_item_id INT NULL,
    title VARCHAR(100),
    cover VARCHAR(255) NOT NULL,
    video_url VARCHAR(255) NOT NULL,
    duration VARCHAR(20),
    publish_date DATE,
    is_vip TINYINT DEFAULT 1,
    layout_type VARCHAR(20) DEFAULT 'large',
    sort_order INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS vip_packages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    days INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    sort_order INT DEFAULT 0,
    status TINYINT DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    package_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    pay_type VARCHAR(30) DEFAULT 'direct',
    status VARCHAR(20) DEFAULT 'pending',
    order_no VARCHAR(64) NULL,
    transaction_id VARCHAR(128) NULL,
    paid_amount DECIMAL(10,2) NULL,
    vip_expire_at DATETIME NULL,
    notify_payload TEXT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    paid_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS study_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    video_id INT NOT NULL,
    progress INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_user_video (user_id, video_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS site_settings (
    setting_key VARCHAR(80) PRIMARY KEY,
    setting_value TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS home_avatar_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    avatar VARCHAR(255),
    badge VARCHAR(20),
    sort_order INT DEFAULT 0,
    status TINYINT DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS profile_menu_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(50) NOT NULL,
    subtitle VARCHAR(120),
    url VARCHAR(255) DEFAULT '#',
    action VARCHAR(50),
    visibility VARCHAR(20) DEFAULT 'all',
    sort_order INT DEFAULT 0,
    status TINYINT DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SQL);
        installer_upgrade_existing_schema($pdo);
        return;
    }

    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT NOT NULL,
    phone TEXT,
    password TEXT,
    avatar TEXT,
    is_admin INTEGER DEFAULT 0,
    vip_expire_at TEXT NULL,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS video_categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    slug TEXT NOT NULL,
    sort_order INTEGER DEFAULT 0
);

CREATE TABLE IF NOT EXISTS videos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER NOT NULL,
    content_type TEXT DEFAULT 'basic',
    avatar_item_id INTEGER NULL,
    title TEXT,
    cover TEXT NOT NULL,
    video_url TEXT NOT NULL,
    duration TEXT,
    publish_date TEXT,
    is_vip INTEGER DEFAULT 1,
    layout_type TEXT DEFAULT 'large',
    sort_order INTEGER DEFAULT 0,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS vip_packages (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    days INTEGER NOT NULL,
    price REAL NOT NULL,
    sort_order INTEGER DEFAULT 0,
    status INTEGER DEFAULT 1
);

CREATE TABLE IF NOT EXISTS orders (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    package_id INTEGER NOT NULL,
    amount REAL NOT NULL,
    pay_type TEXT DEFAULT 'direct',
    status TEXT DEFAULT 'pending',
    order_no TEXT NULL,
    transaction_id TEXT NULL,
    paid_amount REAL NULL,
    vip_expire_at TEXT NULL,
    notify_payload TEXT NULL,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP,
    paid_at TEXT NULL
);

CREATE TABLE IF NOT EXISTS study_records (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    video_id INTEGER NOT NULL,
    progress INTEGER DEFAULT 0,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(user_id, video_id)
);

CREATE TABLE IF NOT EXISTS site_settings (setting_key TEXT PRIMARY KEY, setting_value TEXT);
CREATE TABLE IF NOT EXISTS home_avatar_items (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, avatar TEXT, badge TEXT, sort_order INTEGER DEFAULT 0, status INTEGER DEFAULT 1);
CREATE TABLE IF NOT EXISTS profile_menu_items (id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT NOT NULL, subtitle TEXT, url TEXT DEFAULT '#', action TEXT, visibility TEXT DEFAULT 'all', sort_order INTEGER DEFAULT 0, status INTEGER DEFAULT 1);
SQL);
    installer_upgrade_existing_schema($pdo);
}

function installer_column_exists(PDO $pdo, string $table, string $column): bool
{
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'mysql') {
        $dbName = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $stmt->execute([$dbName, $table, $column]);
        return (int) $stmt->fetchColumn() > 0;
    }

    foreach ($pdo->query('PRAGMA table_info(' . $table . ')')->fetchAll() as $field) {
        if (($field['name'] ?? '') === $column) {
            return true;
        }
    }
    return false;
}

function installer_add_column_if_missing(PDO $pdo, string $table, string $column, string $mysqlDefinition, string $sqliteDefinition): void
{
    if (installer_column_exists($pdo, $table, $column)) {
        return;
    }
    $definition = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? $mysqlDefinition : $sqliteDefinition;
    $pdo->exec("ALTER TABLE {$table} ADD COLUMN {$column} {$definition}");
}

function installer_upgrade_existing_schema(PDO $pdo): void
{
    // 兼容重复安装/覆盖安装：CREATE TABLE IF NOT EXISTS 不会给旧表补新增字段，
    // 所以这里显式补齐当前程序运行必需的字段，避免安装创建管理员时报 no such column。
    installer_add_column_if_missing($pdo, 'users', 'is_admin', 'TINYINT DEFAULT 0', 'INTEGER DEFAULT 0');
    installer_add_column_if_missing($pdo, 'users', 'vip_expire_at', 'DATETIME NULL', 'TEXT NULL');

    installer_add_column_if_missing($pdo, 'videos', 'content_type', "VARCHAR(20) DEFAULT 'basic'", "TEXT DEFAULT 'basic'");
    installer_add_column_if_missing($pdo, 'videos', 'avatar_item_id', 'INT NULL', 'INTEGER NULL');

    installer_add_column_if_missing($pdo, 'orders', 'order_no', 'VARCHAR(64) NULL', 'TEXT NULL');
    installer_add_column_if_missing($pdo, 'orders', 'transaction_id', 'VARCHAR(128) NULL', 'TEXT NULL');
    installer_add_column_if_missing($pdo, 'orders', 'paid_amount', 'DECIMAL(10,2) NULL', 'REAL NULL');
    installer_add_column_if_missing($pdo, 'orders', 'vip_expire_at', 'DATETIME NULL', 'TEXT NULL');
    installer_add_column_if_missing($pdo, 'orders', 'notify_payload', 'TEXT NULL', 'TEXT NULL');
}

function installer_insert_ignore_sql(PDO $pdo, string $table, string $columns, string $values): string
{
    return $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
        ? "INSERT IGNORE INTO {$table} ({$columns}) VALUES {$values}"
        : "INSERT OR IGNORE INTO {$table} ({$columns}) VALUES {$values}";
}

function installer_seed(PDO $pdo, string $adminPhone, string $adminPassword, string $adminName, bool $demoData): void
{
    $pdo->exec(installer_insert_ignore_sql($pdo, 'video_categories', 'id, name, slug, sort_order', "(1,'基础指导','basic',1),(2,'进阶动作','advanced',2)"));
    $pdo->exec(installer_insert_ignore_sql($pdo, 'vip_packages', 'id, name, days, price, sort_order, status', "(1,'1天',1,68.88,1,1),(2,'10天',10,138.88,2,1),(3,'永久',36500,168.88,3,1)"));

    $settings = [
        'site_name' => '轻瑜', 'splash_title' => '轻瑜', 'splash_logo_text' => 'F', 'site_logo_image' => '', 'admin_login_logo_image' => '', 'default_user_avatar_image' => 'assets/uploads/covers/avatar.svg', 'splash_delay' => '1.5',
        'notice_icon' => '♡', 'notice_text' => '会员视频享全免！永久会员限时优惠中',
        'home_empty_icon' => '⚙️', 'home_basic_tab' => '基础指导', 'home_advanced_tab' => '进阶动作',
        'nav_home_icon' => '☕', 'nav_home_label' => '休息区', 'nav_profile_icon' => '♡', 'nav_profile_label' => '个人中心',
        'vip_rights_title' => 'VIP权益', 'vip_rights_text' => '购买成功当天即时生效，生效时间1天内可享受VIP会员优惠，一次购买，不存在自动续费，购买成功可免费观看、无损音质、高清画质。', 'vip_agreement_title' => '会员服务协议', 'vip_agreement_content' => "购买会员即视为您已阅读并同意本协议。\n会员权益在支付成功后即时生效，到期后自动失效，不存在自动续费。\n如因平台服务调整导致权益说明更新，将以当前平台展示内容为准。",
        'profile_guest_text' => '点击去登录', 'profile_coin_label' => '瑜伽币', 'profile_coin_value' => '0',
        'announcement_title' => '重要公告', 'announcement_content' => "欢迎使用轻瑜。会员视频开通后即可观看，购买成功后不自动续费。\n如遇播放或登录问题，请联系在线客服。",
        'contact_title' => '联系客服', 'contact_wechat' => 'qingyu_service', 'contact_qq' => 'service@example.com', 'contact_text' => '工作时间 09:00-22:00，请复制客服方式添加咨询。',
        'login_page_title' => '登录', 'login_page_heading' => '登录轻瑜', 'login_page_submit_text' => '立即登录', 'login_page_switch_text' => '注册账号', 'login_page_tip' => '请妥善保管账号密码，会员权益将绑定到当前手机号。',
        'login_phone_placeholder' => '请输入手机号', 'login_password_placeholder' => '请输入密码',
        'register_page_title' => '注册', 'register_page_heading' => '注册轻瑜', 'register_page_submit_text' => '立即注册', 'register_page_switch_text' => '返回登录', 'register_page_tip' => '请妥善保管账号密码，会员权益将绑定到当前手机号。',
        'admin_login_page_title' => '管理员登录', 'admin_login_heading' => '轻瑜后台登录', 'admin_login_description' => '请使用安装时创建的管理员手机号和密码登录。后台入口不受 APP 门禁影响，可直接在电脑浏览器打开。',
        'admin_login_button_text' => '登录后台', 'admin_login_phone_placeholder' => '管理员手机号', 'admin_login_password_placeholder' => '管理员密码', 'admin_login_tip' => '如果忘记管理员账号，请到数据库 users 表确认 is_admin=1 的用户。',
        'privacy_title' => '隐私政策', 'privacy_content' => '我们仅收集登录、购买、学习记录等必要信息，用于账号识别、会员权益和内容服务。',
        'about_title' => '关于轻瑜', 'about_content' => '轻瑜是一个移动端风格的视频学习平台，支持课程分类、会员权益、个人中心与内容管理。',
        'hupijiao_gateway' => 'https://api.xunhupay.com/payment/do.html', 'hupijiao_query_gateway' => 'https://api.xunhupay.com/payment/query.html', 'hupijiao_appid' => '', 'hupijiao_appsecret' => '', 'hupijiao_payment' => 'wechat',
        'app_access_key' => 'yunqiyu-app-entry', 'app_access_cookie_days' => '365', 'app_access_denied_message' => '请下载官方APP后，从APP内打开访问。',
        'app_access_page_title' => '请下载轻瑜APP', 'app_access_page_subtitle' => '当前页面仅支持从官方APP内访问，请使用系统浏览器下载后进入。', 'app_android_label' => '下载安卓APP', 'app_ios_label' => '下载苹果APP',
    ];
    $stmt = $pdo->prepare(installer_insert_ignore_sql($pdo, 'site_settings', 'setting_key, setting_value', '(?, ?)'));
    foreach ($settings as $key => $value) {
        $stmt->execute([$key, $value]);
    }

    $count = (int) $pdo->query('SELECT COUNT(*) FROM home_avatar_items')->fetchColumn();
    if ($count === 0) {
        $stmt = $pdo->prepare('INSERT INTO home_avatar_items (name, avatar, badge, sort_order, status) VALUES (?, ?, ?, ?, 1)');
        foreach ([['🧊 🧊',1], ['小🐷',2], ['鱼鱼',3], ['苏苏',4], ['米娜',5]] as [$name, $sort]) {
            $stmt->execute([$name, 'assets/uploads/covers/avatar.svg', '', $sort]);
        }
    }

    $count = (int) $pdo->query('SELECT COUNT(*) FROM profile_menu_items')->fetchColumn();
    if ($count === 0) {
        $stmt = $pdo->prepare('INSERT INTO profile_menu_items (title, subtitle, url, action, visibility, sort_order, status) VALUES (?, ?, ?, ?, ?, ?, 1)');
        foreach ([
            ['购买会员','点击打开查看更多优惠活动','#','open_vip','user',1],
            ['已学习','','learned.php','','user',2],
            ['账号设置','','account.php','','user',3],
            ['重要公告','','announcement.php','','all',4],
            ['联系客服','','contact.php','','all',5],
            ['设置','','settings.php','','all',6],
        ] as $item) {
            $stmt->execute($item);
        }
    }

    $stmt = $pdo->prepare('SELECT id FROM users WHERE phone = ? LIMIT 1');
    $stmt->execute([$adminPhone]);
    if (!$stmt->fetchColumn()) {
        $stmt = $pdo->prepare('INSERT INTO users (username, phone, password, avatar, is_admin) VALUES (?, ?, ?, ?, 1)');
        $stmt->execute([$adminName, $adminPhone, password_hash($adminPassword, PASSWORD_DEFAULT), $settings['default_user_avatar_image']]);
    } else {
        $stmt = $pdo->prepare('UPDATE users SET is_admin = 1 WHERE phone = ?');
        $stmt->execute([$adminPhone]);
    }

    if ($demoData && (int) $pdo->query('SELECT COUNT(*) FROM videos')->fetchColumn() === 0) {
        $stmt = $pdo->prepare('INSERT INTO videos (category_id,content_type,avatar_item_id,title,cover,video_url,duration,publish_date,is_vip,layout_type,sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ([
            [1,'basic',3,'鱼鱼 基础指导 1','assets/uploads/covers/basic-1.svg','assets/uploads/videos/sample.mp4','00:18','2026-05-15',1,'large',1],
            [1,'basic',4,'苏苏 基础指导 2','assets/uploads/covers/basic-2.svg','assets/uploads/videos/sample.mp4','00:14','2026-04-20',1,'large',2],
            [2,'advanced',3,'鱼鱼 进阶动作 1','assets/uploads/covers/advanced-1.svg','assets/uploads/videos/sample.mp4','00:10','2026-05-28',1,'grid',1],
            [2,'advanced',3,'鱼鱼 进阶动作 2','assets/uploads/covers/advanced-1.svg','assets/uploads/videos/sample.mp4','00:17','2026-05-28',1,'grid',2],
            [2,'advanced',4,'苏苏 进阶动作 3','assets/uploads/covers/advanced-1.svg','assets/uploads/videos/sample.mp4','00:14','2026-05-28',1,'grid',3],
            [2,'advanced',5,'米娜 进阶动作 4','assets/uploads/covers/advanced-1.svg','assets/uploads/videos/sample.mp4','00:11','2026-05-23',1,'grid',4],
        ] as $video) {
            $stmt->execute($video);
        }
    }
}

$configWritable = is_writable(dirname($configFile)) && (!file_exists($configFile) || is_writable($configFile));
$lockWritable = is_writable(dirname($lockFile));
$sqliteWritable = is_writable(__DIR__ . '/database');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$installedBeforeSubmit) {
    try {
        if (!$configWritable) {
            throw new RuntimeException('config 目录或 database.php 不可写，请先设置写入权限。');
        }
        if (!$lockWritable) {
            throw new RuntimeException('config 目录不可写，无法生成安装锁。');
        }

        $driver = ($_POST['driver'] ?? 'sqlite') === 'mysql' ? 'mysql' : 'sqlite';
        $adminPhone = trim((string) ($_POST['admin_phone'] ?? ''));
        $adminPassword = (string) ($_POST['admin_password'] ?? '');
        $adminName = trim((string) ($_POST['admin_name'] ?? '轻瑜管理员')) ?: '轻瑜管理员';
        if ($adminPhone === '' || $adminPassword === '') {
            throw new RuntimeException('请填写默认账号手机号和密码。');
        }
        if (strlen($adminPassword) < 6) {
            throw new RuntimeException('默认账号密码至少 6 位。');
        }

        $config = [
            'driver' => $driver,
            'path' => __DIR__ . '/database/qingyu.sqlite',
            'host' => trim((string) ($_POST['host'] ?? '127.0.0.1')) ?: '127.0.0.1',
            'port' => (int) ($_POST['port'] ?? 3306) ?: 3306,
            'database' => trim((string) ($_POST['database'] ?? 'qingyu_video')) ?: 'qingyu_video',
            'username' => trim((string) ($_POST['username'] ?? 'root')) ?: 'root',
            'password' => (string) ($_POST['password'] ?? ''),
            'charset' => trim((string) ($_POST['charset'] ?? 'utf8mb4')) ?: 'utf8mb4',
        ];

        if ($driver === 'sqlite' && !$sqliteWritable) {
            throw new RuntimeException('database 目录不可写，SQLite 数据库无法创建。');
        }

        $pdo = installer_connect($config, true);
        installer_create_tables($pdo);
        installer_seed($pdo, $adminPhone, $adminPassword, $adminName, !empty($_POST['demo_data']));

        if (file_put_contents($configFile, installer_config_php($config), LOCK_EX) === false) {
            throw new RuntimeException('写入数据库配置失败。');
        }
        $lock = [
            'installed_at' => date('Y-m-d H:i:s'),
            'driver' => $driver,
            'database' => $driver === 'mysql' ? $config['database'] : 'database/qingyu.sqlite',
        ];
        if (file_put_contents($lockFile, json_encode($lock, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX) === false) {
            throw new RuntimeException('生成安装锁失败。');
        }
        $success = true;
    } catch (Throwable $e) {
        $errors[] = $e->getMessage();
    }
}

$installed = app_installed();
?>
<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>轻瑜系统安装</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;background:#15161a;color:#f7f7f7;font-family:-apple-system,BlinkMacSystemFont,"PingFang SC","Microsoft YaHei",sans-serif}.install-wrap{max-width:920px;margin:0 auto;padding:36px 18px}.hero{padding:28px;border-radius:26px;background:linear-gradient(135deg,#252733,#17181d);box-shadow:0 24px 80px rgba(0,0,0,.28);margin-bottom:18px}.hero h1{margin:0 0 8px;font-size:30px}.hero p{margin:0;color:#a7a7ad}.grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}@media(max-width:760px){.grid{grid-template-columns:1fr}}.panel{background:#fff;color:#222;border-radius:22px;padding:22px;margin-bottom:18px}.panel h2{margin:0 0 14px;font-size:20px}.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}@media(max-width:760px){.form-grid{grid-template-columns:1fr}}label{display:flex;flex-direction:column;gap:8px;font-weight:700;color:#4b4b53}input,select{width:100%;border:1px solid #ddd;border-radius:14px;padding:13px 14px;font-size:15px}.full{grid-column:1/-1}.check{flex-direction:row;align-items:center}.check input{width:auto}.btn{border:0;border-radius:16px;background:#504fa4;color:#fff;padding:15px 22px;font-size:17px;font-weight:800;cursor:pointer}.btn:disabled{opacity:.5}.status{display:flex;flex-direction:column;gap:10px}.ok,.bad,.warn{padding:12px 14px;border-radius:14px}.ok{background:#e9fff0;color:#136b2f}.bad{background:#fff0f0;color:#a51616}.warn{background:#fff8df;color:#806000}.tabs{display:flex;gap:10px;margin-bottom:14px}.tabs label{flex-direction:row;align-items:center;justify-content:center;border:1px solid #ddd;border-radius:14px;padding:12px;background:#fafafa}.note{color:#777;line-height:1.7}.actions{display:flex;gap:12px;align-items:center;flex-wrap:wrap}.link{color:#504fa4;font-weight:800;text-decoration:none}.locked{opacity:.72}.small{font-size:13px;color:#888;margin-top:8px}
    </style>
</head>
<body>
<main class="install-wrap">
    <section class="hero">
        <h1>轻瑜 PHP 网站安装向导</h1>
        <p>一次性安装程序：写入数据库配置、初始化数据表、生成安装锁，安装完成后会自动禁止重复安装。</p>
    </section>

    <?php if ($success): ?>
        <section class="panel">
            <h2>安装成功</h2>
            <p class="ok">数据库配置和安装锁已生成，系统现在可以正常访问。</p>
            <div class="actions">
                <a class="btn" href="splash.php" style="text-decoration:none">进入前台</a>
                <a class="link" href="admin/index.php">进入后台</a>
            </div>
            <p class="small">建议确认网站正常后删除或重命名 <code>install.php</code>，安装锁文件请保留。</p>
        </section>
    <?php elseif ($installed): ?>
        <section class="panel locked">
            <h2>系统已经安装</h2>
            <p class="ok">检测到安装锁：<code>config/install.lock</code>。为避免重复覆盖数据，安装程序已锁定。</p>
            <div class="actions">
                <a class="link" href="splash.php">进入前台</a>
                <a class="link" href="admin/index.php">进入后台</a>
            </div>
            <p class="small">如需重新安装，请先备份数据，然后手动删除 <code>config/install.lock</code>。</p>
        </section>
    <?php else: ?>
            <?php foreach ($errors as $error): ?><div class="bad"><?= h($error) ?></div><?php endforeach; ?>
            <div class="grid">
                <section class="panel status">
                    <h2>环境检查</h2>
                    <div class="<?= version_compare(PHP_VERSION, '7.4.0', '>=') ? 'ok' : 'bad' ?>">PHP 版本：<?= h(PHP_VERSION) ?>，建议 7.4+</div>
                    <div class="<?= extension_loaded('pdo') ? 'ok' : 'bad' ?>">PDO 扩展：<?= extension_loaded('pdo') ? '已开启' : '未开启' ?></div>
                    <div class="<?= extension_loaded('pdo_sqlite') ? 'ok' : 'warn' ?>">SQLite：<?= extension_loaded('pdo_sqlite') ? '可用' : '不可用，如使用 MySQL 可忽略' ?></div>
                    <div class="<?= extension_loaded('pdo_mysql') ? 'ok' : 'warn' ?>">MySQL：<?= extension_loaded('pdo_mysql') ? '可用' : '不可用，如使用 SQLite 可忽略' ?></div>
                    <div class="<?= $configWritable ? 'ok' : 'bad' ?>">配置文件写入：<?= $configWritable ? '可写' : '不可写' ?></div>
                    <div class="<?= $lockWritable ? 'ok' : 'bad' ?>">安装锁写入：<?= $lockWritable ? '可写' : '不可写' ?></div>
                    <div class="<?= $sqliteWritable ? 'ok' : 'warn' ?>">database 目录：<?= $sqliteWritable ? '可写' : '不可写，SQLite 需要可写' ?></div>
                </section>

                <section class="panel">
                    <h2>安装说明</h2>
                    <p class="note">推荐虚拟主机直接使用 MySQL；本地测试可选择 SQLite。安装成功后会创建 <code>config/install.lock</code>，所有页面才会开放访问。</p>
                    <p class="note">安装时创建的默认账号拥有后台管理权限，普通注册用户无法进入后台。</p>
                </section>
            </div>

            <form method="post" class="panel">
                <h2>数据库设置</h2>
                <div class="tabs">
                    <label><input type="radio" name="driver" value="sqlite" <?= installer_default('driver', 'sqlite') !== 'mysql' ? 'checked' : '' ?>> SQLite</label>
                    <label><input type="radio" name="driver" value="mysql" <?= installer_default('driver') === 'mysql' ? 'checked' : '' ?>> MySQL</label>
                </div>
                <div class="form-grid">
                    <label>MySQL 主机<input name="host" value="<?= h(installer_default('host', '127.0.0.1')) ?>"></label>
                    <label>端口<input name="port" type="number" value="<?= h(installer_default('port', '3306')) ?>"></label>
                    <label>数据库名<input name="database" value="<?= h(installer_default('database', 'qingyu_video')) ?>"></label>
                    <label>字符集<input name="charset" value="<?= h(installer_default('charset', 'utf8mb4')) ?>"></label>
                    <label>数据库用户名<input name="username" value="<?= h(installer_default('username', 'root')) ?>"></label>
                    <label>数据库密码<input name="password" type="password" value="<?= h((string)($_POST['password'] ?? '')) ?>"></label>
                    <label class="full">SQLite 路径<input value="database/qingyu.sqlite" disabled></label>
                </div>

                <h2 style="margin-top:24px">默认账号</h2>
                <div class="form-grid">
                    <label>昵称<input name="admin_name" value="<?= h(installer_default('admin_name', '轻瑜管理员')) ?>"></label>
                    <label>手机号<input name="admin_phone" value="<?= h(installer_default('admin_phone', '')) ?>" placeholder="请填写管理员手机号"></label>
                    <label class="full">登录密码<input name="admin_password" type="password" value="<?= h((string)($_POST['admin_password'] ?? '')) ?>" placeholder="至少 6 位，安装后请妥善保存"></label>
                    <label class="check full"><input type="checkbox" name="demo_data" value="1" <?= !empty($_POST['demo_data']) ? 'checked' : '' ?>> 安装示例头像、套餐和视频数据</label>
                </div>
                <p class="small">安装会覆盖写入 <code>config/database.php</code>，不会删除已有数据表；如表为空会写入初始化数据。</p>
                <button class="btn" type="submit">开始安装</button>
            </form>
    <?php endif; ?>
</main>
</body>
</html>
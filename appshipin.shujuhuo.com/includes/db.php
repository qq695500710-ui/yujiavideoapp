<?php

if (!defined('QINGYU_ROOT')) {
    define('QINGYU_ROOT', dirname(__DIR__));
}

function install_lock_file(): string
{
    return QINGYU_ROOT . '/config/install.lock';
}

function database_config_file(): string
{
    return QINGYU_ROOT . '/config/database.php';
}

function app_installed(): bool
{
    return is_file(install_lock_file());
}

function current_script_is_installer(): bool
{
    return basename($_SERVER['SCRIPT_NAME'] ?? '') === 'install.php';
}

function install_url(): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/install.php');
    $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
    if ($dir === '') {
        $dir = '/';
    }
    $last = basename($dir);
    if (in_array($last, ['admin', 'api'], true)) {
        $dir = rtrim(dirname($dir), '/');
        if ($dir === '') {
            $dir = '/';
        }
    }
    return rtrim($dir, '/') . '/install.php';
}

function ensure_installed_or_redirect(): void
{
    if (PHP_SAPI === 'cli' || app_installed() || current_script_is_installer()) {
        return;
    }
    header('Location: ' . install_url());
    exit;
}

ensure_installed_or_redirect();

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if (!is_file(database_config_file())) {
        throw new RuntimeException('数据库配置文件不存在，请先运行 install.php 完成安装。');
    }
    $config = require database_config_file();
    if (($config['driver'] ?? 'sqlite') === 'mysql') {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['database'],
            $config['charset']
        );
        $pdo = new PDO($dsn, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        return $pdo;
    }

    $dbPath = $config['path'] ?? (__DIR__ . '/../database/qingyu.sqlite');
    $dbDir = dirname($dbPath);
    if (!is_dir($dbDir)) {
        mkdir($dbDir, 0777, true);
    }
    $isNew = !file_exists($dbPath);
    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    if ($isNew) {
        db_install_sqlite($pdo);
    }
    return $pdo;
}

function db_install_sqlite(PDO $pdo): void
{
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
SQL);

    $pdo->exec("INSERT INTO video_categories (name, slug, sort_order) VALUES ('基础指导','basic',1),('进阶动作','advanced',2)");
    $pdo->exec("INSERT INTO vip_packages (name, days, price, sort_order) VALUES ('1天',1,68.88,1),('10天',10,138.88,2),('永久',36500,168.88,3)");
}

function db_available(): bool
{
    try {
        db()->query('SELECT 1');
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

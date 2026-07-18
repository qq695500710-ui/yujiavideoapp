CREATE DATABASE IF NOT EXISTS qingyu_video DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE qingyu_video;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    phone VARCHAR(20),
    password VARCHAR(255),
    avatar VARCHAR(255),
    is_admin TINYINT DEFAULT 0,
    vip_expire_at DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE video_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    slug VARCHAR(50) NOT NULL,
    sort_order INT DEFAULT 0
);

CREATE TABLE videos (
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
    layout_type ENUM('large','grid') DEFAULT 'large',
    sort_order INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE vip_packages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    days INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    sort_order INT DEFAULT 0,
    status TINYINT DEFAULT 1
);

CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    package_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    pay_type VARCHAR(30) DEFAULT 'direct',
    status ENUM('pending','paid','failed') DEFAULT 'pending',
    order_no VARCHAR(64) NULL,
    transaction_id VARCHAR(128) NULL,
    paid_amount DECIMAL(10,2) NULL,
    vip_expire_at DATETIME NULL,
    notify_payload TEXT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    paid_at DATETIME NULL
);

CREATE TABLE study_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    video_id INT NOT NULL,
    progress INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_user_video (user_id, video_id)
);

INSERT INTO video_categories (name, slug, sort_order) VALUES ('基础指导','basic',1),('进阶动作','advanced',2);
INSERT INTO vip_packages (name, days, price, sort_order) VALUES ('1天',1,68.88,1),('10天',10,138.88,2),('永久',36500,168.88,3);

CREATE TABLE site_settings (
    setting_key VARCHAR(80) PRIMARY KEY,
    setting_value TEXT
);

CREATE TABLE home_avatar_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    avatar VARCHAR(255),
    badge VARCHAR(20),
    sort_order INT DEFAULT 0,
    status TINYINT DEFAULT 1
);

CREATE TABLE profile_menu_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(50) NOT NULL,
    subtitle VARCHAR(120),
    url VARCHAR(255) DEFAULT '#',
    action VARCHAR(50),
    visibility VARCHAR(20) DEFAULT 'all',
    sort_order INT DEFAULT 0,
    status TINYINT DEFAULT 1
);

INSERT INTO site_settings (setting_key, setting_value) VALUES
('site_name','轻瑜'),('splash_title','轻瑜'),('splash_logo_text','F'),('site_logo_image',''),('admin_login_logo_image',''),('default_user_avatar_image','assets/uploads/covers/avatar.svg'),('splash_delay','1.5'),
('notice_icon','♡'),('notice_text','会员视频享全免！永久会员限时优惠中'),
('home_empty_icon','⚙️'),('home_basic_tab','基础指导'),('home_advanced_tab','进阶动作'),
('nav_home_icon','☕'),('nav_home_label','休息区'),('nav_profile_icon','♡'),('nav_profile_label','个人中心'),
('vip_rights_title','VIP权益'),('vip_rights_text','购买成功当天即时生效，生效时间1天内可享受VIP会员优惠，一次购买，不存在自动续费，购买成功可免费观看、无损音质、高清画质。'),('vip_agreement_title','会员服务协议'),('vip_agreement_content','购买会员即视为您已阅读并同意本协议。\n会员权益在支付成功后即时生效，到期后自动失效，不存在自动续费。\n如因平台服务调整导致权益说明更新，将以当前平台展示内容为准。'),
('profile_guest_text','点击去登录'),
('profile_coin_label','瑜伽币'),('profile_coin_value','0'),
('announcement_title','重要公告'),('announcement_content','欢迎使用轻瑜。会员视频开通后即可观看，购买成功后不自动续费。'),
('contact_title','联系客服'),('contact_wechat','qingyu_service'),('contact_qq','service@example.com'),('contact_text','工作时间 09:00-22:00，请复制客服方式添加咨询。'),
('login_page_title','登录'),('login_page_heading','登录轻瑜'),('login_page_submit_text','立即登录'),('login_page_switch_text','注册账号'),('login_page_tip','请妥善保管账号密码，会员权益将绑定到当前手机号。'),
('login_phone_placeholder','请输入手机号'),('login_password_placeholder','请输入密码'),
('register_page_title','注册'),('register_page_heading','注册轻瑜'),('register_page_submit_text','立即注册'),('register_page_switch_text','返回登录'),('register_page_tip','请妥善保管账号密码，会员权益将绑定到当前手机号。'),
('admin_login_page_title','管理员登录'),('admin_login_heading','轻瑜后台登录'),('admin_login_description','请使用安装时创建的管理员手机号和密码登录。后台入口不受 APP 门禁影响，可直接在电脑浏览器打开。'),
('admin_login_button_text','登录后台'),('admin_login_phone_placeholder','管理员手机号'),('admin_login_password_placeholder','管理员密码'),('admin_login_tip','如果忘记管理员账号，请到数据库 users 表确认 is_admin=1 的用户。'),
('privacy_title','隐私政策'),('privacy_content','我们仅收集登录、购买、学习记录等必要信息，用于账号识别、会员权益和内容服务。'),
('about_title','关于轻瑜'),('about_content','轻瑜是一个移动端风格的视频学习平台，支持课程分类、会员权益、个人中心与内容管理。'),
('hupijiao_gateway','https://api.xunhupay.com/payment/do.html'),('hupijiao_query_gateway','https://api.xunhupay.com/payment/query.html'),('hupijiao_appid',''),('hupijiao_appsecret',''),('hupijiao_payment','wechat'),
('app_access_key','yunqiyu-app-entry'),('app_access_cookie_days','365'),('app_access_denied_message','请下载官方APP后，从APP内打开访问。'),
('app_access_page_title','请下载轻瑜APP'),('app_access_page_subtitle','当前页面仅支持从官方APP内访问，请使用系统浏览器下载后进入。'),
('app_android_qr_image',''),('app_ios_qr_image',''),('app_android_label','下载安卓APP'),('app_ios_label','下载苹果APP');

INSERT INTO home_avatar_items (name, avatar, badge, sort_order, status) VALUES
('🧊 🧊','assets/uploads/covers/avatar.svg','',1,1),('小🐷','assets/uploads/covers/avatar.svg','',2,1),('鱼鱼','assets/uploads/covers/avatar.svg','',3,1),('苏苏','assets/uploads/covers/avatar.svg','',4,1),('米娜','assets/uploads/covers/avatar.svg','',5,1);

INSERT INTO profile_menu_items (title, subtitle, url, action, visibility, sort_order, status) VALUES
('购买会员','点击打开查看更多优惠活动','#','open_vip','user',1,1),('已学习','','#','','all',2,1),('账号设置','','#','','user',3,1),('重要公告','','#','','all',4,1),('联系客服','','#','','all',5,1),('设置','','#','','all',6,1);

-- 安装向导会创建真实管理员账号；生产环境不内置默认账号。
INSERT INTO videos (category_id,content_type,avatar_item_id,title,cover,video_url,duration,publish_date,is_vip,layout_type,sort_order) VALUES
(1,'basic',3,'鱼鱼 基础指导 1','assets/uploads/covers/basic-1.svg','assets/uploads/videos/sample.mp4','00:18','2026-05-15',1,'large',1),
(1,'basic',4,'苏苏 基础指导 2','assets/uploads/covers/basic-2.svg','assets/uploads/videos/sample.mp4','00:14','2026-04-20',1,'large',2),
(2,'advanced',3,'鱼鱼 进阶动作 1','assets/uploads/covers/advanced-1.svg','assets/uploads/videos/sample.mp4','00:10','2026-05-28',1,'grid',1),
(2,'advanced',3,'鱼鱼 进阶动作 2','assets/uploads/covers/advanced-1.svg','assets/uploads/videos/sample.mp4','00:17','2026-05-28',1,'grid',2),
(2,'advanced',4,'苏苏 进阶动作 3','assets/uploads/covers/advanced-1.svg','assets/uploads/videos/sample.mp4','00:14','2026-05-28',1,'grid',3),
(2,'advanced',5,'米娜 进阶动作 4','assets/uploads/covers/advanced-1.svg','assets/uploads/videos/sample.mp4','00:11','2026-05-23',1,'grid',4);

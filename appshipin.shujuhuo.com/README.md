# 轻瑜 PHP 移动端 H5 演示项目

这是根据截图创建的 PHP 网站骨架，包含启动页、首页视频列表、基础/进阶 Tab、个人中心、登录注册、VIP 购买弹窗、虎皮椒支付、后台管理和数据库 SQL。

## 运行方式

```bash
php -S 127.0.0.1:8000
```

访问：

```text
http://127.0.0.1:8000/install.php
```

首次访问请先进入安装向导，选择 SQLite 或 MySQL，填写默认账号后点击“开始安装”。安装成功后系统会生成：

- `config/database.php`：数据库连接配置
- `config/install.lock`：安装锁，防止重复初始化覆盖数据

安装完成后再访问前台：

```text
http://127.0.0.1:8000/splash.php
```

电脑端访问管理员后台：

```text
http://127.0.0.1:8000/admin/index.php
```

如果尚未登录，会自动跳转到：

```text
http://127.0.0.1:8000/login.php?redirect=admin
```

请使用安装时填写的默认账号和密码登录。后台目录 `admin/` 和后台登录模式不受 APP 入口门禁影响，可以直接用电脑浏览器管理。

## 页面

- `splash.php` 启动页
- `index.php` 视频首页
- `profile.php` 个人中心
- `login.php` 演示登录
- `video.php` 视频播放占位
- `admin/index.php` 后台占位

项目支持安装向导自动初始化数据库。`database/schema.sql` 仍保留给需要手动导入 MySQL 的环境使用。

## 完整功能说明

当前版本已从 静态仿页面升级为可运行的 PHP + MySQL 移动端 H5 项目：

- 前台：启动页、首页、基础/进阶分类、个人中心、登录注册、视频播放页。
- 会员：VIP 套餐下单、虎皮椒支付跳转、异步回调开通、会员到期时间、播放权限判断。
- 后台：视频上传、封面上传、头像/页面配置、分类管理、套餐管理、用户 VIP 管理、订单流水查看。

### 虎皮椒支付配置

当前购买会员已接入虎皮椒/迅虎支付下单、异步回调和主动查单流程：

1. 进入后台：`admin/settings.php`
2. 在“页面文案 / 会员弹窗”里填写：
   - `虎皮椒下单网关地址`：默认 `https://api.xunhupay.com/payment/do.html`
   - `虎皮椒查单网关地址`：默认 `https://api.xunhupay.com/payment/query.html`
   - `虎皮椒 AppID`
   - `虎皮椒 AppSecret`
   - `支付方式 wechat/alipay`：一般填写 `wechat` 或 `alipay`
3. 保存后，前台个人中心点击“购买会员”，选择套餐并确认支付，会创建 `pending` 订单并跳转到支付页面。
4. 支付成功后虎皮椒会回调：

```text
https://你的域名/api/payment_notify.php
```

5. 回调验签成功后，系统会把订单更新为 `paid`，并自动给用户延长 VIP 到期时间。
6. 如果用户从支付页返回但异步回调稍有延迟，`payment_return.php` 和 `api/payment_query.php` 会主动向虎皮椒查单并轮询确认，确认成功后自动返回个人中心。

> 重要：支付回调必须使用公网可访问域名，本地 `127.0.0.1` 无法接收虎皮椒异步通知。上线时请确认域名、HTTPS、防火墙和 PHP cURL/网络访问正常。

相关文件：

- `includes/payment.php`：支付配置、签名、下单、回调开通 VIP
- `api/buy_vip.php`：创建待支付订单并返回支付链接
- `api/payment_notify.php`：虎皮椒异步通知入口
- `api/payment_query.php`：前端轮询与主动查单入口
- `payment_return.php`：支付后同步返回页
- `admin/orders.php`：查看订单号、交易号、支付状态、会员到期时间

### APP 入口限制 / 防浏览器直开

系统默认启用 APP 入口门禁：前台页面必须从 APP WebView 携带密钥进入，普通浏览器直接访问会显示安卓 / 苹果 APP 下载二维码页。

- `APP入口密钥`：例如 `my-secret-key`，建议改成复杂随机字符串。
- `入口Cookie有效天数`：APP 首次带密钥访问后，浏览器内保存访问凭证的天数。
- `APP下载页标题 / 副标题 / 底部提示`：普通浏览器直接打开时显示的文案。
- `安卓二维码图片链接`、`苹果二维码图片链接`：填写二维码图片 URL，例如 `/assets/uploads/covers/android-qr.png` 或完整 HTTPS 图片地址。
- `安卓二维码标题`、`苹果二维码标题`：二维码卡片标题。

APP WebView 入口示例：

```text
https://你的域名/splash.php?app_key=my-secret-key
```

系统校验通过后会写入 HttpOnly Cookie，并自动去掉 URL 里的 `app_key` 再跳转。门禁规则：

- 前台页面和接口需要携带有效 Cookie 才能访问。
- `admin/`、后台登录 `login.php?redirect=admin`、`assets/`、`install.php`、`api/payment_notify.php` 默认豁免，避免影响后台管理、静态资源、安装和支付回调。
- 这类限制主要用于入口控制，不能替代登录鉴权、会员鉴权和服务端支付校验。

### 视频地址保护说明

- `api/videos.php` 现在只返回视频封面、时长、标题等列表信息，不再输出真实 `video_url`。
- 真实视频地址只会在 `video.php` 中，且用户已登录并具备观看权限时渲染。
- HTML5 播放器已添加 `controlsList="nodownload"` 和禁用右键，属于基础防护；如果需要更强防盗链，建议上云存储签名 URL、Nginx 鉴权、HLS 分片加密或一次性临时播放地址。

### 推荐运行步骤

1. 在项目目录运行：`php -S 127.0.0.1:8000`
2. 打开安装向导：`http://127.0.0.1:8000/install.php`
3. 本地测试可选 SQLite；虚拟主机/服务器建议选 MySQL。
4. 填写默认登录账号和密码，勾选演示数据，点击“开始安装”。
5. 前台入口：`http://127.0.0.1:8000/splash.php`
6. 后台入口：`http://127.0.0.1:8000/admin/index.php`

### 手动 MySQL 导入方式

如果服务器不方便使用安装向导，也可以：

1. 手动导入 `database/schema.sql` 到 MySQL。
2. 创建或修改 `config/database.php`，写入数据库连接配置。
3. 创建 `config/install.lock`，否则页面会自动跳转到安装向导。

配置示例：

```php
<?php
return [
    'driver' => 'mysql',
    'host' => '127.0.0.1',
    'port' => 3306,
    'database' => 'qingyu_video',
    'username' => 'root',
    'password' => '',
    'charset' => 'utf8mb4',
];
```

安装锁示例：

```json
{
  "installed_at": "2026-06-03 23:59:59",
  "driver": "mysql",
  "database": "qingyu_video"
}
```

> 注意：`assets/uploads/videos/sample.mp4` 是空演示文件，请在后台上传真实视频后播放。安装完成并确认正常后，建议删除或重命名 `install.php`，但请保留 `config/install.lock`。

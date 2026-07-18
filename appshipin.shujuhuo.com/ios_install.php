<?php
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$scheme = $https ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
if ($base === '/' || $base === '.') {
    $base = '';
}
$profileUrl = $scheme . '://' . $host . $base . '/ios_profile.php';
$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
$isWechat = stripos($ua, 'MicroMessenger') !== false;
?><!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>安装云栖瑜 iOS 应用</title>
    <style>
        *{box-sizing:border-box}body{margin:0;background:linear-gradient(180deg,#f1e6d8,#eadbcb);color:#2f2a26;font-family:-apple-system,BlinkMacSystemFont,"PingFang SC","Microsoft YaHei",sans-serif;min-height:100vh;padding:28px 18px}.wrap{max-width:520px;margin:0 auto}.card{background:#f7eee4;border:1px solid rgba(40,49,78,.14);border-radius:26px;padding:28px 22px;box-shadow:0 18px 40px rgba(40,49,78,.12)}.icon{width:76px;height:76px;border-radius:22px;margin:0 auto 16px;background:linear-gradient(135deg,#28314e,#aa2b3a);display:grid;place-items:center;color:#f1e6d8;font-size:32px;font-weight:900;box-shadow:0 16px 30px rgba(40,49,78,.18)}h1{text-align:center;margin:0 0 10px;font-size:24px;color:#28314e}.desc{text-align:center;color:#7a6e65;line-height:1.8;margin:0 0 22px}.warn{background:rgba(170,43,58,.08);border:1px solid rgba(170,43,58,.18);color:#8e2130;border-radius:16px;padding:13px 14px;line-height:1.7;margin-bottom:18px}.steps{padding-left:20px;color:#28314e;line-height:1.9}.btn{display:block;width:100%;border:0;border-radius:16px;background:#aa2b3a;color:#fbf6f0;text-align:center;text-decoration:none;font-weight:800;font-size:18px;padding:15px 16px;margin-top:20px;box-shadow:0 12px 24px rgba(170,43,58,.18)}.copy{background:#28314e;color:#f1e6d8;margin-top:12px;box-shadow:0 12px 24px rgba(40,49,78,.16)}.tip{color:#7a6e65;font-size:13px;line-height:1.7;margin-top:16px;text-align:center}.url{word-break:break-all;background:#fbf6f0;border:1px solid rgba(40,49,78,.12);border-radius:12px;padding:10px;margin-top:10px;color:#5d534b;font-size:13px}
    </style>
</head>
<body>
<main class="wrap">
    <section class="card">
        <div class="icon">F</div>
        <h1>安装云栖瑜 iOS 应用</h1>
        <p class="desc">请使用 Safari 浏览器打开并安装描述文件。</p>
        <?php if ($isWechat): ?>
            <div class="warn">微信暂时无法直接打开 <strong>mobileconfig</strong> 描述文件。请点击右上角 <strong>“...”</strong>，选择 <strong>“在 Safari 中打开”</strong>，再点击下方安装按钮。</div>
        <?php endif; ?>
        <ol class="steps">
            <li>用 Safari 打开本页面。</li>
            <li>点击“下载 iOS 描述文件”。</li>
            <li>系统提示后进入：设置 → 已下载描述文件 → 安装。</li>
        </ol>
        <a class="btn" href="<?= htmlspecialchars($profileUrl) ?>">下载 iOS 描述文件</a>
        <a class="btn copy" href="<?= htmlspecialchars($profileUrl) ?>">如果没有弹出，请点这里重试</a>
        <div class="url"><?= htmlspecialchars($profileUrl) ?></div>
        <p class="tip">安装完成后，桌面会出现“云栖瑜”入口图标。</p>
    </section>
</main>
</body>
</html>
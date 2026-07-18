<?php
require_once __DIR__ . '/functions.php';
function require_login(): void
{
    if (!current_user()) {
        header('Location: login.php');
        exit;
    }
}

function require_admin(): void
{
    start_session_once();
    if (!current_user_is_admin()) {
        $target = '../login.php?redirect=admin';
        if (current_user()) {
            http_response_code(403);
            echo '<!doctype html><meta charset="utf-8"><title>无权访问</title><body style="font-family:sans-serif;padding:32px;background:#15161a;color:#fff"><h1>无权访问后台</h1><p>当前账号不是管理员，请使用安装时创建的管理员账号登录。</p><p><a style="color:#9aa7ff" href="../profile.php">返回个人中心</a></p></body>';
            exit;
        }
        header('Location: ' . $target);
        exit;
    }
}

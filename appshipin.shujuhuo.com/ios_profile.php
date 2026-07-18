<?php
$file = __DIR__ . '/app/yun.mobileconfig';
if (!is_file($file)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'iOS 描述文件不存在';
    exit;
}

header('Content-Type: application/x-apple-aspen-config');
header('Content-Disposition: attachment; filename="yun.mobileconfig"');
header('Content-Length: ' . filesize($file));
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
readfile($file);
exit;
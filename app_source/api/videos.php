<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json; charset=utf-8');
require_app_access();
$groups = videos_by_tab($_GET['tab'] ?? 'basic', (int)($_GET['avatar_id'] ?? 0));
foreach ($groups as &$videos) {
    foreach ($videos as &$video) {
        unset($video['video_url']);
    }
}
unset($videos, $video);
echo json_encode($groups, JSON_UNESCAPED_UNICODE);

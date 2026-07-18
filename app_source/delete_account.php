<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$user = current_user();
try {
    db()->prepare('DELETE FROM study_records WHERE user_id = ?')->execute([$user['id']]);
    db()->prepare('DELETE FROM orders WHERE user_id = ?')->execute([$user['id']]);
    db()->prepare('DELETE FROM users WHERE id = ?')->execute([$user['id']]);
} catch (Throwable $e) {
}
start_session_once();
session_destroy();
header('Location: login.php');
exit;
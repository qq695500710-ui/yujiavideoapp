<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$user = current_user();
$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = $_POST['action'] ?? 'profile';
        if ($action === 'profile') {
            $username = trim($_POST['username'] ?? '');
            if ($username === '') {
                throw new RuntimeException('请输入昵称');
            }
            $avatar = upload_file($_FILES['avatar'] ?? [], 'image');
            if ($avatar) {
                db()->prepare('UPDATE users SET username = ?, avatar = ? WHERE id = ?')->execute([$username, $avatar, $user['id']]);
            } else {
                db()->prepare('UPDATE users SET username = ? WHERE id = ?')->execute([$username, $user['id']]);
            }
            $message = '资料已保存';
        } elseif ($action === 'password') {
            $old = $_POST['old_password'] ?? '';
            $new = $_POST['new_password'] ?? '';
            if (!password_verify($old, $user['password'] ?? '')) {
                throw new RuntimeException('原密码不正确');
            }
            if (strlen($new) < 6) {
                throw new RuntimeException('新密码至少 6 位');
            }
            db()->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            $message = '密码已修改';
        }
        $user = current_user();
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
$pageTitle = '账号设置';
$showHeaderBack = true;
$headerBackHref = 'profile.php';
$activeNav = 'profile';
include __DIR__ . '/includes/header.php';
?>
<main class="page sub-page">
    <?php if ($message): ?><div class="form-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="form-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form class="mobile-form" method="post" enctype="multipart/form-data">
        <input type="hidden" name="action" value="profile">
        <h2>个人资料</h2>
        <label>当前头像<span class="form-avatar avatar" style="background-image:url('<?= htmlspecialchars(user_avatar_image($user['avatar'] ?? '')) ?>')"></span></label>
        <label>更换头像<input type="file" name="avatar" accept="image/*"></label>
        <label>昵称<input name="username" value="<?= htmlspecialchars($user['username'] ?? '') ?>"></label>
        <button type="submit">保存资料</button>
    </form>
    <form class="mobile-form" method="post">
        <input type="hidden" name="action" value="password">
        <h2>修改密码</h2>
        <label>原密码<input type="password" name="old_password" placeholder="请输入原密码"></label>
        <label>新密码<input type="password" name="new_password" placeholder="至少 6 位"></label>
        <button type="submit">确认修改</button>
    </form>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
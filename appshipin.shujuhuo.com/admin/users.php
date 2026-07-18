<?php
require_once __DIR__ . '/_bootstrap.php';

$pdo = db();
$message = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = $_POST['action'] ?? '';

        if ($action === 'create') {
            $username = trim((string) ($_POST['username'] ?? ''));
            $phone = trim((string) ($_POST['phone'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $expire = trim((string) ($_POST['vip_expire_at'] ?? ''));
            $expire = $expire !== '' ? str_replace('T', ' ', $expire) . (strlen($expire) === 16 ? ':00' : '') : null;
            $avatar = upload_file($_FILES['avatar'] ?? [], 'image') ?: default_user_avatar_image();
            if ($username === '' || $phone === '' || $password === '') {
                throw new RuntimeException('请填写用户名、手机号和初始密码');
            }
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE phone = ?');
            $stmt->execute([$phone]);
            if ((int) $stmt->fetchColumn() > 0) {
                throw new RuntimeException('该手机号已存在');
            }
            $pdo->prepare('INSERT INTO users (username, phone, password, avatar, is_admin, vip_expire_at) VALUES (?, ?, ?, ?, ?, ?)')->execute([
                $username,
                $phone,
                password_hash($password, PASSWORD_DEFAULT),
                $avatar,
                !empty($_POST['is_admin']) ? 1 : 0,
                $expire,
            ]);
            $message = '用户已新增';
        } elseif ($action === 'update') {
            $userId = (int) ($_POST['user_id'] ?? 0);
            if ($userId <= 0) {
                throw new RuntimeException('用户不存在');
            }
            $username = trim((string) ($_POST['username'] ?? ''));
            $phone = trim((string) ($_POST['phone'] ?? ''));
            $expire = trim((string) ($_POST['vip_expire_at'] ?? ''));
            $expire = $expire !== '' ? str_replace('T', ' ', $expire) . (strlen($expire) === 16 ? ':00' : '') : null;
            if ($username === '' || $phone === '') {
                throw new RuntimeException('用户名和手机号不能为空');
            }
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE phone = ? AND id <> ?');
            $stmt->execute([$phone, $userId]);
            if ((int) $stmt->fetchColumn() > 0) {
                throw new RuntimeException('该手机号已被其他用户使用');
            }
            $pdo->prepare('UPDATE users SET username = ?, phone = ?, is_admin = ?, vip_expire_at = ? WHERE id = ?')->execute([
                $username,
                $phone,
                !empty($_POST['is_admin']) ? 1 : 0,
                $expire,
                $userId,
            ]);
            if (trim((string) ($_POST['new_password'] ?? '')) !== '') {
                $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash((string) $_POST['new_password'], PASSWORD_DEFAULT), $userId]);
            }
            $message = '用户资料和会员状态已更新';
        } elseif ($action === 'delete') {
            $userId = (int) ($_POST['user_id'] ?? 0);
            if ($userId <= 0) {
                throw new RuntimeException('用户不存在');
            }
            if ($userId === (int) ($_SESSION['user_id'] ?? 0)) {
                throw new RuntimeException('不能删除当前登录的管理员账号');
            }
            $pdo->beginTransaction();
            $pdo->prepare('DELETE FROM study_records WHERE user_id = ?')->execute([$userId]);
            $pdo->prepare('DELETE FROM orders WHERE user_id = ?')->execute([$userId]);
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
            $pdo->commit();
            $message = '用户及相关学习/订单记录已删除';
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $e->getMessage();
    }
}

$keyword = trim((string) ($_GET['keyword'] ?? ''));
$vipFilter = $_GET['vip'] ?? '';
$where = [];
$params = [];
if ($keyword !== '') {
    $where[] = '(username LIKE ? OR phone LIKE ?)';
    $params[] = '%' . $keyword . '%';
    $params[] = '%' . $keyword . '%';
}
if ($vipFilter === 'active') {
    $where[] = 'vip_expire_at IS NOT NULL AND vip_expire_at > CURRENT_TIMESTAMP';
} elseif ($vipFilter === 'expired') {
    $where[] = '(vip_expire_at IS NULL OR vip_expire_at <= CURRENT_TIMESTAMP)';
}
$sql = 'SELECT * FROM users';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$vipCount = (int) $pdo->query('SELECT COUNT(*) FROM users WHERE vip_expire_at IS NOT NULL AND vip_expire_at > CURRENT_TIMESTAMP')->fetchColumn();

admin_header('用户管理');
admin_page_intro('会员运营', '集中查看用户登录身份、手机号、会员有效期，并支持后台调整 VIP 到期时间。', [
    '手机号在前台脱敏显示，后台保留完整号码便于客服核验。',
    'VIP 有效期为空或早于当前时间时，用户点击会员视频会被拦截。',
    '可新增测试用户、重置用户密码、设置管理员身份，删除用户会同步清理学习记录和订单。',
]);
admin_flash($message);
admin_flash($error, 'danger');
?>

<div class="admin-stats compact">
    <div><span>用户数</span><strong><?= count($users) ?></strong></div>
    <div><span>有效会员</span><strong><?= $vipCount ?></strong></div>
</div>

<section class="admin-panel admin-form">
    <h2>新增用户</h2>
    <form method="post" enctype="multipart/form-data" class="admin-form-grid">
        <input type="hidden" name="action" value="create">
        <label>用户名<input name="username" placeholder="例如：轻瑜17804" required></label>
        <label>手机号<input name="phone" placeholder="登录手机号" required></label>
        <label>初始密码<input name="password" type="password" placeholder="不少于6位" required></label>
        <label>头像<input name="avatar" type="file" accept="image/*"></label>
        <label>VIP到期时间<input name="vip_expire_at" type="datetime-local"></label>
        <label class="admin-check"><input name="is_admin" type="checkbox" value="1"> 管理员</label>
        <label class="admin-check"><button>新增用户</button></label>
    </form>
</section>

<section class="admin-panel">
    <form class="admin-filter" method="get">
        <input name="keyword" value="<?= htmlspecialchars($keyword) ?>" placeholder="搜索用户名 / 手机号">
        <select name="vip"><option value="">全部用户</option><option value="active" <?= $vipFilter === 'active' ? 'selected' : '' ?>>有效会员</option><option value="expired" <?= $vipFilter === 'expired' ? 'selected' : '' ?>>非会员/已过期</option></select>
        <button class="admin-btn small">筛选</button>
    </form>
    <div class="admin-table-wrap"><table class="admin-table">
        <tr><th>ID</th><th>用户</th><th>手机号</th><th>VIP状态</th><th>权限</th><th>注册时间</th><th>运营操作</th></tr>
        <?php foreach ($users as $row): $activeVip = is_vip($row); ?>
            <tr>
                <td><?= (int) $row['id'] ?></td>
                <td><div class="admin-user-cell"><img src="../<?= htmlspecialchars(user_avatar_image($row['avatar'] ?? '')) ?>" alt=""><div><strong><?= htmlspecialchars($row['username']) ?></strong><small><?= htmlspecialchars($row['avatar'] ?? '') ?></small></div></div></td>
                <td><?= htmlspecialchars($row['phone'] ?: '-') ?></td>
                <td><?= $activeVip ? '<span class="admin-badge vip">有效</span>' : '<span class="admin-badge muted">未开通</span>' ?><small><?= htmlspecialchars($row['vip_expire_at'] ?: '无到期时间') ?></small></td>
                <td><?= !empty($row['is_admin']) ? '<span class="admin-badge vip">管理员</span>' : '<span class="admin-badge muted">普通用户</span>' ?></td>
                <td><?= htmlspecialchars($row['created_at']) ?></td>
                <td class="admin-actions-cell">
                    <form method="post" class="admin-inline-form admin-user-edit">
                        <input type="hidden" name="action" value="update"><input type="hidden" name="user_id" value="<?= (int) $row['id'] ?>">
                        <input name="username" value="<?= htmlspecialchars($row['username']) ?>" placeholder="用户名">
                        <input name="phone" value="<?= htmlspecialchars($row['phone'] ?? '') ?>" placeholder="手机号">
                        <input name="vip_expire_at" type="datetime-local" value="<?= $row['vip_expire_at'] ? htmlspecialchars(date('Y-m-d\TH:i', strtotime($row['vip_expire_at']))) : '' ?>">
                        <input name="new_password" type="password" placeholder="新密码(留空不改)">
                        <label class="admin-mini-check"><input name="is_admin" type="checkbox" value="1" <?= !empty($row['is_admin']) ? 'checked' : '' ?>> 管理员</label>
                        <button>保存</button>
                    </form>
                    <form method="post" class="admin-inline-form" onsubmit="return confirm('确定删除该用户吗？相关学习记录和订单也会删除。')"><input type="hidden" name="action" value="delete"><input type="hidden" name="user_id" value="<?= (int) $row['id'] ?>"><button class="danger-btn" <?= (int) $row['id'] === (int) ($_SESSION['user_id'] ?? 0) ? 'disabled' : '' ?>>删除</button></form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table></div>
</section>
<?php admin_footer(); ?>
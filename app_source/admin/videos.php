<?php
require_once __DIR__ . '/_bootstrap.php';

$pdo = db();
ensure_front_config_schema();
ensure_video_content_schema($pdo);
$message = null;
$error = null;

if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare('DELETE FROM videos WHERE id = ?');
    $stmt->execute([(int) $_GET['delete']]);
    $message = '视频已删除';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $id = (int) ($_POST['id'] ?? 0);
        $cover = trim((string) ($_POST['cover'] ?? ''));
        $videoUrl = trim((string) ($_POST['video_url'] ?? ''));

        $uploadedCover = upload_file($_FILES['cover_file'] ?? [], 'cover');
        if ($uploadedCover) {
            $cover = $uploadedCover;
        }
        $uploadedVideo = upload_file($_FILES['video_file'] ?? [], 'video');
        if ($uploadedVideo) {
            $videoUrl = $uploadedVideo;
        }

        $data = [
            'content_type' => normalize_content_type((string) ($_POST['content_type'] ?? 'basic')),
            'category_id' => category_id_for_content_type((string) ($_POST['content_type'] ?? 'basic')),
            'avatar_item_id' => (int) ($_POST['avatar_item_id'] ?? 0) ?: null,
            'title' => trim((string) ($_POST['title'] ?? '')),
            'cover' => $cover,
            'video_url' => $videoUrl,
            'duration' => trim((string) ($_POST['duration'] ?? '')),
            'publish_date' => trim((string) ($_POST['publish_date'] ?? date('Y-m-d'))),
            'is_vip' => isset($_POST['is_vip']) ? 1 : 0,
            'layout_type' => fixed_content_types()[normalize_content_type((string) ($_POST['content_type'] ?? 'basic'))]['layout'],
            'sort_order' => (int) ($_POST['sort_order'] ?? 0),
        ];

        if ($data['title'] === '' || $data['cover'] === '' || $data['video_url'] === '') {
            throw new RuntimeException('请填写标题、封面和视频地址');
        }

        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE videos SET content_type=?, category_id=?, avatar_item_id=?, title=?, cover=?, video_url=?, duration=?, publish_date=?, is_vip=?, layout_type=?, sort_order=? WHERE id=?');
            $stmt->execute(array_merge(array_values($data), [$id]));
            $message = '视频已更新';
        } else {
            $stmt = $pdo->prepare('INSERT INTO videos (content_type,category_id,avatar_item_id,title,cover,video_url,duration,publish_date,is_vip,layout_type,sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute(array_values($data));
            $message = '视频已创建';
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

$contentTypes = fixed_content_types();
$avatars = home_avatar_items();
$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM videos WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_GET['edit']]);
    $edit = $stmt->fetch() ?: null;
}

$typeFilter = normalize_content_type((string) ($_GET['content_type'] ?? ''));
$filterAllTypes = ($_GET['content_type'] ?? '') === '';
$avatarFilter = (int) ($_GET['avatar_item_id'] ?? 0);
$keyword = trim((string) ($_GET['keyword'] ?? ''));
$where = [];
$params = [];
if (!$filterAllTypes) {
    $where[] = 'v.content_type = ?';
    $params[] = $typeFilter;
}
if ($avatarFilter > 0) {
    $where[] = 'v.avatar_item_id = ?';
    $params[] = $avatarFilter;
}
if ($keyword !== '') {
    $where[] = 'v.title LIKE ?';
    $params[] = '%' . $keyword . '%';
}
$sql = 'SELECT v.*, h.name AS avatar_name FROM videos v LEFT JOIN home_avatar_items h ON h.id = v.avatar_item_id';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY v.publish_date DESC, v.content_type ASC, v.sort_order ASC, v.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$videos = $stmt->fetchAll();

admin_header('视频管理');
admin_page_intro('内容上架中心', '基础指导/进阶动作是固定内容类型，不再当作可随意增删的分类；横向头像用于绑定人物或栏目入口。', [
    'VIP 视频会触发会员校验，非 VIP 视频可直接试看。',
    '选择基础指导会自动使用大卡片，选择进阶动作会自动使用三列宫格。',
    '可把视频绑定到某个头像，前台点击头像后只展示该头像下的视频。',
    '可填写远程地址，也可以上传本地封面/视频文件。',
]);
admin_flash($message);
admin_flash($error, 'danger');
?>

<form class="admin-form admin-panel" method="post" enctype="multipart/form-data">
    <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
    <h2><?= $edit ? '编辑视频 #' . (int) $edit['id'] : '新增视频' ?></h2>
    <div class="admin-form-grid">
        <label>视频标题<input name="title" required value="<?= htmlspecialchars($edit['title'] ?? '') ?>" placeholder="如：鱼鱼 基础指导 1"></label>
        <label>内容类型<select name="content_type" required>
            <?php $editType = normalize_content_type((string) ($edit['content_type'] ?? 'basic')); ?>
            <?php foreach ($contentTypes as $type => $meta): ?>
                <option value="<?= htmlspecialchars($type) ?>" <?= $editType === $type ? 'selected' : '' ?>><?= htmlspecialchars($meta['label']) ?>（<?= htmlspecialchars($meta['layout']) ?>）</option>
            <?php endforeach; ?>
        </select></label>
        <label>绑定头像<select name="avatar_item_id">
            <option value="0">不绑定 / 全部</option>
            <?php foreach ($avatars as $avatar): ?>
                <option value="<?= (int) $avatar['id'] ?>" <?= (int) ($edit['avatar_item_id'] ?? 0) === (int) $avatar['id'] ? 'selected' : '' ?>><?= htmlspecialchars($avatar['name']) ?></option>
            <?php endforeach; ?>
        </select></label>
        <label>发布时间<input name="publish_date" type="date" value="<?= htmlspecialchars($edit['publish_date'] ?? date('Y-m-d')) ?>"></label>
        <label>视频时长<input name="duration" value="<?= htmlspecialchars($edit['duration'] ?? '') ?>" placeholder="00:18"></label>
        <label>排序<input name="sort_order" type="number" value="<?= (int) ($edit['sort_order'] ?? 0) ?>"></label>
        <label>封面路径<input name="cover" value="<?= htmlspecialchars($edit['cover'] ?? '') ?>" placeholder="assets/uploads/covers/demo.jpg"></label>
        <label>上传封面<input name="cover_file" type="file" accept="image/*"></label>
        <label>视频地址<input name="video_url" value="<?= htmlspecialchars($edit['video_url'] ?? '') ?>" placeholder="assets/uploads/videos/demo.mp4"></label>
        <label>上传视频<input name="video_file" type="file" accept="video/*"></label>
        <label class="admin-check"><input name="is_vip" type="checkbox" <?= !isset($edit) || !empty($edit['is_vip']) ? 'checked' : '' ?>> 需要会员权限</label>
    </div>
    <button class="admin-btn"><?= $edit ? '保存修改' : '发布视频' ?></button>
    <?php if ($edit): ?><a class="admin-link" href="videos.php">取消编辑</a><?php endif; ?>
</form>

<section class="admin-panel">
    <form class="admin-filter" method="get">
        <select name="content_type"><option value="">全部内容类型</option><?php foreach ($contentTypes as $type => $meta): ?><option value="<?= htmlspecialchars($type) ?>" <?= !$filterAllTypes && $typeFilter === $type ? 'selected' : '' ?>><?= htmlspecialchars($meta['label']) ?></option><?php endforeach; ?></select>
        <select name="avatar_item_id"><option value="0">全部头像</option><?php foreach ($avatars as $avatar): ?><option value="<?= (int) $avatar['id'] ?>" <?= $avatarFilter === (int) $avatar['id'] ? 'selected' : '' ?>><?= htmlspecialchars($avatar['name']) ?></option><?php endforeach; ?></select>
        <input name="keyword" value="<?= htmlspecialchars($keyword) ?>" placeholder="搜索标题">
        <button class="admin-btn small">筛选</button>
    </form>
    <div class="admin-table-wrap"><table class="admin-table">
        <tr><th>ID</th><th>封面</th><th>标题</th><th>内容类型</th><th>绑定头像</th><th>布局</th><th>日期</th><th>时长</th><th>权限</th><th>排序</th><th>操作</th></tr>
        <?php foreach ($videos as $row): ?>
            <tr>
                <td><?= (int) $row['id'] ?></td>
                <td><img class="admin-thumb" src="../<?= htmlspecialchars($row['cover']) ?>" alt=""></td>
                <td><strong><?= htmlspecialchars($row['title']) ?></strong><small><?= htmlspecialchars($row['video_url']) ?></small></td>
                <td><?= htmlspecialchars($contentTypes[normalize_content_type((string) ($row['content_type'] ?? 'basic'))]['label']) ?></td>
                <td><?= htmlspecialchars($row['avatar_name'] ?? '全部') ?></td>
                <td><span class="admin-badge"><?= htmlspecialchars($row['layout_type']) ?></span></td>
                <td><?= htmlspecialchars($row['publish_date']) ?></td>
                <td><?= htmlspecialchars($row['duration']) ?></td>
                <td><?= !empty($row['is_vip']) ? '<span class="admin-badge vip">VIP</span>' : '<span class="admin-badge free">免费</span>' ?></td>
                <td><?= (int) $row['sort_order'] ?></td>
                <td><a href="?edit=<?= (int) $row['id'] ?>">编辑</a> · <a onclick="return confirm('确认删除该视频？')" href="?delete=<?= (int) $row['id'] ?>">删除</a></td>
            </tr>
        <?php endforeach; ?>
    </table></div>
</section>
<?php admin_footer(); ?>
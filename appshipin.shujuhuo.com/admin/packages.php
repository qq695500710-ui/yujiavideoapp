<?php
require_once __DIR__ . '/_bootstrap.php';
$message = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    db()->exec('DELETE FROM vip_packages');
    $stmt = db()->prepare('INSERT INTO vip_packages (name, days, price, sort_order, status) VALUES (?, ?, ?, ?, ?)');
    foreach ($_POST['name'] ?? [] as $i => $name) {
        $name = trim((string)$name);
        if ($name === '') continue;
        $stmt->execute([
            $name,
            (int)($_POST['days'][$i] ?? 1),
            (float)($_POST['price'][$i] ?? 0),
            (int)($_POST['sort_order'][$i] ?? 0),
            isset($_POST['status'][$i]) ? 1 : 0,
        ]);
    }
    $message = '套餐已保存';
}
$packages = db()->query('SELECT * FROM vip_packages ORDER BY sort_order ASC, id ASC')->fetchAll();
admin_header('套餐管理');
admin_flash($message);
?>
<form method="post" class="admin-form">
    <div class="admin-table-wrap"><table class="admin-table"><tr><th>名称</th><th>天数</th><th>价格/元</th><th>排序</th><th>启用</th></tr>
        <?php for ($i = 0; $i < max(5, count($packages) + 2); $i++): $row = $packages[$i] ?? ['name'=>'','days'=>1,'price'=>'','sort_order'=>$i+1,'status'=>1]; ?>
            <tr>
                <td><input name="name[]" value="<?= htmlspecialchars($row['name']) ?>"></td>
                <td><input name="days[]" type="number" value="<?= (int)$row['days'] ?>"></td>
                <td><input name="price[]" type="number" step="0.01" value="<?= htmlspecialchars((string)$row['price']) ?>"></td>
                <td><input name="sort_order[]" type="number" value="<?= (int)$row['sort_order'] ?>"></td>
                <td><input name="status[<?= $i ?>]" type="checkbox" <?= !empty($row['status']) ? 'checked' : '' ?>></td>
            </tr>
        <?php endfor; ?>
    </table></div>
    <button class="admin-btn">保存套餐</button>
</form>
<?php admin_footer(); ?>

<?php
require_once __DIR__ . '/_bootstrap.php';
ensure_front_config_schema();
$message = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $section = $_POST['section'] ?? '';
        if ($section === 'settings') {
            $settingValues = [];
            foreach (front_config_defaults() as $key => $default) {
                $settingValues[$key] = trim((string)($_POST['settings'][$key] ?? $default));
            }
            $uploadFields = [
                'site_logo_image' => 'site_logo_image_file',
                'admin_login_logo_image' => 'admin_login_logo_image_file',
                'default_user_avatar_image' => 'default_user_avatar_image_file',
            ];
            foreach ($uploadFields as $settingKey => $fileKey) {
                $uploaded = upload_file($_FILES[$fileKey] ?? [], 'image');
                if ($uploaded) {
                    $settingValues[$settingKey] = $uploaded;
                }
            }
            $stmt = db()->prepare('UPDATE site_settings SET setting_value = ? WHERE setting_key = ?');
            foreach ($settingValues as $key => $value) {
                $stmt->execute([$value, $key]);
            }
            $message = '界面配置已保存';
        }
        if ($section === 'avatar_create') {
            $name = trim((string)($_POST['name'] ?? ''));
            if ($name === '') {
                throw new RuntimeException('头像名称不能为空');
            }
            $avatar = upload_file($_FILES['avatar_file'] ?? [], 'image') ?: trim((string)($_POST['avatar'] ?? ''));
            if ($avatar === '') {
                $avatar = 'assets/uploads/covers/avatar.svg';
            }
            db()->prepare('INSERT INTO home_avatar_items (name, avatar, badge, sort_order, status) VALUES (?, ?, ?, ?, ?)')->execute([
                $name,
                $avatar,
                trim((string)($_POST['badge'] ?? '')),
                (int)($_POST['sort_order'] ?? 0),
                isset($_POST['status']) ? 1 : 0,
            ]);
            $message = '头像已新增';
        }
        if ($section === 'avatar_update') {
            $id = (int)($_POST['id'] ?? 0);
            $name = trim((string)($_POST['name'] ?? ''));
            if ($id <= 0 || $name === '') {
                throw new RuntimeException('头像数据不完整');
            }
            $avatar = trim((string)($_POST['avatar'] ?? ''));
            $uploaded = upload_file($_FILES['avatar_file'] ?? [], 'image');
            if ($uploaded) {
                $avatar = $uploaded;
            }
            if ($avatar === '') {
                $avatar = 'assets/uploads/covers/avatar.svg';
            }
            db()->prepare('UPDATE home_avatar_items SET name = ?, avatar = ?, badge = ?, sort_order = ?, status = ? WHERE id = ?')->execute([
                $name,
                $avatar,
                trim((string)($_POST['badge'] ?? '')),
                (int)($_POST['sort_order'] ?? 0),
                isset($_POST['status']) ? 1 : 0,
                $id,
            ]);
            $message = '头像已更新';
        }
        if ($section === 'avatar_delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) {
                throw new RuntimeException('头像不存在');
            }
            db()->beginTransaction();
            db()->prepare('UPDATE videos SET avatar_item_id = NULL WHERE avatar_item_id = ?')->execute([$id]);
            db()->prepare('DELETE FROM home_avatar_items WHERE id = ?')->execute([$id]);
            db()->commit();
            $message = '头像已删除，相关视频已取消头像绑定';
        }
        if ($section === 'menus') {
            db()->exec('DELETE FROM profile_menu_items');
            $stmt = db()->prepare('INSERT INTO profile_menu_items (title, subtitle, url, action, visibility, sort_order, status) VALUES (?, ?, ?, ?, ?, ?, ?)');
            foreach ($_POST['menus']['title'] ?? [] as $i => $title) {
                $title = trim((string)$title);
                if ($title === '') continue;
                $stmt->execute([
                    $title,
                    trim((string)($_POST['menus']['subtitle'][$i] ?? '')),
                    trim((string)($_POST['menus']['url'][$i] ?? '#')),
                    trim((string)($_POST['menus']['action'][$i] ?? '')),
                    trim((string)($_POST['menus']['visibility'][$i] ?? 'all')),
                    (int)($_POST['menus']['sort_order'][$i] ?? 0),
                    isset($_POST['menus']['status'][$i]) ? 1 : 0,
                ]);
            }
            $message = '个人中心菜单已保存';
        }
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        $error = $e->getMessage();
    }
}

$settings = app_settings();
$avatars = db()->query('SELECT * FROM home_avatar_items ORDER BY sort_order ASC, id ASC')->fetchAll();
$menus = db()->query('SELECT * FROM profile_menu_items ORDER BY sort_order ASC, id ASC')->fetchAll();
$settingImagePreview = static function (?string $value): string {
    $value = trim((string)$value);
    if ($value === '') {
        return '';
    }
    if (preg_match('#^(https?:)?//#i', $value) || str_starts_with($value, '/')) {
        return $value;
    }
    return '../' . ltrim($value, '/');
};
$avatarPreview = $settingImagePreview;
admin_header('界面配置');
admin_flash($message);
admin_flash($error, 'danger');
$labels = [
    'site_name' => '应用名称', 'splash_title' => '启动页标题', 'splash_logo_text' => '启动页Logo文字/字母', 'site_logo_image' => '站点Logo图片地址', 'admin_login_logo_image' => '后台登录Logo图片地址', 'default_user_avatar_image' => '默认用户头像图片地址', 'splash_delay' => '启动页跳转秒数',
    'notice_icon' => '公告左侧图标', 'notice_text' => '公告滚动文字',
    'home_empty_icon' => '空状态图标', 'home_basic_tab' => '基础 Tab 文案', 'home_advanced_tab' => '进阶 Tab 文案',
    'nav_home_icon' => '首页导航图标', 'nav_home_label' => '首页导航文字', 'nav_profile_icon' => '我的导航图标', 'nav_profile_label' => '我的导航文字',
    'vip_rights_title' => 'VIP权益标题', 'vip_rights_text' => 'VIP权益说明', 'vip_agreement_title' => '会员服务协议标题', 'vip_agreement_content' => '会员服务协议内容', 'profile_guest_text' => '未登录提示',
    'profile_coin_label' => '余额名称', 'profile_coin_value' => '余额展示值',
    'announcement_title' => '公告标题', 'announcement_content' => '公告内容',
    'contact_title' => '客服页标题', 'contact_wechat' => '客服微信（留空则前台不显示）', 'contact_qq' => '客服邮箱', 'contact_text' => '客服说明',
    'login_page_title' => '登录页标题', 'login_page_heading' => '登录页顶部文字（如：登录轻瑜）', 'login_page_submit_text' => '登录按钮文字', 'login_page_switch_text' => '登录页注册入口文字', 'login_page_tip' => '登录页底部说明',
    'login_phone_placeholder' => '登录手机号占位文字', 'login_password_placeholder' => '登录密码占位文字',
    'register_page_title' => '注册页标题', 'register_page_heading' => '注册页顶部文字（如：注册轻瑜）', 'register_page_submit_text' => '注册按钮文字', 'register_page_switch_text' => '注册页返回登录文字', 'register_page_tip' => '注册页底部说明',
    'admin_login_page_title' => '后台登录页标题', 'admin_login_heading' => '后台登录主标题', 'admin_login_description' => '后台登录说明', 'admin_login_button_text' => '后台登录按钮文字', 'admin_login_phone_placeholder' => '后台登录手机号占位文字', 'admin_login_password_placeholder' => '后台登录密码占位文字', 'admin_login_tip' => '后台登录底部提示',
    'privacy_title' => '隐私政策标题', 'privacy_content' => '隐私政策内容',
    'about_title' => '关于页标题', 'about_content' => '关于页内容',
    'hupijiao_gateway' => '虎皮椒下单网关地址', 'hupijiao_query_gateway' => '虎皮椒查单网关地址', 'hupijiao_appid' => '虎皮椒 AppID', 'hupijiao_appsecret' => '虎皮椒 AppSecret', 'hupijiao_payment' => '支付方式 wechat/alipay',
    'app_access_key' => 'APP入口密钥', 'app_access_cookie_days' => '入口Cookie有效天数', 'app_access_page_title' => 'APP下载页标题', 'app_access_page_subtitle' => 'APP下载页副标题',
    'app_android_label' => '安卓下载按钮文案', 'app_ios_label' => '苹果下载按钮文案', 'app_access_denied_message' => 'APP下载页底部提示',
];
$textareaKeys = ['vip_rights_text', 'vip_agreement_content', 'notice_text', 'announcement_content', 'contact_text', 'privacy_content', 'about_content', 'admin_login_description', 'admin_login_tip', 'app_access_page_subtitle', 'app_access_denied_message'];
$imageKeys = ['site_logo_image', 'admin_login_logo_image', 'default_user_avatar_image'];
?>
<form method="post" class="admin-form admin-panel" enctype="multipart/form-data">
    <input type="hidden" name="section" value="settings">
    <h2>页面文案 / 会员弹窗</h2>
    <div class="admin-form-grid">
        <?php foreach ($labels as $key => $label): ?>
            <label><?= htmlspecialchars($label) ?>
                <?php if (in_array($key, $textareaKeys, true)): ?>
                    <textarea name="settings[<?= htmlspecialchars($key) ?>]" rows="3"><?= htmlspecialchars($settings[$key] ?? '') ?></textarea>
                <?php elseif (in_array($key, $imageKeys, true)): ?>
                    <input name="settings[<?= htmlspecialchars($key) ?>]" value="<?= htmlspecialchars($settings[$key] ?? '') ?>" placeholder="可填写图片路径，或使用下方上传替换">
                    <input name="<?= htmlspecialchars($key) ?>_file" type="file" accept="image/*">
                    <?php if (!empty($settings[$key])): ?>
                        <img class="admin-setting-preview" src="<?= htmlspecialchars($settingImagePreview($settings[$key] ?? '')) ?>" alt="<?= htmlspecialchars($label) ?>" style="display:block;width:84px;height:84px;object-fit:cover;border-radius:16px;background:#f4f5f9;border:1px solid #e3e7ef;margin-top:8px;">
                    <?php endif; ?>
                <?php else: ?>
                    <input name="settings[<?= htmlspecialchars($key) ?>]" value="<?= htmlspecialchars($settings[$key] ?? '') ?>">
                <?php endif; ?>
            </label>
        <?php endforeach; ?>
    </div>
    <button class="admin-btn">保存界面配置</button>
</form>

<section class="admin-panel">
    <h2>新增首页头像</h2>
    <p class="admin-desc">可上传头像图片，也可以直接填写图片路径。新增后会出现在首页横向头像筛选区，视频发布时也可以绑定。</p>
    <form method="post" class="admin-form" enctype="multipart/form-data">
        <input type="hidden" name="section" value="avatar_create">
        <div class="admin-form-grid">
            <label>名称<input name="name" placeholder="例如：鱼鱼"></label>
            <label>头像路径<input name="avatar" value="assets/uploads/covers/avatar.svg"></label>
            <label>上传头像<input name="avatar_file" type="file" accept="image/*"></label>
            <label>徽标<input name="badge" placeholder="例如：🧊"></label>
            <label>排序<input name="sort_order" type="number" value="<?= count($avatars) + 1 ?>"></label>
            <label class="admin-check">启用<input name="status" type="checkbox" checked></label>
        </div>
        <button class="admin-btn">新增头像</button>
    </form>
</section>

<section class="admin-panel">
    <h2>首页横向头像管理</h2>
    <div style="display:none" aria-hidden="true">
        <?php foreach ($avatars as $row): ?>
            <?php $updateFormId = 'avatar-update-' . (int)$row['id']; ?>
            <?php $deleteFormId = 'avatar-delete-' . (int)$row['id']; ?>
            <form id="<?= htmlspecialchars($updateFormId) ?>" method="post" enctype="multipart/form-data">
                <input type="hidden" name="section" value="avatar_update">
                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
            </form>
            <form id="<?= htmlspecialchars($deleteFormId) ?>" method="post">
                <input type="hidden" name="section" value="avatar_delete">
                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
            </form>
        <?php endforeach; ?>
    </div>
    <div class="admin-table-wrap"><table class="admin-table"><tr><th>ID</th><th>预览</th><th>名称</th><th>头像路径 / 上传替换</th><th>徽标</th><th>排序</th><th>启用</th><th>操作</th></tr>
        <?php foreach ($avatars as $row): ?>
            <?php $updateFormId = 'avatar-update-' . (int)$row['id']; ?>
            <?php $deleteFormId = 'avatar-delete-' . (int)$row['id']; ?>
            <tr>
                <td><?= (int)$row['id'] ?></td>
                <td><img class="admin-avatar-thumb" src="<?= htmlspecialchars($avatarPreview($row['avatar'] ?: 'assets/uploads/covers/avatar.svg')) ?>" alt=""></td>
                <td><input form="<?= htmlspecialchars($updateFormId) ?>" name="name" value="<?= htmlspecialchars($row['name']) ?>"></td>
                <td><input form="<?= htmlspecialchars($updateFormId) ?>" name="avatar" value="<?= htmlspecialchars($row['avatar']) ?>"><input form="<?= htmlspecialchars($updateFormId) ?>" name="avatar_file" type="file" accept="image/*"></td>
                <td><input form="<?= htmlspecialchars($updateFormId) ?>" name="badge" value="<?= htmlspecialchars($row['badge'] ?? '') ?>"></td>
                <td><input form="<?= htmlspecialchars($updateFormId) ?>" name="sort_order" type="number" value="<?= (int)$row['sort_order'] ?>"></td>
                <td><input form="<?= htmlspecialchars($updateFormId) ?>" name="status" type="checkbox" value="1" <?= !empty($row['status']) ? 'checked' : '' ?>></td>
                <td><button form="<?= htmlspecialchars($updateFormId) ?>" class="admin-btn small" type="submit">保存</button> <button form="<?= htmlspecialchars($deleteFormId) ?>" class="admin-btn small danger-btn" type="submit" onclick="return confirm('确定删除这个头像吗？相关视频会取消头像绑定。')">删除</button></td>
            </tr>
        <?php endforeach; ?>
    </table></div>
</section>

<form method="post" class="admin-form admin-panel">
    <input type="hidden" name="section" value="menus">
    <h2>个人中心菜单</h2>
    <div class="admin-table-wrap"><table class="admin-table"><tr><th>标题</th><th>副标题</th><th>链接</th><th>动作</th><th>可见</th><th>排序</th><th>启用</th></tr>
        <?php for ($i = 0; $i < max(8, count($menus) + 2); $i++): $row = $menus[$i] ?? ['title'=>'','subtitle'=>'','url'=>'#','action'=>'','visibility'=>'all','sort_order'=>$i+1,'status'=>1]; ?>
            <tr>
                <td><input name="menus[title][]" value="<?= htmlspecialchars($row['title']) ?>"></td>
                <td><input name="menus[subtitle][]" value="<?= htmlspecialchars($row['subtitle'] ?? '') ?>"></td>
                <td><input name="menus[url][]" value="<?= htmlspecialchars($row['url'] ?? '#') ?>"></td>
                <td><select name="menus[action][]"><option value="">普通链接</option><option value="open_vip" <?= ($row['action'] ?? '') === 'open_vip' ? 'selected' : '' ?>>打开会员弹窗</option></select></td>
                <td><select name="menus[visibility][]"><option value="all" <?= $row['visibility'] === 'all' ? 'selected' : '' ?>>全部</option><option value="guest" <?= $row['visibility'] === 'guest' ? 'selected' : '' ?>>游客</option><option value="user" <?= $row['visibility'] === 'user' ? 'selected' : '' ?>>登录用户</option></select></td>
                <td><input name="menus[sort_order][]" type="number" value="<?= (int)$row['sort_order'] ?>"></td>
                <td><input name="menus[status][<?= $i ?>]" type="checkbox" <?= !empty($row['status']) ? 'checked' : '' ?>></td>
            </tr>
        <?php endfor; ?>
    </table></div>
    <button class="admin-btn">保存菜单</button>
</form>
<?php admin_footer(); ?>
<?php
require_once __DIR__ . '/_layout.php';
$act = $_POST['act'] ?? '';
$notice = '';

if ($act === 'upd_admin' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)$_POST['id'];
    $name = trim($_POST['name'] ?? '');
    $newPass = trim($_POST['new_pass'] ?? '');
    if ($id > 0 && $name !== '') {
        if ($newPass !== '') {
            $salt = substr(md5(uniqid()), 0, 6);
            $hash = md5(md5($newPass) . $salt);
            $pdo->prepare("UPDATE km_admin SET name=?, salt=?, pass=? WHERE id=?")->execute([$name, $salt, $hash, $id]);
            $notice = "管理员 [{$name}] 账号与密码已更新！";
        } else {
            $pdo->prepare("UPDATE km_admin SET name=? WHERE id=?")->execute([$name, $id]);
            $notice = "管理员账号名称已更新！";
        }
    }
}

if ($act === 'upd_user' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid = (int)$_POST['uid'];
    $newPass = trim($_POST['new_pass'] ?? '');
    if ($uid > 0 && $newPass !== '') {
        $salt = substr(md5(uniqid()), 0, 6);
        $hash = md5(md5($newPass) . $salt);
        $pdo->prepare("UPDATE jieqi_system_users SET salt=?, pass=? WHERE uid=?")->execute([$salt, $hash, $uid]);
        $notice = "会员 #{$uid} 登录密码已重置！";
    }
}

$admins = $pdo->query("SELECT id, name FROM km_admin ORDER BY id ASC")->fetchAll();
$kw = trim($_GET['kw'] ?? '');
if ($kw !== '') {
    $st = $pdo->prepare("SELECT uid, uname, name FROM jieqi_system_users WHERE uname LIKE ? OR name LIKE ? OR uid = ? LIMIT 30");
    $st->execute(["%{$kw}%", "%{$kw}%", (int)$kw]);
    $users = $st->fetchAll();
} else {
    $users = $pdo->query("SELECT uid, uname, name FROM jieqi_system_users ORDER BY uid DESC LIMIT 20")->fetchAll();
}

render_admin_header('users', '账号安全 - 書社CMS');
if ($notice) echo "<div class='alert'>✅ " . h($notice) . "</div>";
?>
<div class="panel">
    <div class="panel-title"><span>后台管理员账号（km_admin）</span></div>
    <table>
        <tr><th>ID</th><th>当前账号</th><th>修改账号名</th><th>重置新密码（留空不改）</th><th>操作</th></tr>
        <?php foreach ($admins as $a): ?>
        <tr>
            <form method="post" action="/admin/users.php">
                <input type="hidden" name="act" value="upd_admin">
                <input type="hidden" name="id" value="<?= $a['id'] ?>">
                <td><?= $a['id'] ?></td>
                <td><strong><?= h($a['name']) ?></strong></td>
                <td><input type="text" name="name" value="<?= h($a['name']) ?>" required style="padding:5px 8px; border:1px solid #dcdfe6; border-radius:3px;"></td>
                <td><input type="text" name="new_pass" placeholder="输入新密码" style="padding:5px 8px; border:1px solid #dcdfe6; border-radius:3px;"></td>
                <td><button type="submit" class="btn btn-sm">保存修改</button></td>
            </form>
        </tr>
        <?php endforeach; ?>
    </table>
</div>

<div class="panel">
    <div class="panel-title"><span>前台注册会员管理（jieqi_system_users）</span></div>
    <form method="get" action="/admin/users.php" style="display:flex; gap:8px; margin-bottom:14px;">
        <input type="text" name="kw" value="<?= h($kw) ?>" placeholder="输入 UID、用户名或昵称搜索..." style="flex:1; padding:8px 10px; border:1px solid #dcdfe6; border-radius:3px;">
        <button type="submit" class="btn">搜索会员</button>
    </form>
    <table>
        <tr><th>UID</th><th>用户名</th><th>昵称</th><th>重置登录密码</th><th>操作</th></tr>
        <?php foreach ($users as $u): ?>
        <tr>
            <form method="post" action="/admin/users.php">
                <input type="hidden" name="act" value="upd_user">
                <input type="hidden" name="uid" value="<?= $u['uid'] ?>">
                <td><?= $u['uid'] ?></td>
                <td><?= h($u['uname']) ?></td>
                <td><?= h($u['name']) ?></td>
                <td><input type="text" name="new_pass" required placeholder="输入新密码" style="padding:5px 8px; border:1px solid #dcdfe6; border-radius:3px;"></td>
                <td><button type="submit" class="btn btn-blue btn-sm">重置密码</button></td>
            </form>
        </tr>
        <?php endforeach; ?>
    </table>
</div>
<?php render_admin_footer(); ?>

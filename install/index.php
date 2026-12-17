<?php
header('Content-Type: text/html; charset=utf-8');
$lockFile = __DIR__ . '/install.lock';
if (is_file($lockFile)) {
    die('<div style="font-family:sans-serif;text-align:center;padding:80px 20px;"><h2>✅ 系统已完成安装并锁定</h2><p style="color:#666;">如需重新执行安装向导，请删除 <code>/install/install.lock</code> 文件后再刷新。</p><p><a href="/" style="color:#009688;">返回首页</a> ｜ <a href="/admin/" style="color:#009688;">进入后台</a></p></div>');
}
$step = max(1, min(4, (int)($_GET['step'] ?? 1)));
$err  = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 3) {
    $dbHost = trim($_POST['db_host'] ?? '127.0.0.1');
    $dbName = trim($_POST['db_name'] ?? '');
    $dbUser = trim($_POST['db_user'] ?? '');
    $dbPass = trim($_POST['db_pass'] ?? '');
    $sName  = trim($_POST['site_name'] ?? '書社文學');
    $txtDir = rtrim(trim($_POST['txt_dir'] ?? dirname(__DIR__) . '/files/txt'), '/');
    $imgDir = rtrim(trim($_POST['img_dir'] ?? dirname(__DIR__) . '/files/image'), '/');
    $admU   = trim($_POST['adm_user'] ?? 'admin');
    $admP   = trim($_POST['adm_pass'] ?? '');
    if ($dbName === '' || $dbUser === '' || $admU === '' || strlen($admP) < 4) {
        $err = '请完整填写数据库信息，且管理员密码不能少于 4 位！';
        $step = 2;
    } else {
        try {
            $pdo = new PDO("mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4", $dbUser, $dbPass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $sqls = [
                "CREATE TABLE IF NOT EXISTS km_admin (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(60) DEFAULT '', nick VARCHAR(60) DEFAULT '', salt VARCHAR(16) DEFAULT '6bb92a', pass VARCHAR(64) DEFAULT '', UNIQUE KEY uk_name (name)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
                "CREATE TABLE IF NOT EXISTS jieqi_article_article (articleid INT AUTO_INCREMENT PRIMARY KEY, siteid INT DEFAULT 0, postdate INT DEFAULT 0, lastupdate INT DEFAULT 0, articlename VARCHAR(100) DEFAULT '', keywords VARCHAR(150) DEFAULT '', initial CHAR(1) DEFAULT '', authorid INT DEFAULT 0, author VARCHAR(60) DEFAULT '', sortid SMALLINT DEFAULT 1, typeid SMALLINT DEFAULT 0, intro TEXT, notice TEXT, setting TEXT, lastvolumeid INT DEFAULT 0, lastvolume VARCHAR(100) DEFAULT '', lastchapterid INT DEFAULT 0, lastchapter VARCHAR(150) DEFAULT '', chapters SMALLINT DEFAULT 0, size INT DEFAULT 0, fullflag TINYINT DEFAULT 0, imgflag TINYINT DEFAULT 0, display TINYINT DEFAULT 0, allvisit INT DEFAULT 0, monthvisit INT DEFAULT 0, weekvisit INT DEFAULT 0, dayvisit INT DEFAULT 0, allvote INT DEFAULT 0, monthvote INT DEFAULT 0, weekvote INT DEFAULT 0, dayvote INT DEFAULT 0, INDEX idx_sort_update (sortid, lastchapterid, lastupdate), INDEX idx_sort_visit (sortid, lastchapterid, allvisit), INDEX idx_last_update (lastchapterid, lastupdate)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
                "CREATE TABLE IF NOT EXISTS jieqi_article_chapter (chapterid INT AUTO_INCREMENT PRIMARY KEY, siteid INT DEFAULT 0, articleid INT DEFAULT 0, articlename VARCHAR(100) DEFAULT '', volumeid INT DEFAULT 0, posterid INT DEFAULT 0, poster VARCHAR(60) DEFAULT '', postdate INT DEFAULT 0, lastupdate INT DEFAULT 0, chaptername VARCHAR(150) DEFAULT '', chapterorder SMALLINT DEFAULT 0, chaptertype TINYINT DEFAULT 0, display TINYINT DEFAULT 0, INDEX idx_aid_order (articleid, chapterorder)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
                "CREATE TABLE IF NOT EXISTS jieqi_system_users (uid INT AUTO_INCREMENT PRIMARY KEY, uname VARCHAR(60) DEFAULT '', name VARCHAR(60) DEFAULT '', pass VARCHAR(64) DEFAULT '', groupid SMALLINT DEFAULT 3, regdate INT DEFAULT 0, lastlogin INT DEFAULT 0, email VARCHAR(100) DEFAULT '', sign VARCHAR(255) DEFAULT '', UNIQUE KEY uk_uname (uname)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
                "CREATE TABLE IF NOT EXISTS jieqi_article_bookcase (caseid INT AUTO_INCREMENT PRIMARY KEY, articleid INT DEFAULT 0, articlename VARCHAR(100) DEFAULT '', userid INT DEFAULT 0, username VARCHAR(60) DEFAULT '', chapterid INT DEFAULT 0, chaptername VARCHAR(150) DEFAULT '', chapterorder SMALLINT DEFAULT 0, joindate INT DEFAULT 0, lastvisit INT DEFAULT 0, INDEX idx_uid (userid)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
                "CREATE TABLE IF NOT EXISTS jieqi_article_report (id INT AUTO_INCREMENT PRIMARY KEY, articleid INT DEFAULT 0, articlename VARCHAR(100) DEFAULT '', chapterid INT DEFAULT 0, chaptername VARCHAR(150) DEFAULT '', reason VARCHAR(50) DEFAULT '', remark VARCHAR(255) DEFAULT '', ip VARCHAR(45) DEFAULT '', status TINYINT DEFAULT 0, addtime INT DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
                "CREATE TABLE IF NOT EXISTS jieqi_article_review (id INT AUTO_INCREMENT PRIMARY KEY, articleid INT DEFAULT 0, articlename VARCHAR(100) DEFAULT '', userid INT DEFAULT 0, username VARCHAR(60) DEFAULT '', content TEXT NOT NULL, ip VARCHAR(45) DEFAULT '', addtime INT DEFAULT 0, INDEX idx_aid (articleid)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
            ];
            foreach ($sqls as $q) $pdo->exec($q);
            $chkKm = $pdo->prepare("SELECT id FROM km_admin WHERE name = ? LIMIT 1");
            $chkKm->execute([$admU]);
            if (!$chkKm->fetch()) {
                $salt = '6bb92a';
                $pdo->prepare("INSERT INTO km_admin (name, nick, salt, pass) VALUES (?, ?, ?, ?)")->execute([$admU, '管理员', $salt, md5(md5($admP) . $salt)]);
            }
            $chk = $pdo->prepare("SELECT uid FROM jieqi_system_users WHERE uname = ? LIMIT 1");
            $chk->execute([$admU]);
            if ($chk->fetch()) {
                $pdo->prepare("UPDATE jieqi_system_users SET pass = ?, groupid = 2 WHERE uname = ?")->execute([md5($admP), $admU]);
            } else {
                $pdo->prepare("INSERT INTO jieqi_system_users (uname, name, pass, groupid, regdate) VALUES (?, ?, ?, 2, ?)")->execute([$admU, $admU, md5($admP), time()]);
            }
            if (!is_dir($txtDir)) @mkdir($txtDir, 0755, true);
            if (!is_dir($imgDir)) @mkdir($imgDir, 0755, true);

            // 同步更新 config.php 与 site_settings.json（防止 JSON 缓存覆盖新数据库配置）
            $cfgFile = __DIR__ . '/../config.php';
            $cfgCode = file_get_contents($cfgFile);
            $newMap  = [
                'db_host'   => $dbHost,
                'db_name'   => $dbName,
                'db_user'   => $dbUser,
                'db_pass'   => $dbPass,
                'txt_url'   => $txtDir,
                'img_url'   => $imgDir,
                'site_name' => $sName,
            ];
            foreach ($newMap as $k => $v) {
                $cfgCode = preg_replace('/([\'\"]' . $k . '[\'\"]\s*=>\s*)[\'\"][^\'\"]*[\'\"]/', '${1}' . var_export($v, true), $cfgCode);
            }
            file_put_contents($cfgFile, $cfgCode);

            $jsonFile = __DIR__ . '/../site_settings.json';
            if (is_file($jsonFile)) {
                $jData = json_decode(file_get_contents($jsonFile), true) ?: [];
                $jData = array_merge($jData, $newMap);
                file_put_contents($jsonFile, json_encode($jData, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            }

            file_put_contents($lockFile, date('Y-m-d H:i:s'));
            array_map('unlink', glob(__DIR__ . '/../runtime/cache/*.php') ?: []);
            $step = 4;
        } catch (Throwable $e) {
            $err = '数据库连接或建表失败：' . $e->getMessage();
            $step = 2;
        }
    }
}
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>小说 CMS 安装向导</title>
<style>*{box-sizing:border-box;margin:0;padding:0}body{font-family:sans-serif;background:#f1f5f9;color:#1e293b;padding:30px 15px}.card{max-width:560px;margin:0 auto;background:#fff;border-radius:12px;box-shadow:0 8px 20px rgba(0,0,0,.06);overflow:hidden}.hd{background:#009688;color:#fff;padding:22px;text-align:center}.bd{padding:24px}.row{margin-bottom:12px}.row label{display:block;font-size:13px;font-weight:600;margin-bottom:4px;color:#475569}.row input{width:100%;height:38px;padding:0 10px;border:1px solid #cbd5e1;border-radius:6px}.btn{display:block;width:100%;height:42px;line-height:42px;text-align:center;background:#009688;color:#fff;border:none;border-radius:6px;font-size:15px;font-weight:600;cursor:pointer;text-decoration:none;margin-top:10px}.err{background:#fef2f2;color:#dc2626;padding:10px;border-radius:6px;margin-bottom:14px;font-size:13px}table{width:100%;border-collapse:collapse;margin-bottom:16px;font-size:14px}td,th{padding:9px;border-bottom:1px solid #e2e8f0;text-align:left}</style></head>
<body><div class="card"><div class="hd"><h2>📚 小说 CMS 独立安装向导</h2><p style="font-size:12px;opacity:.9;margin-top:4px;">步骤 <?= $step ?> / 3</p></div><div class="bd">
<?php if ($err): ?><div class="err">⚠️ <?= htmlspecialchars($err) ?></div><?php endif; ?>
<?php if ($step === 1): $okPhp = version_compare(PHP_VERSION, '7.4.0', '>='); $okPdo = extension_loaded('pdo_mysql'); $okCfg = is_writable(__DIR__ . '/../config.php'); ?>
<table><tr><th>环境检测</th><th>要求</th><th>状态</th></tr>
<tr><td>PHP 版本</td><td>≥ 7.4</td><td><?= $okPhp ? '<b style="color:#10b981;">✓ '.PHP_VERSION.'</b>' : '<b style="color:#ef4444;">✗ 过低</b>' ?></td></tr>
<tr><td>PDO_MySQL</td><td>开启</td><td><?= $okPdo ? '<b style="color:#10b981;">✓ 正常</b>' : '<b style="color:#ef4444;">✗ 缺失</b>' ?></td></tr>
<tr><td>config.php</td><td>可写</td><td><?= $okCfg ? '<b style="color:#10b981;">✓ 可写</b>' : '<b style="color:#ef4444;">✗ 不可写</b>' ?></td></tr></table>
<?php if ($okPhp && $okPdo && $okCfg): ?><a href="?step=2" class="btn">下一步：配置数据库与站长账号 →</a><?php else: ?><div class="err">请先解决上方标红项后再刷新本页！</div><?php endif; ?>
<?php elseif ($step === 2): ?>
<form method="post" action="?step=3">
<div class="row"><label>数据库主机（推荐填 127.0.0.1）</label><input type="text" name="db_host" value="127.0.0.1" required></div>
<div class="row"><label>数据库名</label><input type="text" name="db_name" required></div>
<div class="row"><label>数据库用户名</label><input type="text" name="db_user" required></div>
<div class="row"><label>数据库密码</label><input type="text" name="db_pass" required></div>
<div class="row"><label>网站名称</label><input type="text" name="site_name" value="書社文學" required></div>
<div class="row"><label>本地 TXT 小说存储根目录 <span style="color:#94a3b8;font-weight:normal;">（支持填写任意目录绝对路径，默认自动在当前站点下创建）</span></label><input type="text" name="txt_dir" value="<?= htmlspecialchars(dirname(__DIR__) . '/files/txt') ?>" required></div>
<div class="row"><label>本地封面图片存储根目录 <span style="color:#94a3b8;font-weight:normal;">（支持填写任意目录绝对路径，如共享源站封面库）</span></label><input type="text" name="img_dir" value="<?= htmlspecialchars(dirname(__DIR__) . '/files/image') ?>" required></div>
<div class="row"><label>后台管理员账号</label><input type="text" name="adm_user" value="admin" required></div>
<div class="row"><label>后台管理员密码（至少4位）</label><input type="text" name="adm_pass" required></div>
<button type="submit" class="btn">🚀 立即执行安装并写入配置</button></form>
<?php else: ?>
<div style="text-align:center;padding:16px 0;"><h3 style="color:#10b981;margin-bottom:10px;">🎉 安装成功！</h3><p style="font-size:13px;color:#666;margin-bottom:18px;">安装锁 <code>/install/install.lock</code> 已自动生成。</p>
<a href="/" class="btn">🏠 进入网站首页</a><a href="/admin/" class="btn" style="background:#0284c7;">⚙️ 进入后台管理</a></div>
<?php endif; ?></div></div></body></html>

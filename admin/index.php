<?php
require_once __DIR__ . '/../config.php';

$cfgFile = __DIR__ . '/../site_settings.json';
$cfg = file_exists($cfgFile) ? (json_decode(file_get_contents($cfgFile), true) ?: []) : [];

if (isset($_GET['logout']) || ($_GET['act'] ?? '') === 'logout') {
    unset($_SESSION['is_admin'], $_SESSION['admin_name']);
    echo "<script>location.replace('/admin/index.php');</script>";
    exit;
}

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_pass'])) {
    $uName = trim($_POST['admin_name'] ?? 'admin');
    $uPass = trim($_POST['admin_pass'] ?? '');
    $ok = false;

    $stmt = $pdo->prepare("SELECT id, name, nick, salt, pass FROM km_admin WHERE name = ? LIMIT 1");
    $stmt->execute([$uName]);
    $adm = $stmt->fetch();

    if ($adm && (
        $adm['pass'] === md5(md5($uPass) . $adm['salt']) ||
        $adm['pass'] === md5($uPass . $adm['salt']) ||
        $adm['pass'] === sha1($uPass . $adm['salt']) ||
        $adm['pass'] === md5($uPass)
    )) {
        $ok = true;
        $_SESSION['admin_name'] = $adm['nick'] ?: $adm['name'];
    }

    if ($ok) {
        $_SESSION['is_admin'] = true;
        echo "<script>location.replace('/admin/index.php');</script>";
        exit;
    } else {
        $err = '管理员账号或密码错误';
    }
}

if (empty($_SESSION['is_admin'])):
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/favicon.png?v=6">
    <link rel="shortcut icon" href="/favicon.ico?v=6">
    <title>書社CMS - 后台登录</title>
    <style>
        body { background:#20222A; font-family:-apple-system,"PingFang SC",sans-serif; display:flex; align-items:center; justify-content:center; height:100vh; margin:0; }
        .login-box { background:#fff; width:360px; padding:30px; border-radius:4px; box-shadow:0 4px 16px rgba(0,0,0,.3); }
        .login-box h2 { text-align:center; color:#009688; margin:0 0 20px; font-size:20px; }
        .login-box input { width:100%; box-sizing:border-box; padding:10px 12px; border:1px solid #dcdfe6; border-radius:3px; margin-bottom:14px; font-size:14px; }
        .login-box button { width:100%; padding:10px; background:#009688; color:#fff; border:none; border-radius:3px; font-size:15px; cursor:pointer; }
    </style>
</head>
<body>
<div class="login-box">
    <h2>書社CMS 管理登录</h2>
    <?php if ($err): ?><p style="color:#FF5722; font-size:13px; margin-bottom:10px;"><?= h($err) ?></p><?php endif; ?>
    <form method="post" action="/admin/index.php">
        <input type="text" name="admin_name" value="admin" required placeholder="管理员账号">
        <input type="password" name="admin_pass" required placeholder="管理员密码">
        <button type="submit">登 录</button>
    </form>
</div>
</body>
</html>
<?php exit; endif;

require_once __DIR__ . '/_layout.php';
$tab = $_GET['tab'] ?? 'overview';
$act = $_POST['act'] ?? $_GET['act'] ?? '';
$notice = '';

if ($act === 'save_params' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $cfg['site_name']    = trim($_POST['site_name'] ?? '書社文學');
    $cfg['rec_ids']      = trim($_POST['rec_ids'] ?? '');
    $cfg['footer_line1'] = trim($_POST['footer_line1'] ?? '');
    $cfg['footer_line2'] = trim($_POST['footer_line2'] ?? '');
    $cfg['copyright']    = trim($_POST['copyright'] ?? '');
    save_site_config($cfg);
    $notice = '参数设置已保存！';
    $tab = 'params';
}

if ($act === 'save_filter' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $cfg['replace_rules'] = trim($_POST['replace_rules'] ?? '');
    save_site_config($cfg);
    $notice = '过滤替换规则已保存，阅读页正文已实时生效！';
    $tab = 'filter';
}

if ($act === 'save_links' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $links = [];
    foreach (explode("\n", str_replace("\r", "", trim($_POST['links_raw'] ?? ''))) as $line) {
        if (strpos($line, '|') !== false) {
            [$n, $u] = array_map('trim', explode('|', $line, 2));
            if ($n !== '' && $u !== '') $links[] = ['name' => $n, 'url' => $u];
        }
    }
    $cfg['links'] = $links;
    $cfg['disclaimer'] = trim($_POST['disclaimer'] ?? '');
    save_site_config($cfg);
    array_map('unlink', glob(__DIR__ . '/../runtime/cache/*.php') ?: []);
    $notice = '友情链接与底部免责声明已保存！';
    $tab = 'links';
}

if ($act === 'save_tongji' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $cfg['tongji_code'] = trim($_POST['tongji_code'] ?? '');
    save_site_config($cfg);
    $notice = '统计代码已保存，全站页面底部已生效！';
    $tab = 'tongji';
}

if ($act === 'del_book') {
    $aid = (int)($_GET['aid'] ?? 0);
    if ($aid > 0) {
        $pdo->prepare("DELETE FROM jieqi_article_chapter WHERE articleid = ?")->execute([$aid]);
        $pdo->prepare("DELETE FROM jieqi_article_article WHERE articleid = ?")->execute([$aid]);
        $pdo->prepare("DELETE FROM jieqi_article_bookcase WHERE articleid = ?")->execute([$aid]);
        $notice = "已彻底删除书号 #{$aid} 及其章节与书架记录";
    }
    $tab = 'books';
}

if ($act === 'clean_empty') {
    $cnt = $pdo->exec("DELETE FROM jieqi_article_article WHERE lastchapterid = 0 OR chapters = 0");
    $notice = "已清理 {$cnt} 本无章节空书";
    $tab = 'books';
}

render_admin_header($tab);
if ($notice) echo "<div class='alert'>✅ " . h($notice) . "</div>";
?>
<?php if ($tab === 'overview'):
    $bookCount = $pdo->query("SELECT COUNT(*) FROM jieqi_article_article")->fetchColumn();
    $chapCount = $pdo->query("SELECT COUNT(*) FROM jieqi_article_chapter")->fetchColumn();
    $userCount = $pdo->query("SELECT COUNT(*) FROM jieqi_system_users")->fetchColumn();
    $freeGb = round(@disk_free_space('/') / 1073741824, 1);
    $totalGb = round(@disk_total_space('/') / 1073741824, 1);
?>
<div class="panel">
    <div class="panel-title"><span>数据统计概览</span><span style="font-size:12px; color:#FF5722; font-weight:normal;">安全提示：建议定期在宝塔重命名 /admin 后台目录</span></div>
    <div style="display:grid; grid-template-columns:repeat(3,1fr); gap:14px;">
        <div style="background:#f8f9fa; padding:16px; border:1px solid #eee; border-radius:4px; text-align:center;">
            <div style="font-size:24px; font-weight:700; color:#009688;"><?= (int)$bookCount ?></div><div style="color:#666; margin-top:4px;">全站小说总数</div>
        </div>
        <div style="background:#f8f9fa; padding:16px; border:1px solid #eee; border-radius:4px; text-align:center;">
            <div style="font-size:24px; font-weight:700; color:#1E9FFF;"><?= (int)$chapCount ?></div><div style="color:#666; margin-top:4px;">全站章节总数</div>
        </div>
        <div style="background:#f8f9fa; padding:16px; border:1px solid #eee; border-radius:4px; text-align:center;">
            <div style="font-size:24px; font-weight:700; color:#FFB800;"><?= (int)$userCount ?></div><div style="color:#666; margin-top:4px;">注册会员总数</div>
        </div>
    </div>
</div>
<div class="panel">
    <div class="panel-title"><span>服务器概述</span></div>
    <table>
        <tr><th style="width:180px;">操作系统</th><td><?= php_uname('s') . ' ' . php_uname('m') ?></td></tr>
        <tr><th>PHP版本</th><td><?= PHP_VERSION ?></td></tr>
        <tr><th>当前硬盘</th><td><?= ($totalGb - $freeGb) ?>G / <?= $totalGb ?>G</td></tr>
        <tr><th>服务器时间</th><td><?= date('Y-m-d H:i:s') ?></td></tr>
        <tr><th>脚本内存限制</th><td><?= ini_get('memory_limit') ?></td></tr>
        <tr><th>Session 支持</th><td><?= function_exists('session_start') ? '支持' : '不支持' ?></td></tr>
        <tr><th>WEB服务器信息</th><td><?= h($_SERVER['SERVER_SOFTWARE'] ?? 'Nginx') ?></td></tr>
        <tr><th>封面 / TXT 源站</th><td><?= h(IMG_URL) ?> &nbsp;|&nbsp; <?= h(TXT_URL) ?></td></tr>
    </table>
</div>

<?php elseif ($tab === 'params'): ?>
<div class="panel">
    <div class="panel-title"><span>站点参数设置</span></div>
    <form method="post" action="/admin/index.php?tab=params">
        <input type="hidden" name="act" value="save_params">
        <div class="form-row"><label>网站名称</label><input type="text" name="site_name" value="<?= h($cfg['site_name'] ?? SITE_NAME) ?>"></div>
        <div class="form-row"><label>首页精选推荐书号（用英文逗号隔开，例如：<code>1104,1024,520</code>，留空则自动按人气排行）</label><input type="text" name="rec_ids" value="<?= h($cfg['rec_ids'] ?? '') ?>"></div>
        <div class="form-row"><label>底部声明第一行</label><input type="text" name="footer_line1" value="<?= h($cfg['footer_line1'] ?? '') ?>"></div>
        <div class="form-row"><label>底部声明第二行</label><input type="text" name="footer_line2" value="<?= h($cfg['footer_line2'] ?? '') ?>"></div>
        <div class="form-row"><label>底部版权信息（Copyright）</label><input type="text" name="copyright" value="<?= h($cfg['copyright'] ?? '') ?>"></div>
        <button type="submit" class="btn">保存参数设置</button>
    </form>
</div>

<?php elseif ($tab === 'books'):
    $kw = trim($_GET['kw'] ?? '');
    $sid = isset($_GET['sid']) ? (int)$_GET['sid'] : 0;
    $sortCounts = [];
    foreach ($pdo->query("SELECT sortid, COUNT(*) AS c FROM jieqi_article_article GROUP BY sortid") as $r) {
        $sortCounts[(int)$r['sortid']] = (int)$r['c'];
    }
    $totalAll = array_sum($sortCounts);
    $where = ["1=1"]; $params = [];
    if ($sid > 0) { $where[] = "sortid = ?"; $params[] = $sid; }
    if ($kw !== '') {
        $where[] = "(articlename LIKE ? OR author LIKE ? OR articleid = ?)";
        $params[] = "%{$kw}%"; $params[] = "%{$kw}%"; $params[] = (int)$kw;
    }
    $sql = "SELECT articleid, sortid, articlename, author, (SELECT COUNT(*) FROM jieqi_article_chapter c WHERE c.articleid = jieqi_article_article.articleid AND (c.chaptertype = 0 OR c.chaptertype IS NULL)) AS chapters, allvisit, lastupdate FROM jieqi_article_article WHERE " . implode(" AND ", $where) . " ORDER BY lastupdate DESC LIMIT 40";
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $books = $st->fetchAll();
?>
<div class="panel">
    <div class="panel-title">
        <span>小说数据管理<?= $sid > 0 ? " - " . h(get_sort_name($sid)) . "小说" : "" ?></span>
        <a href="/admin/index.php?tab=books&act=clean_empty" onclick="return confirm('确定删除所有0章节空书？')" class="btn btn-danger btn-sm">一键清理空书</a>
    </div>
    <div class="sub-tabs" style="margin-bottom:12px;">
        <a href="/admin/index.php?tab=books" class="sub-tab-btn <?= $sid === 0 ? 'active' : '' ?>">全部分类 (<?= $totalAll ?>)</a>
        <?php foreach (SORT_MAP as $kSid => $kName): ?>
            <a href="/admin/index.php?tab=books&sid=<?= $kSid ?>" class="sub-tab-btn <?= $sid === $kSid ? 'active' : '' ?>"><?= h($kName) ?> (<?= $sortCounts[$kSid] ?? 0 ?>)</a>
        <?php endforeach; ?>
    </div>
    <form method="get" action="/admin/index.php" style="display:flex; gap:8px; margin-bottom:14px;">
        <input type="hidden" name="tab" value="books">
        <?php if ($sid > 0): ?><input type="hidden" name="sid" value="<?= $sid ?>"><?php endif; ?>
        <input type="text" name="kw" value="<?= h($kw) ?>" placeholder="输入书号ID、书名或作者搜索..." style="flex:1; padding:8px 10px; border:1px solid #cbd5e1; border-radius:6px;">
        <button type="submit" class="btn">搜索小说</button>
    </form>
    <div style="overflow-x:auto;">
        <table>
            <tr><th>书号</th><th>分类</th><th>书名</th><th>作者</th><th>章节数</th><th>操作</th></tr>
            <?php foreach ($books as $b): ?>
            <tr>
                <td><?= $b['articleid'] ?></td>
                <td><?= h(get_sort_name((int)$b['sortid'])) ?></td>
                <td><a href="/book/<?= $b['articleid'] ?>/" target="_blank" style="color:#009688; font-weight:600; text-decoration:none;"><?= h($b['articlename']) ?></a></td>
                <td><?= h($b['author']) ?></td>
                <td><?= $b['chapters'] ?></td>
                <td style="white-space:nowrap;">
                    <a href="/admin/edit_book.php?aid=<?= $b['articleid'] ?>" class="btn btn-blue btn-sm">编辑/封面</a>
                    <a href="/admin/edit_chap.php?aid=<?= $b['articleid'] ?>" class="btn btn-sm">章节</a>
                    <a href="/admin/index.php?tab=books&act=del_book&aid=<?= $b['articleid'] ?>" onclick="return confirm('确定彻底删除《<?= h($b['articlename']) ?>》？')" class="btn btn-danger btn-sm">删除</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>

<?php elseif ($tab === 'filter'): ?>
<div class="panel">
    <div class="panel-title"><span>内容过滤替换（阅读页正文自动生效）</span></div>
    <form method="post" action="/admin/index.php?tab=filter">
        <input type="hidden" name="act" value="save_filter">
        <div class="form-row">
            <label>替换规则（每行一条，格式：<code>原文字=>替换后文字</code>，留空右侧则直接删除该词）</label>
            <textarea name="replace_rules" rows="10" placeholder="例如：&#10;https://xxx.com=>&#10;笔趣阁=>書社文學"><?= h($cfg['replace_rules'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn">保存过滤规则</button>
    </form>
</div>

<?php elseif ($tab === 'links'):
    $linksText = implode("\n", array_map(fn($l) => $l['name'] . ' | ' . $l['url'], $cfg['links'] ?? []));
?>
<div class="panel">
    <div class="panel-title"><span>友情链接管理</span></div>
    <form method="post" action="/admin/index.php?tab=links">
        <input type="hidden" name="act" value="save_links">
        <div class="form-row">
            <label>友情链接列表（每行一条，格式：<code>网站名称 | 网址</code>）</label>
            <textarea name="links_raw" rows="8"><?= h($linksText) ?></textarea>
        </div>
        <div class="form-row">
            <label>底部免责声明（推责话术，显示在首页友情链接下方）</label>
            <textarea name="disclaimer" rows="3"><?= h($cfg['disclaimer'] ?? '本站所有小说为转载作品，所有章节均由网友上传，转载至本站只是为了宣传本书让更多读者欣赏。若涉及版权或侵权问题，请联系我们处理。') ?></textarea>
        </div>
        <button type="submit" class="btn">保存友情链接</button>
    </form>
</div>

<?php elseif ($tab === 'tongji'): ?>
<div class="panel">
    <div class="panel-title"><span>全站统计代码</span></div>
    <form method="post" action="/admin/index.php?tab=tongji">
        <input type="hidden" name="act" value="save_tongji">
        <div class="form-row">
            <label>粘贴第三方统计代码（如 51LA、百度统计、CNZZ 的 <code>&lt;script&gt;...&lt;/script&gt;</code> 代码）</label>
            <textarea name="tongji_code" rows="8"><?= h($cfg['tongji_code'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn">保存统计代码</button>
    </form>
</div>
<?php endif; ?>

<?php render_admin_footer(); ?>

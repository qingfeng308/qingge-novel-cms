<?php
require_once __DIR__ . '/config.php';
$pdo->exec("CREATE TABLE IF NOT EXISTS jieqi_article_request (id INT AUTO_INCREMENT PRIMARY KEY, articlename VARCHAR(100) DEFAULT '', author VARCHAR(60) DEFAULT '', remark VARCHAR(255) DEFAULT '', ip VARCHAR(45) DEFAULT '', status TINYINT DEFAULT 0, addtime INT DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['bname'])) {
    $bname = mb_substr(trim($_POST['bname']), 0, 50);
    $author = mb_substr(trim($_POST['author'] ?? ''), 0, 30);
    $remark = mb_substr(trim($_POST['remark'] ?? ''), 0, 120);
    if ($bname !== '') {
        if (time() - ($_SESSION['last_req_time'] ?? 0) < 15) { $msg = '⏳ 操作太频繁，请 15 秒后再提交求书！'; } else { $_SESSION['last_req_time'] = time();
        $pdo->prepare("INSERT INTO jieqi_article_request (articlename, author, remark, ip, addtime) VALUES (?, ?, ?, ?, ?)")->execute([$bname, $author, $remark, $_SERVER['REMOTE_ADDR'] ?? '', time()]);
        $msg = '✅ 您的求书登记已成功提交，管理员会尽快安排采集上架！';
    }
    }
}
$list = $pdo->query("SELECT * FROM jieqi_article_request ORDER BY id DESC LIMIT 30")->fetchAll();
render_tpl('request', [
    'pageTitle' => '读者求书留言板 - ' . SITE_NAME, 'pageKeywords' => '求书,留言板,' . SITE_NAME, 'pageDesc' => SITE_NAME . '读者求书登记', 'canonical' => '',
    'siteName' => SITE_NAME, 'curYear' => date('Y'), 'tongjiCode' => SITE_CFG['tongji_code'] ?? '', 'cssVer' => @filemtime(__DIR__ . '/css/style.css'),
    'uid' => $_SESSION['uid'] ?? 0, 'uname' => $_SESSION['unick'] ?? ($_SESSION['uname'] ?? '会员中心'),
    'sortMap' => SORT_MAP, 'sortPyMap' => SORT_PY, 'curSort' => -3, 'showSearch' => true, 'kw' => '',
    'msg' => $msg, 'list' => $list,
]);

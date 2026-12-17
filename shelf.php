<?php
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
require_once __DIR__ . '/config.php';

$uid = (int)($_SESSION['uid'] ?? 0);
if ($uid <= 0) { $_REQUEST['act'] = $_GET['act'] = 'in'; require __DIR__ . '/user.php'; exit; }

$act = $_REQUEST['act'] ?? '';
$err = '';
$okMsg = '';

if ($act === 'del') {
    $pdo->prepare("DELETE FROM jieqi_article_bookcase WHERE caseid = ? AND userid = ?")
        ->execute([(int)($_GET['caseid'] ?? 0), $uid]);
    header("Location: /?u=list");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $act === 'quick_add') {
    $q = trim($_POST['book_query'] ?? '');
    if ($q !== '') {
        $st = $pdo->prepare("SELECT articleid, articlename, lastchapterid, lastchapter FROM jieqi_article_article WHERE articleid = ? OR articlename = ? OR articlename LIKE ? LIMIT 1");
        $st->execute([(int)$q, $q, "%{$q}%"]);
        if ($b = $st->fetch()) {
            $aid = (int)$b['articleid'];
            $chk = $pdo->prepare("SELECT caseid FROM jieqi_article_bookcase WHERE userid = ? AND articleid = ? LIMIT 1");
            $chk->execute([$uid, $aid]);
            if ($chk->fetch()) {
                $okMsg = "《{$b['articlename']}》已在书架中！";
            } else {
                $pdo->prepare("INSERT INTO jieqi_article_bookcase (articleid, articlename, userid, username, chapterid, chaptername, joindate, lastvisit) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$aid, $b['articlename'], $uid, $_SESSION['uname'], (int)$b['lastchapterid'], $b['lastchapter'], time(), time()]);
                $okMsg = "已成功添加《{$b['articlename']}》到书架！";
            }
        } else {
            $err = "未找到匹配「{$q}」的小说";
        }
    }
}

$st = $pdo->prepare("SELECT c.caseid, c.articleid, a.sortid, a.articlename, a.author, a.lastchapterid, a.lastchapter FROM jieqi_article_bookcase c LEFT JOIN jieqi_article_article a ON c.articleid = a.articleid WHERE c.userid = ? ORDER BY c.caseid DESC");
$st->execute([$uid]);
$shelfList = $st->fetchAll();
foreach ($shelfList as &$item) {
    $item['sortname'] = get_sort_name((int)($item['sortid'] ?? 0));
}

render_tpl('shelf', [
    'pageTitle' => '会员书架 - ' . SITE_NAME, 'pageKeywords' => SITE_NAME, 'pageDesc' => SITE_NAME, 'canonical' => '',
    'siteName' => SITE_NAME, 'curYear' => date('Y'), 'tongjiCode' => SITE_CFG['tongji_code'] ?? '',
    'cssVer' => @filemtime(__DIR__ . '/css/style.css'), 'uid' => $uid, 'uname' => $_SESSION['uname'] ?? '会员中心',
    'sortMap' => SORT_MAP, 'sortPyMap' => SORT_PY, 'curSort' => 0, 'showSearch' => true, 'kw' => '',
    'err' => $err, 'okMsg' => $okMsg, 'shelfList' => $shelfList, 'shelfCount' => count($shelfList),
]);

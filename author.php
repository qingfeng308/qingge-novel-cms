<?php
require_once __DIR__ . '/config.php';
$author = trim($_GET['name'] ?? '');
if ($author === '' && preg_match('#^/author/([^/]+)#', $_SERVER['REQUEST_URI'] ?? '', $m)) {
    $author = urldecode($m[1]);
}
if ($author === '') { header("Location: /"); exit; }

$st = $pdo->prepare("SELECT articleid, sortid, articlename, author, intro, fullflag, lastchapterid, lastchapter, lastupdate FROM jieqi_article_article WHERE author = ? AND lastchapterid > 0 ORDER BY lastupdate DESC");
$st->execute([$author]);
$books = $st->fetchAll();
$seenIntro = []; $uniqueBooks = [];
foreach ($books as $item) {
    $sig = md5(mb_substr(trim($item['intro'] ?? ''), 0, 40, 'UTF-8'));
    if ($item['intro'] !== '' && isset($seenIntro[$sig])) continue;
    $seenIntro[$sig] = true; $uniqueBooks[] = $item;
}
$books = $uniqueBooks;
foreach ($books as &$b) {
    $b['cover'] = get_cover_url((int)$b['articleid']);
    $b['sortname'] = get_sort_name((int)$b['sortid']);
    $b['status_text'] = (int)$b['fullflag'] === 1 ? '已完结' : '连载中';
    $b['short_intro'] = trim($b['intro']) ?: '暂无作品简介，点击立即在线免费阅读...';
}

$hostUrl = "https://" . ($_SERVER['HTTP_HOST'] ?? 'm.9m.lol');
render_tpl('author', [
    'pageTitle' => "作者{$author}的全部小说作品_" . SITE_NAME,
    'pageKeywords' => "{$author},{$author}全部小说,{$author}新书," . SITE_NAME,
    'pageDesc' => SITE_NAME . "收录作者{$author}的全部小说作品大全及最新章节免费在线阅读。",
    'canonical' => $hostUrl . "/author/" . rawurlencode($author) . "/",
    'siteName' => SITE_NAME, 'curYear' => date('Y'), 'tongjiCode' => SITE_CFG['tongji_code'] ?? '',
    'cssVer' => @filemtime(__DIR__ . '/css/style.css'), 'uid' => $_SESSION['uid'] ?? 0, 'uname' => $_SESSION['uname'] ?? '会员中心',
    'sortMap' => SORT_MAP, 'sortPyMap' => SORT_PY, 'curSort' => 0, 'showSearch' => true, 'kw' => '', 'author' => $author, 'books' => $books,
]);

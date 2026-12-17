<?php
require_once __DIR__ . '/config.php';
$hotBooks = $pdo->query("SELECT articleid, sortid, articlename, author, allvisit FROM jieqi_article_article WHERE lastchapterid > 0 ORDER BY allvisit DESC LIMIT 30")->fetchAll();
$newBooks = $pdo->query("SELECT articleid, sortid, articlename, author, lastupdate FROM jieqi_article_article WHERE lastchapterid > 0 ORDER BY articleid DESC LIMIT 30")->fetchAll();
foreach ($hotBooks as $i => &$b) { $b['rank'] = $i + 1; $b['sortname'] = get_sort_name((int)$b['sortid']); }
foreach ($newBooks as $i => &$b) { $b['rank'] = $i + 1; $b['sortname'] = get_sort_name((int)$b['sortid']); }
render_tpl('top', [
    'pageTitle' => "全站小说排行榜 - " . SITE_NAME, 'pageKeywords' => "小说排行榜,热门小说榜," . SITE_NAME, 'pageDesc' => SITE_NAME . "全站热门小说点击榜与新书榜", 'canonical' => '',
    'siteName' => SITE_NAME, 'curYear' => date('Y'), 'tongjiCode' => SITE_CFG['tongji_code'] ?? '', 'cssVer' => @filemtime(__DIR__ . '/css/style.css'),
    'uid' => $_SESSION['uid'] ?? 0, 'uname' => $_SESSION['unick'] ?? ($_SESSION['uname'] ?? '会员中心'),
    'sortMap' => SORT_MAP, 'sortPyMap' => SORT_PY, 'curSort' => -2, 'showSearch' => true, 'kw' => '',
    'hotBooks' => $hotBooks, 'newBooks' => $newBooks,
]);

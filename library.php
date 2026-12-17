<?php
while (ob_get_level() > 0) { @ob_end_clean(); }
header('Content-Type: text/html; charset=utf-8');
require_once __DIR__ . '/config.php';

$sid  = max(0, (int)($_GET['sid'] ?? 0));
$full = (string)($_GET['full'] ?? '');
$ord  = (($_GET['ord'] ?? 'update') === 'visit') ? 'visit' : 'update';
$orderCol = $ord === 'visit' ? 'allvisit' : 'lastupdate';
$page = max(1, (int)($_GET['p'] ?? 1));
$size = 30; $off = ($page - 1) * $size;

$where = ["lastchapterid > 0"]; $params = [];
if ($sid > 0) { $where[] = "sortid = ?"; $params[] = $sid; }
if ($full === '1') { $where[] = "fullflag = 1"; } elseif ($full === '0') { $where[] = "fullflag = 0"; }
$wSql = implode(' AND ', $where);

$totSt = $pdo->prepare("SELECT COUNT(*) FROM jieqi_article_article WHERE {$wSql}");
$totSt->execute($params);
$total = (int)$totSt->fetchColumn();
$maxP  = max(1, (int)ceil($total / $size));

$st = $pdo->prepare("SELECT articleid, articlename, author, sortid, lastchapterid, lastchapter, lastupdate FROM jieqi_article_article WHERE {$wSql} ORDER BY {$orderCol} DESC LIMIT {$off}, {$size}");
$st->execute($params);
$books = $st->fetchAll();
foreach ($books as &$bk) { $bk['sname'] = SORT_MAP[$bk['sortid']] ?? '其他'; $bk['fmt_time'] = date('m-d', (int)$bk['lastupdate']); }
unset($bk);

$sortLinks = [['name' => '全部', 'url' => "/index.php?lib=1&sid=0&full={$full}&ord={$ord}", 'on' => $sid === 0]];
foreach (SORT_MAP as $k => $v) { $sortLinks[] = ['name' => $v, 'url' => "/index.php?lib=1&sid={$k}&full={$full}&ord={$ord}", 'on' => $sid === (int)$k]; }
$fullLinks = [
    ['name' => '全部',   'url' => "/index.php?lib=1&sid={$sid}&full=&ord={$ord}",  'on' => $full === ''],
    ['name' => '连载中', 'url' => "/index.php?lib=1&sid={$sid}&full=0&ord={$ord}", 'on' => $full === '0'],
    ['name' => '已完结', 'url' => "/index.php?lib=1&sid={$sid}&full=1&ord={$ord}", 'on' => $full === '1'],
];
$ordLinks = [
    ['name' => '最新更新', 'url' => "/index.php?lib=1&sid={$sid}&full={$full}&ord=update", 'on' => $ord === 'update'],
    ['name' => '总人气榜', 'url' => "/index.php?lib=1&sid={$sid}&full={$full}&ord=visit",  'on' => $ord === 'visit'],
];
$baseQ = "lib=1&sid={$sid}&full={$full}&ord={$ord}";
render_tpl('library', [
    'pageTitle' => '全站聚合书库 - ' . SITE_NAME, 'pageKeywords' => '全站书库,' . SITE_NAME, 'pageDesc' => SITE_NAME, 'canonical' => '',
    'siteName' => SITE_NAME, 'curYear' => date('Y'), 'tongjiCode' => SITE_CFG['tongji_code'] ?? '', 'cssVer' => @filemtime(__DIR__ . '/css/style.css'),
    'uid' => (int)($_SESSION['uid'] ?? 0), 'uname' => $_SESSION['unick'] ?? ($_SESSION['uname'] ?? ''),
    'sortMap' => SORT_MAP, 'sortPyMap' => SORT_PY, 'curSort' => -4, 'showSearch' => true, 'kw' => '',
    'books' => $books, 'total' => $total, 'page' => $page, 'maxP' => $maxP,
    'sortLinks' => $sortLinks, 'fullLinks' => $fullLinks, 'ordLinks' => $ordLinks,
    'prevUrl' => $page > 1 ? "/index.php?{$baseQ}&p=" . ($page - 1) : '',
    'nextUrl' => $page < $maxP ? "/index.php?{$baseQ}&p=" . ($page + 1) : '',
]);

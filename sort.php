<?php
require_once __DIR__ . '/config.php';

$sortid = isset($_GET['sortid']) ? (int)$_GET['sortid'] : 0;
if ($sortid === 0 && !empty($_GET['py'])) { $sortid = get_sort_id_by_py($_GET['py']); }
if ($sortid === 0 && preg_match('#^/(xuanhuan|wuxia|dushi|lishi|kehuan|youxi|nvsheng|qita)(?:/(\d+))?#i', $_SERVER['REQUEST_URI'] ?? '', $m)) {
    $sortid = get_sort_id_by_py($m[1]);
    if (!empty($m[2]) && empty($_GET['page'])) $_GET['page'] = (int)$m[2];
}
if ($sortid <= 0 || !isset(SORT_MAP[$sortid])) { header("Location: /"); exit; }

$sName   = get_sort_name($sortid);
$hotNum  = max(1, min(100, (int)(SITE_CFG['hot_num'] ?? 10)));
$perPage = max(5, min(100, (int)(SITE_CFG['sort_page_num'] ?? 30)));

// 本类封推 6 本（优先读取后台【分类封推】指定书号，未填或不足6本则自动随机补齐）
$topBooks = [];
$specRec = array_filter(array_map('intval', explode(',', SITE_CFG['sort_rec_ids'][$sortid] ?? '')));
if (!empty($specRec)) {
    $inStr = implode(',', $specRec);
    $topBooks = $pdo->query("SELECT articleid, sortid, articlename, author, intro, fullflag FROM jieqi_article_article WHERE lastchapterid > 0 AND articleid IN ({$inStr}) ORDER BY FIELD(articleid, {$inStr}) LIMIT 6")->fetchAll();
}
if (count($topBooks) < 6) {
    $need = 6 - count($topBooks);
    $exSql = !empty($topBooks) ? " AND articleid NOT IN (" . implode(',', array_column($topBooks, 'articleid')) . ")" : "";
    $maxId = (int)$pdo->query("SELECT MAX(articleid) FROM jieqi_article_article")->fetchColumn();
    $rndStart = $maxId > 50 ? rand(1, max(1, $maxId - 30)) : 0;
    $st = $pdo->prepare("SELECT articleid, sortid, articlename, author, intro, fullflag FROM jieqi_article_article WHERE sortid = ? AND lastchapterid > 0 {$exSql} AND articleid >= ? LIMIT {$need}");
    $st->execute([$sortid, $rndStart]);
    $topBooks = array_merge($topBooks, $st->fetchAll());
    if (count($topBooks) < 6) {
        $need2 = 6 - count($topBooks);
        $exSql2 = !empty($topBooks) ? " AND articleid NOT IN (" . implode(',', array_column($topBooks, 'articleid')) . ")" : "";
        $st = $pdo->prepare("SELECT articleid, sortid, articlename, author, intro, fullflag FROM jieqi_article_article WHERE sortid = ? AND lastchapterid > 0 {$exSql2} LIMIT {$need2}");
        $st->execute([$sortid]);
        $topBooks = array_merge($topBooks, $st->fetchAll());
    }
}
foreach ($topBooks as &$b) { $b['cover'] = get_cover_url((int)$b['articleid']); $b['short_intro'] = trim($b['intro']) ?: '暂无作品简介，点击立即在线免费阅读...'; $b['status_text'] = (int)$b['fullflag'] === 1 ? '已完结' : '连载中'; }

// 本类人气榜
$specHot = array_filter(array_map('intval', explode(',', SITE_CFG['sort_hot_ids'][$sortid] ?? '')));
if (!empty($specHot)) {
    $inH = implode(',', $specHot);
    $hotBooks = $pdo->query("SELECT articleid, sortid, articlename, author FROM jieqi_article_article WHERE lastchapterid > 0 AND articleid IN ({$inH}) ORDER BY FIELD(articleid, {$inH}) LIMIT {$hotNum}")->fetchAll();
} else {
    $st = $pdo->prepare("SELECT articleid, sortid, articlename, author FROM jieqi_article_article WHERE sortid = ? AND lastchapterid > 0 ORDER BY allvisit DESC LIMIT {$hotNum}");
    $st->execute([$sortid]);
    $hotBooks = $st->fetchAll();
}
foreach ($hotBooks as $k => &$b) { $b['rank'] = $k + 1; }

// 本类分页列表
$cntSt = $pdo->prepare("SELECT COUNT(*) FROM jieqi_article_article WHERE sortid = ? AND lastchapterid > 0");
$cntSt->execute([$sortid]);
$totalBooks = (int)$cntSt->fetchColumn();
$totalPages = max(1, (int)ceil($totalBooks / $perPage));
$curPage    = max(1, min($totalPages, (int)($_GET['page'] ?? 1)));
$offset     = ($curPage - 1) * $perPage;

$st = $pdo->prepare("SELECT articleid, sortid, articlename, author, lastchapterid, lastchapter, lastupdate FROM jieqi_article_article WHERE sortid = ? AND lastchapterid > 0 ORDER BY lastupdate DESC LIMIT {$offset}, {$perPage}");
$st->execute([$sortid]);
$newBooks = $st->fetchAll();
foreach ($newBooks as &$b) { $b['sortname'] = $sName; $b['updatetime'] = date('m-d H:i', (int)$b['lastupdate']); }

// 本类最新入库
$sortInLimit = max(5, min(100, (int)(SITE_CFG['sort_in_num'] ?? 20)));
$st = $pdo->prepare("SELECT articleid, sortid, articlename, author FROM jieqi_article_article WHERE sortid = ? AND lastchapterid > 0 ORDER BY articleid DESC LIMIT {$sortInLimit}");
$st->execute([$sortid]);
$inBooks = $st->fetchAll();
foreach ($inBooks as $k => &$b) { $b['rank'] = $k + 1; }

$pageOptions = [];
for ($i = 1; $i <= $totalPages; $i++) {
    $pageOptions[] = ['p' => $i, 'url' => build_sort_url($sortid, $i), 'label' => "第 {$i} / {$totalPages} 页", 'sel' => $i === $curPage];
}

$hostUrl = "https://" . ($_SERVER['HTTP_HOST'] ?? 'm.9m.lol');
render_tpl('sort', [
    'pageTitle'    => "{$sName}小说推荐_好看的{$sName}小说排行榜" . ($curPage > 1 ? "_第{$curPage}页" : "") . " - " . SITE_NAME,
    'pageKeywords' => "{$sName}小说,好看的{$sName}小说,{$sName}小说排行榜,{$sName}小说完本," . SITE_NAME,
    'pageDesc'     => SITE_NAME . "{$sName}小说频道为您提供最新热门{$sName}小说免费在线阅读、{$sName}小说排行榜及全本TXT章节更新，清爽无广告。",
    'canonical'    => $hostUrl . build_sort_url($sortid, $curPage),
    'siteName' => SITE_NAME, 'curYear' => date('Y'), 'tongjiCode' => SITE_CFG['tongji_code'] ?? '',
    'cssVer' => @filemtime(__DIR__ . '/css/style.css'), 'uid' => $_SESSION['uid'] ?? 0, 'uname' => $_SESSION['uname'] ?? '会员中心',
    'sortMap' => SORT_MAP, 'sortPyMap' => SORT_PY, 'curSort' => $sortid, 'sortid' => $sortid, 'sName' => $sName,
    'showSearch' => true, 'kw' => '', 'topBooks' => $topBooks, 'hotBooks' => $hotBooks, 'newBooks' => $newBooks, 'inBooks' => $inBooks,
    'totalBooks' => $totalBooks, 'curPage' => $curPage, 'totalPages' => $totalPages,
    'prevUrl' => build_sort_url($sortid, max(1, $curPage - 1)), 'nextUrl' => build_sort_url($sortid, min($totalPages, $curPage + 1)),
    'pageOptions' => $pageOptions,
]);

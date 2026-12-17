<?php
require_once __DIR__ . '/config.php';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = max(10, min(100, (int)(SITE_CFG['sort_page_num'] ?? 30)));
$total = (int)$pdo->query("SELECT COUNT(*) FROM jieqi_article_article WHERE fullflag = 1 AND lastchapterid > 0")->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$books = $pdo->query("SELECT articleid, sortid, articlename, author, lastchapterid, lastchapter, lastupdate FROM jieqi_article_article WHERE fullflag = 1 AND lastchapterid > 0 ORDER BY lastupdate DESC LIMIT {$offset}, {$perPage}")->fetchAll();
foreach ($books as &$b) { $b['sortname'] = get_sort_name((int)$b['sortid']); $b['updatetime'] = date('m-d H:i', (int)$b['lastupdate']); }
$opts = [];
for ($i = 1; $i <= $totalPages; $i++) { $opts[] = ['url' => $i === 1 ? '/quanben/' : "/quanben/{$i}/", 'label' => "第 {$i} / {$totalPages} 页", 'sel' => $i === $page]; }
render_tpl('quanben', [
    'pageTitle' => "全本完本小说大全" . ($page > 1 ? "_第{$page}页" : "") . " - " . SITE_NAME,
    'pageKeywords' => "全本小说,完本小说,完结小说大全," . SITE_NAME, 'pageDesc' => SITE_NAME . "全本完结小说免费在线阅读", 'canonical' => '',
    'siteName' => SITE_NAME, 'curYear' => date('Y'), 'tongjiCode' => SITE_CFG['tongji_code'] ?? '', 'cssVer' => @filemtime(__DIR__ . '/css/style.css'),
    'uid' => $_SESSION['uid'] ?? 0, 'uname' => $_SESSION['unick'] ?? ($_SESSION['uname'] ?? '会员中心'),
    'sortMap' => SORT_MAP, 'sortPyMap' => SORT_PY, 'curSort' => -1, 'showSearch' => true, 'kw' => '',
    'books' => $books, 'total' => $total, 'curPage' => $page, 'totalPages' => $totalPages, 'pageOptions' => $opts,
    'prevUrl' => $page > 2 ? "/quanben/" . ($page - 1) . "/" : ($page === 2 ? "/quanben/" : "javascript:void(0)"),
    'nextUrl' => $page < $totalPages ? "/quanben/" . ($page + 1) . "/" : "javascript:void(0)",
]);

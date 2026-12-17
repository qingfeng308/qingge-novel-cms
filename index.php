<?php // PARSE_U_HOOK
if (strpos($_SERVER['REQUEST_URI'] ?? '', 'sitemap.xml') !== false) { header('Cache-Control: no-store, no-cache'); require __DIR__ . '/sitemap.php'; exit; }
if (isset($_GET['u'])) { require __DIR__ . '/user.php'; exit; }
if (isset($_GET['lib'])) { require __DIR__ . '/library.php'; exit; }
if (isset($_GET['req'])) { require __DIR__ . '/request.php'; exit; }
if (isset($_GET['dl'])) { require __DIR__ . '/download.php'; exit; }
$qStr = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY) ?: '';
parse_str($qStr, $qArr);
$uAct = $_POST['u'] ?? $qArr['u'] ?? '';
if ($uAct !== '') { $_REQUEST['act'] = $_GET['act'] = $uAct; require __DIR__ . '/user.php'; exit; }
require_once __DIR__ . '/config.php';
if (!empty($_GET['u'])) { $_REQUEST['act'] = $_GET['act'] = $_GET['u']; require __DIR__ . '/user.php'; exit; }


$sortid  = isset($_GET['sortid']) ? (int)$_GET['sortid'] : 0;
if ($sortid === 0 && !empty($_GET['py'])) { $sortid = get_sort_id_by_py($_GET['py']); }
if ($sortid === 0 && preg_match('#^/(xuanhuan|wuxia|dushi|lishi|kehuan|youxi|nvsheng|qita)/?#i', $_SERVER['REQUEST_URI'] ?? '', $m)) { $sortid = get_sort_id_by_py($m[1]); }
$kw      = trim($_GET['kw'] ?? '');
$hotNum  = max(1, min(100, (int)(SITE_CFG['hot_num'] ?? 10)));
$listNum = max(5, min(100, (int)(SITE_CFG['list_num'] ?? 36)));

$sortBlocks = [];
if ($sortid > 0) {
    $maxId = (int)$pdo->query("SELECT MAX(articleid) FROM jieqi_article_article")->fetchColumn();
    $rndStart = $maxId > 50 ? rand(1, max(1, $maxId - 30)) : 0;
    $st = $pdo->prepare("SELECT articleid, sortid, articlename, author, intro, fullflag FROM jieqi_article_article WHERE sortid = ? AND lastchapterid > 0 AND articleid >= ? LIMIT 6");
    $st->execute([$sortid, $rndStart]);
    $topBooks = $st->fetchAll();
    if (count($topBooks) < 6) {
        $st = $pdo->prepare("SELECT articleid, sortid, articlename, author, intro, fullflag FROM jieqi_article_article WHERE sortid = ? AND lastchapterid > 0 LIMIT 6");
        $st->execute([$sortid]);
        $topBooks = $st->fetchAll();
    }
    $st = $pdo->prepare("SELECT articleid, sortid, articlename, author FROM jieqi_article_article WHERE sortid = ? AND lastchapterid > 0 ORDER BY allvisit DESC LIMIT {$hotNum}");
    $st->execute([$sortid]);
    $hotBooks = $st->fetchAll();

    $st = $pdo->prepare("SELECT articleid, sortid, articlename, author FROM jieqi_article_article WHERE sortid = ? AND lastchapterid > 0 ORDER BY articleid DESC LIMIT {$listNum}");
    $st->execute([$sortid]);
    $inBooks = $st->fetchAll();
} else {
    $recIds = array_filter(array_map('intval', explode(',', SITE_CFG['rec_ids'] ?? '')));
    $topBooks = !empty($recIds)
        ? $pdo->query("SELECT articleid, sortid, articlename, author, intro, fullflag FROM jieqi_article_article WHERE lastchapterid > 0 AND articleid IN (" . implode(',', $recIds) . ") ORDER BY FIELD(articleid, " . implode(',', $recIds) . ") LIMIT 6")->fetchAll()
        : $pdo->query("SELECT articleid, sortid, articlename, author, intro, fullflag FROM jieqi_article_article WHERE lastchapterid > 0 ORDER BY allvisit DESC LIMIT 6")->fetchAll();

    $excludeIds = array_column($topBooks, 'articleid');
    $exSql = !empty($excludeIds) ? " AND articleid NOT IN (" . implode(',', array_map('intval', $excludeIds)) . ")" : "";
    $hotIds = array_filter(array_map('intval', explode(',', SITE_CFG['hot_ids'] ?? '')));
    $hotBooks = !empty($hotIds)
        ? $pdo->query("SELECT articleid, sortid, articlename, author FROM jieqi_article_article WHERE lastchapterid > 0 AND articleid IN (" . implode(',', $hotIds) . ") ORDER BY FIELD(articleid, " . implode(',', $hotIds) . ") LIMIT {$hotNum}")->fetchAll()
        : $pdo->query("SELECT articleid, sortid, articlename, author FROM jieqi_article_article WHERE lastchapterid > 0 {$exSql} ORDER BY allvisit DESC LIMIT {$hotNum}")->fetchAll();

    $homeInLimit = max(5, min(100, (int)(SITE_CFG['home_in_num'] ?? $listNum)));
    $inBooks = $pdo->query("SELECT articleid, sortid, articlename, author FROM jieqi_article_article WHERE lastchapterid > 0 ORDER BY articleid DESC LIMIT {$homeInLimit}")->fetchAll();

    if ($kw === '') {
        $homeSids = array_filter(array_map('intval', explode(',', SITE_CFG['home_sort_ids'] ?? '1,2,3,4,6,5')));
        $homeSnum = max(1, min(30, (int)(SITE_CFG['home_sort_num'] ?? 6)));
        foreach ($homeSids as $bsid) {
            $stB = $pdo->prepare("SELECT articleid, sortid, articlename, author FROM jieqi_article_article WHERE sortid = ? AND lastchapterid > 0 ORDER BY lastupdate DESC LIMIT {$homeSnum}");
            $stB->execute([$bsid]);
            $bList = $stB->fetchAll();
            if (!empty($bList)) {
                $sortBlocks[] = ['sid' => $bsid, 'py' => get_sort_py($bsid), 'sname' => get_sort_name($bsid), 'books' => $bList];
            }
        }
    }
}

$where = ["lastchapterid > 0"]; $params = [];
if ($sortid > 0) { $where[] = "sortid = ?"; $params[] = $sortid; }
if ($kw !== '') { $where[] = "(articlename LIKE ? OR author LIKE ?)"; $params[] = "%{$kw}%"; $params[] = "%{$kw}%"; }
$newLimit = ($sortid === 0 && $kw === '') ? max(5, min(100, (int)(SITE_CFG['home_new_num'] ?? $listNum))) : $listNum;
$stmt = $pdo->prepare("SELECT articleid, sortid, articlename, author, lastchapterid, lastchapter, lastupdate FROM jieqi_article_article WHERE " . implode(' AND ', $where) . " ORDER BY lastupdate DESC LIMIT {$newLimit}");
$stmt->execute($params);
$newBooks = $stmt->fetchAll();

foreach ($topBooks as &$b) { $b['cover'] = get_cover_url((int)$b['articleid']); $b['short_intro'] = trim($b['intro']) ?: '暂无作品简介，点击立即在线免费阅读...'; $b['status_text'] = (int)$b['fullflag'] === 1 ? '已完结' : '连载中'; }
foreach ($hotBooks as $k => &$b) { $b['rank'] = $k + 1; }
foreach ($inBooks as $k => &$b) { $b['rank'] = $k + 1; }
foreach ($newBooks as &$b) { $b['sortname'] = get_sort_name((int)$b['sortid']); $b['updatetime'] = date('m-d H:i', (int)$b['lastupdate']); }

$hostUrl = "https://" . ($_SERVER['HTTP_HOST'] ?? 'm.9m.lol');
if ($sortid > 0) {
    $sName = get_sort_name($sortid);
    $seoTitle = "{$sName}小说推荐_好看的{$sName}小说排行榜_最新{$sName}小说大全 - " . SITE_NAME;
    $seoKeys  = "{$sName}小说,好看的{$sName}小说,{$sName}小说排行榜,{$sName}小说完本," . SITE_NAME;
    $seoDesc  = SITE_NAME . "{$sName}小说频道为您提供最新热门{$sName}小说免费在线阅读、{$sName}小说排行榜及全本TXT章节更新，清爽无广告。";
    $canon    = $hostUrl . build_sort_url($sortid);
} else {
    $seoTitle = SITE_NAME . "_最新清爽干净的免费小说在线阅读网";
    $seoKeys  = SITE_NAME . ",免费小说,小说阅读网,玄幻小说,都市小说,完本小说,最新章节";
    $seoDesc  = SITE_NAME . "提供海量热门玄幻、都市、武侠、历史、科幻、女生言情小说免费在线阅读，章节更新快，无弹窗广告，支持手机电脑自适应阅读。";
    $canon    = "{$hostUrl}/";
}

render_tpl('index', [
    'pageTitle' => $seoTitle, 'pageKeywords' => $seoKeys, 'pageDesc' => $seoDesc, 'canonical' => $canon,
    'siteName' => SITE_NAME, 'curYear' => date('Y'), 'tongjiCode' => SITE_CFG['tongji_code'] ?? '',
    'cssVer' => @filemtime(__DIR__ . '/css/style.css'), 'uid' => $_SESSION['uid'] ?? 0, 'uname' => $_SESSION['uname'] ?? '会员中心',
    'sortMap' => SORT_MAP, 'sortPyMap' => SORT_PY, 'curSort' => $sortid, 'showSearch' => true, 'kw' => $kw,
    'recTitle' => $sortid > 0 ? '🎲 ' . get_sort_name($sortid) . '随机精选' : '🔥 热门精选推荐',
    'hotTitle' => '🏆 ' . ($sortid > 0 ? get_sort_name($sortid) . '人气榜' : '人气小说榜') . '（Top ' . count($hotBooks) . '）',
    'newTitle' => $kw !== '' ? '🔍 搜索结果' : ($sortid > 0 ? '🆕 ' . get_sort_name($sortid) . '最近更新' : '🆕 最近更新小说'),
    'inTitle'  => '📥 ' . ($sortid > 0 ? get_sort_name($sortid) . '最新入库' : '最新入库小说'),
    'sortBlocks' => $sortBlocks, 'topBooks' => $topBooks, 'hotBooks' => $hotBooks, 'newBooks' => $newBooks, 'inBooks' => $inBooks,
    'siteLinks' => SITE_CFG['links'] ?? [['name' => '書社文學主站', 'url' => 'https://shushe.de']],
]);

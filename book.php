<?php
require_once __DIR__ . '/config.php';
$aid = isset($_GET['aid']) ? (int)$_GET['aid'] : 0;
if ($aid === 0 && preg_match('#^/book/(\d+)#', $_SERVER['REQUEST_URI'] ?? '', $m)) { $aid = (int)$m[1]; }

$stmt = $pdo->prepare("SELECT * FROM jieqi_article_article WHERE articleid = ? LIMIT 1");
$stmt->execute([$aid]);
$book = $stmt->fetch();
if (!$book) { header("HTTP/1.1 404 Not Found"); die("小说不存在"); }

$rnd = $pdo->prepare("SELECT articleid, articlename, author FROM jieqi_article_article WHERE sortid = ? AND articleid != ? AND lastchapterid > 0 ORDER BY allvisit DESC LIMIT 8");
$rnd->execute([(int)$book['sortid'], $aid]);
$randBooks = $rnd->fetchAll();
foreach ($randBooks as $k => &$rb) { $rb['rank'] = $k + 1; }

$totalAct = (int)$pdo->query("SELECT COUNT(*) FROM jieqi_article_article WHERE lastchapterid > 0")->fetchColumn();
$relOffset = $totalAct > 40 ? ($aid * 17) % ($totalAct - 25) : 0;
$relBooks = $pdo->query("SELECT articleid, articlename FROM jieqi_article_article WHERE lastchapterid > 0 AND articleid != {$aid} LIMIT {$relOffset}, 20")->fetchAll();

$ch = $pdo->prepare("SELECT chapterid, chaptername FROM jieqi_article_chapter WHERE articleid = ? AND chaptertype = 0 ORDER BY chapterorder ASC, chapterid ASC");
$ch->execute([$aid]);
$allChapters = $ch->fetchAll();
$chapTotal = count($allChapters);
$firstCid  = $allChapters[0]['chapterid'] ?? 0;
$lastChaps = array_slice(array_reverse($allChapters), 0, 12);

// 读取后台【目录每页章数】设置（默认60，0为不分页）
$perPage  = max(0, (int)(SITE_CFG['chap_page_num'] ?? 60));
$orderDir = ($_GET['order'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
$workList = $orderDir === 'desc' ? array_reverse($allChapters) : $allChapters;

if ($perPage > 0 && $chapTotal > 0) {
    $totalPages = (int)ceil($chapTotal / $perPage);
    $curPage    = max(1, min($totalPages, (int)($_GET['page'] ?? 1)));
    $chapters   = array_slice($workList, ($curPage - 1) * $perPage, $perPage);
} else {
    $totalPages = 1;
    $curPage    = 1;
    $chapters   = $workList;
}

$pageOptions = [];
for ($i = 1; $i <= $totalPages; $i++) {
    $sNum = ($i - 1) * ($perPage ?: $chapTotal) + 1;
    $eNum = min($chapTotal, $i * ($perPage ?: $chapTotal));
    $pageOptions[] = ['p' => $i, 'label' => "第 {$i} 页（{$sNum}-{$eNum}章）", 'sel' => $i === $curPage];
}

$hostUrl = "https://" . ($_SERVER['HTTP_HOST'] ?? 'm.9m.lol');
$bName = $book['articlename']; $bAuth = $book['author']; $sName = get_sort_name((int)$book['sortid']);
$statusText = (int)$book['fullflag'] === 1 ? '已完结' : '连载';
$updateTime = date('Y-m-d H:i:s', (int)$book['lastupdate']);
$cleanIntro = mb_substr(preg_replace('/\s+/', ' ', trim($book['intro'] ?? '')), 0, 120, 'UTF-8');

$rvSt = $pdo->prepare("SELECT username, content, addtime FROM jieqi_article_review WHERE articleid = ? ORDER BY id DESC LIMIT 30");
$rvSt->execute([$aid]);
$reviews = $rvSt->fetchAll();
foreach ($reviews as &$rv) { $rv['timestr'] = date('m-d H:i', (int)$rv['addtime']); }
render_tpl('book', [
    'pageTitle'    => "{$bName}在线阅读免费_{$bName}最新章节_{$bAuth}_" . SITE_NAME,
    'pageKeywords' => "{$bName},{$bName}在线阅读免费,{$bName}最新章节,{$bAuth},{$sName}小说",
    'pageDesc'     => "《{$bName}》是作者{$bAuth}创作的{$sName}小说，最新章节：{$book['lastchapter']}。简介：{$cleanIntro}",
    'canonical'    => "{$hostUrl}/book/{$aid}/",
    'ogNovel'      => [
        'category' => $sName, 'author' => $bAuth, 'book_name' => $bName, 'image' => get_cover_url($aid),
        'read_url' => "{$hostUrl}/book/{$aid}/", 'status' => $statusText,
        'author_link' => "{$hostUrl}/author/" . rawurlencode($bAuth) . "/",
        'update_time' => $updateTime, 'latest_chapter_name' => $book['lastchapter'],
        'latest_chapter_url' => "{$hostUrl}/book/{$aid}/{$book['lastchapterid']}.html",
    ],
    'siteName' => SITE_NAME, 'curYear' => date('Y'), 'tongjiCode' => SITE_CFG['tongji_code'] ?? '',
    'cssVer' => @filemtime(__DIR__ . '/css/style.css'), 'uid' => $_SESSION['uid'] ?? 0, 'uname' => $_SESSION['uname'] ?? '会员中心',
    'sortMap' => SORT_MAP, 'sortPyMap' => SORT_PY, 'curSort' => (int)$book['sortid'], 'aid' => $aid, 'reviews' => $reviews, 'reviewOn' => (SITE_CFG['review_on'] ?? '1') === '1', 'book' => $book,
    'cover' => get_cover_url($aid), 'sortName' => $sName, 'sortPy' => get_sort_py((int)$book['sortid']),
    'authorUrl' => '/author/' . rawurlencode($bAuth) . '/',
    'statusText' => $statusText, 'updateTime' => $updateTime,
    'introHtml' => nl2br(h(trim($book['intro']) ?: '暂无作品简介。')),
    'firstCid' => $firstCid, 'lastChaps' => $lastChaps, 'chapters' => $chapters, 'chapTotal' => $chapTotal,
    'randBooks' => $randBooks, 'relBooks' => $relBooks,
    'orderDir' => $orderDir, 'toggleOrder' => $orderDir === 'asc' ? 'desc' : 'asc',
    'toggleLabel' => $orderDir === 'asc' ? '⇅ 切换倒序' : '⇅ 切换正序',
    'curPage' => $curPage, 'totalPages' => $totalPages, 'prevPage' => max(1, $curPage - 1), 'nextPage' => min($totalPages, $curPage + 1),
    'pageOptions' => $pageOptions,
]);

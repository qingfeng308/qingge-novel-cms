<?php
require_once __DIR__ . '/config.php';
anti_spider_check();

$aid = isset($_GET['aid']) ? (int)$_GET['aid'] : 0;
$cid = isset($_GET['cid']) ? (int)$_GET['cid'] : 0;
if (($aid === 0 || $cid === 0) && preg_match('#^/(?:book|read)/(\d+)/(\d+)(?:_(\d+))?\.html#', $_SERVER['REQUEST_URI'] ?? '', $m)) {
    $aid = (int)$m[1]; $cid = (int)$m[2];
    if (!empty($m[3]) && empty($_GET['page'])) $_GET['page'] = (int)$m[3];
}

$st = $pdo->prepare("SELECT articleid, sortid, articlename, author, fullflag, lastupdate, lastchapterid, lastchapter FROM jieqi_article_article WHERE articleid = ? LIMIT 1");
$st->execute([$aid]); $book = $st->fetch();
$st = $pdo->prepare("SELECT chapterid, chaptername, chapterorder FROM jieqi_article_chapter WHERE chapterid = ? AND articleid = ? LIMIT 1");
$st->execute([$cid, $aid]); $chap = $st->fetch();
if (!$book || !$chap) { header("HTTP/1.1 404 Not Found"); die("章节不存在"); }

$ord = (int)$chap['chapterorder'];
$p = $pdo->prepare("SELECT chapterid FROM jieqi_article_chapter WHERE articleid = ? AND chaptertype = 0 AND (chapterorder < ? OR (chapterorder = ? AND chapterid < ?)) ORDER BY chapterorder DESC, chapterid DESC LIMIT 1");
$p->execute([$aid, $ord, $ord, $cid]); $prevCid = (int)$p->fetchColumn();
$n = $pdo->prepare("SELECT chapterid FROM jieqi_article_chapter WHERE articleid = ? AND chaptertype = 0 AND (chapterorder > ? OR (chapterorder = ? AND chapterid > ?)) ORDER BY chapterorder ASC, chapterid ASC LIMIT 1");
$n->execute([$aid, $ord, $ord, $cid]); $nextCid = (int)$n->fetchColumn();

$sub = floor($aid / 1000); $local = LOCAL_TXT_DIR . "/{$sub}/{$aid}/{$cid}.txt";
$content = file_exists($local) ? (string)file_get_contents($local) : (string)@file_get_contents(get_txt_url($aid, $cid), false, stream_context_create(['http'=>['timeout'=>6],'ssl'=>['verify_peer'=>false,'verify_peer_name'=>false]]));
if ($content !== '' && !mb_check_encoding($content, 'UTF-8')) $content = mb_convert_encoding($content, 'UTF-8', 'GBK');
foreach (explode("\n", str_replace("\r", "", trim(SITE_CFG['replace_rules'] ?? ''))) as $r) {
    if (strpos($r, '=>') !== false) { [$from, $to] = explode('=>', $r, 2); if ($from !== '') $content = str_replace($from, $to, $content); }
}
$allLines = array_values(array_filter(array_map('trim', explode("\n", str_replace("\r", "", $content))), fn($l) => $l !== ''));

// 支持后台双模式分页：模式1=按总字数二等分，模式2=按固定字数切分，模式0=整章不分页
$pageMode  = (string)(SITE_CFG['read_page_mode'] ?? '1');
$pageWords = max(200, (int)(SITE_CFG['read_page_words'] ?? 1500));
$pages = [];
if ($pageMode === '1' && count($allLines) >= 2) {
    $totalChars = 0;
    foreach ($allLines as $l) $totalChars += mb_strlen($l, 'UTF-8');
    $halfChars = $totalChars / 2;
    $acc = 0; $splitIdx = 1; $minDiff = PHP_INT_MAX;
    foreach ($allLines as $idx => $l) {
        if ($idx >= count($allLines) - 1) break;
        $acc += mb_strlen($l, 'UTF-8');
        $diff = abs($acc - $halfChars);
        if ($diff < $minDiff) { $minDiff = $diff; $splitIdx = $idx + 1; }
    }
    $pages = [array_slice($allLines, 0, $splitIdx), array_slice($allLines, $splitIdx)];
} elseif ($pageMode === '2' && !empty($allLines)) {
    $curChunk = []; $curLen = 0;
    foreach ($allLines as $line) {
        $lLen = mb_strlen($line, 'UTF-8');
        if ($curLen > 0 && ($curLen + $lLen) > $pageWords) {
            $pages[] = $curChunk;
            $curChunk = [$line]; $curLen = $lLen;
        } else {
            $curChunk[] = $line; $curLen += $lLen;
        }
    }
    if (!empty($curChunk)) $pages[] = $curChunk;
} else {
    $pages = [$allLines];
}

$totalPages = max(1, count($pages));
$curPage    = max(1, min($totalPages, (int)($_GET['page'] ?? 1)));
$lines      = $pages[$curPage - 1] ?? [];

// 智能计算上一页/上一章 与 下一页/下一章链接
if ($curPage > 1) {
    $prevUrl = build_read_url($aid, $cid, $curPage - 1);
    $prevLabel = "← 上一页";
} elseif ($prevCid > 0) {
    $prevUrl = build_read_url($aid, $prevCid);
    $prevLabel = "← 上一章";
} else {
    $prevUrl = ""; $prevLabel = "← 上一章";
}

if ($curPage < $totalPages) {
    $nextUrl = build_read_url($aid, $cid, $curPage + 1);
    $nextLabel = "下一页 →";
} elseif ($nextCid > 0) {
    $nextUrl = build_read_url($aid, $nextCid);
    $nextLabel = "下一章 →";
} else {
    $nextUrl = ""; $nextLabel = "下一章 →";
}

$hotLinks = $pdo->query("SELECT articleid, articlename FROM jieqi_article_article WHERE lastchapterid > 0 ORDER BY allvisit DESC LIMIT 16")->fetchAll();
$hostUrl = "https://" . ($_SERVER['HTTP_HOST'] ?? 'm.9m.lol');
$bName = $book['articlename']; $bAuth = $book['author']; $sName = get_sort_name((int)$book['sortid']);
$cName = $chap['chaptername'] . ($totalPages > 1 ? "（{$curPage}/{$totalPages}）" : "");
$snippet = mb_substr(implode('', array_slice($lines, 0, 3)), 0, 110, 'UTF-8');

render_tpl('read', [
    'pageTitle'    => "{$cName}_{$bName}({$bAuth})_在线免费阅读_" . SITE_NAME,
    'pageKeywords' => "{$bName},{$chap['chaptername']},{$bName}{$chap['chaptername']},{$bAuth},{$sName}小说",
    'pageDesc'     => "{$bName}{$cName}在线免费阅读：{$snippet}...",
    'canonical'    => "{$hostUrl}/book/{$aid}/{$cid}.html" . ($curPage > 1 ? "?page={$curPage}" : ""),
    'ogNovel'      => [
        'category' => $sName, 'author' => $bAuth, 'book_name' => $bName, 'image' => get_cover_url($aid),
        'read_url' => "{$hostUrl}/book/{$aid}/", 'status' => (int)$book['fullflag'] === 1 ? '已完结' : '连载',
        'author_link' => "{$hostUrl}/author/" . rawurlencode($bAuth) . "/",
        'update_time' => date('Y-m-d H:i:s', (int)$book['lastupdate']),
        'latest_chapter_name' => $book['lastchapter'], 'latest_chapter_url' => "{$hostUrl}/book/{$aid}/{$book['lastchapterid']}.html",
    ],
    'siteName' => SITE_NAME, 'curYear' => date('Y'), 'tongjiCode' => SITE_CFG['tongji_code'] ?? '',
    'cssVer' => @filemtime(__DIR__ . '/css/style.css'), 'uid' => $_SESSION['uid'] ?? 0, 'uname' => $_SESSION['uname'] ?? '会员中心',
    'sortMap' => SORT_MAP, 'sortPyMap' => SORT_PY, 'curSort' => (int)$book['sortid'], 'sortid' => (int)$book['sortid'],
    'sortName' => $sName, 'sortPy' => get_sort_py((int)$book['sortid']),
    'authorUrl' => '/author/' . rawurlencode($bAuth) . '/', 'hotLinks' => $hotLinks,
    'aid' => $aid, 'ttsOn' => (SITE_CFG['tts_on'] ?? '1') === '1', 'cid' => $cid, 'book' => $book, 'chap' => $chap, 'displayChapName' => $cName,
    'lines' => $lines, 'prevUrl' => $prevUrl, 'prevLabel' => $prevLabel, 'nextUrl' => $nextUrl, 'nextLabel' => $nextLabel,
    'bookJson' => json_encode($bName, JSON_UNESCAPED_UNICODE), 'chapJson' => json_encode($cName, JSON_UNESCAPED_UNICODE),
]);

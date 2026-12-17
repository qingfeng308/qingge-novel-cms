<?php
require_once __DIR__ . '/config.php';

if (($_GET['act'] ?? '') === 'info') {
    header('Content-Type: application/json; charset=utf-8');
    $aids = array_values(array_unique(array_filter(array_map('intval', explode(',', $_GET['aids'] ?? '')))));
    $out = [];
    if (!empty($aids)) {
        $in = implode(',', array_slice($aids, 0, 50));
        $st = $pdo->query("SELECT articleid, sortid, articlename, author, lastchapterid, lastchapter FROM jieqi_article_article WHERE articleid IN ({$in})");
        foreach ($st->fetchAll() as $r) {
            $aid = (int)$r['articleid'];
            $out[$aid] = [
                'sortname' => get_sort_name((int)$r['sortid']),
                'bookUrl'  => build_book_url($aid),
                'lastUrl'  => build_read_url($aid, (int)$r['lastchapterid']),
                'lastChap' => $r['lastchapter'],
                'author'   => $r['author'],
            ];
        }
    }
    echo json_encode($out, JSON_UNESCAPED_UNICODE);
    exit;
}

render_tpl('history', [
    'pageTitle' => '本地阅读记录 - ' . SITE_NAME, 'pageKeywords' => SITE_NAME, 'pageDesc' => SITE_NAME, 'canonical' => '',
    'siteName' => SITE_NAME, 'curYear' => date('Y'), 'tongjiCode' => SITE_CFG['tongji_code'] ?? '',
    'cssVer' => @filemtime(__DIR__ . '/css/style.css'), 'uid' => $_SESSION['uid'] ?? 0, 'uname' => $_SESSION['unick'] ?? ($_SESSION['uname'] ?? '会员中心'),
    'sortMap' => SORT_MAP, 'sortPyMap' => SORT_PY, 'curSort' => 0, 'showSearch' => true, 'kw' => '',
]);

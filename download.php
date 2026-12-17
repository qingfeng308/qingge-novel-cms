<?php
require_once __DIR__ . '/config.php';
$aid = max(0, (int)($_GET['aid'] ?? $_GET['dl'] ?? 0));
if ($aid <= 0) die('参数错误');

if ((SITE_CFG['dl_login'] ?? '0') === '1' && empty($_SESSION['uid'])) {
    echo '<script>alert("请先登录会员账号后再下载全本 TXT！");location.href="/?u=in";</script>';
    exit;
}

$st = $pdo->prepare("SELECT articleid, articlename, author, intro FROM jieqi_article_article WHERE articleid = ? LIMIT 1");
$st->execute([$aid]);
$book = $st->fetch();
if (!$book) die('小说不存在');

$cst = $pdo->prepare("SELECT chapterid, chaptername FROM jieqi_article_chapter WHERE articleid = ? AND chaptertype = 0 ORDER BY chapterorder ASC, chapterid ASC");
$cst->execute([$aid]);
$chaps = $cst->fetchAll();

$fname = preg_replace('/[\\\\\/:\*\?"<>\|]/', '', $book['articlename']) . '_' . $book['author'] . '.txt';
header('Content-Type: text/plain; charset=utf-8');
header('Content-Disposition: attachment; filename="' . rawurlencode($fname) . '"; filename*=UTF-8\'\'' . rawurlencode($fname));

echo "《{$book['articlename']}》\r\n作者：{$book['author']}\r\n来源：" . SITE_NAME . "\r\n====================================\r\n简介：\r\n" . strip_tags($book['intro']) . "\r\n====================================\r\n\r\n";

$sub = (int)floor($aid / 1000);
$dir = rtrim(LOCAL_TXT_DIR, '/') . "/{$sub}/{$aid}";
foreach ($chaps as $c) {
    $cid = (int)$c['chapterid'];
    $f   = "{$dir}/{$cid}.txt";
    echo "\r\n### {$c['chaptername']} ###\r\n\r\n";
    if (is_file($f)) {
        $raw = file_get_contents($f);
        $enc = mb_detect_encoding($raw, ['UTF-8', 'GBK', 'GB2312', 'BIG5'], true);
        if ($enc && $enc !== 'UTF-8') $raw = mb_convert_encoding($raw, 'UTF-8', $enc);
        echo trim($raw) . "\r\n";
    }
    flush();
}
exit;

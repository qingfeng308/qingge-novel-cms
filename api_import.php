<?php
require_once 'config.php';
$token = $_POST['token'] ?? $_GET['token'] ?? '';
if ($token !== IMPORT_TOKEN) { http_response_code(403); die('非法请求：密钥错误'); }

$articlename = trim($_POST['articlename'] ?? '');
$author      = trim($_POST['author'] ?? '佚名');
$intro       = trim($_POST['intro'] ?? '');
$sortid      = (int)($_POST['sortid'] ?? 1);
$chaptername = trim($_POST['chaptername'] ?? '');
$content     = trim($_POST['content'] ?? '');

if ($articlename === '' || $chaptername === '') { die('书名或章节名不能为空'); }

$pureText = preg_replace('/\s+/u', '', strip_tags($content));
$wordCount = mb_strlen($pureText, 'UTF-8');
if ($wordCount < 50) { die("拦截空章：正文仅 {$wordCount} 字，拒绝入库"); }

$now = time();
$stmt = $pdo->prepare("SELECT articleid, chapters, words FROM jieqi_article_article WHERE articlename = ? AND author = ? LIMIT 1");
$stmt->execute([$articlename, $author]);
$book = $stmt->fetch();

if ($book) {
    $aid = (int)$book['articleid'];
    $nextOrder = (int)$book['chapters'] + 1;
} else {
    $stmtIns = $pdo->prepare("INSERT INTO jieqi_article_article (sortid, articlename, author, intro, postdate, lastupdate, chapters, words) VALUES (?, ?, ?, ?, ?, ?, 0, 0)");
    $stmtIns->execute([$sortid, $articlename, $author, $intro, $now, $now]);
    $aid = (int)$pdo->lastInsertId();
    $nextOrder = 1;
}

$stmtCheck = $pdo->prepare("SELECT chapterid FROM jieqi_article_chapter WHERE articleid = ? AND chaptername = ? LIMIT 1");
$stmtCheck->execute([$aid, $chaptername]);
if ($stmtCheck->fetch()) { die('章节已存在，跳过'); }

$stmtChap = $pdo->prepare("INSERT INTO jieqi_article_chapter (articleid, articlename, postdate, lastupdate, chaptername, chapterorder, words, chaptertype) VALUES (?, ?, ?, ?, ?, ?, ?, 0)");
$stmtChap->execute([$aid, $articlename, $now, $now, $chaptername, $nextOrder, $wordCount]);
$cid = (int)$pdo->lastInsertId();

$txtPath = get_txt_path($aid, $cid);
$dir = dirname($txtPath);
if (!is_dir($dir)) { mkdir($dir, 0755, true); }
file_put_contents($txtPath, $content);

$stmtUpd = $pdo->prepare("UPDATE jieqi_article_article SET lastupdate = ?, lastchapterid = ?, lastchapter = ?, chapters = chapters + 1, words = words + ? WHERE articleid = ?");
$stmtUpd->execute([$now, $cid, $chaptername, $wordCount, $aid]);

echo "入库成功：{$articlename} - {$chaptername} ({$wordCount}字)";

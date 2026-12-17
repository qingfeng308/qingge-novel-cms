<?php
require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');
$aid = (int)($_POST['aid'] ?? 0); $cid = (int)($_POST['cid'] ?? 0);
$reason = trim($_POST['reason'] ?? '章节内容异常');
$remark = mb_substr(trim($_POST['remark'] ?? ''), 0, 200, 'UTF-8');
if ($aid <= 0 || $cid <= 0) { echo json_encode(['ok' => false, 'msg' => '参数异常']); exit; }
$bname = (string)$pdo->query("SELECT articlename FROM jieqi_article_article WHERE articleid = {$aid} LIMIT 1")->fetchColumn();
$cname = (string)$pdo->query("SELECT chaptername FROM jieqi_article_chapter WHERE chapterid = {$cid} LIMIT 1")->fetchColumn();
$ip = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
$pdo->prepare("INSERT INTO jieqi_article_report (articleid, articlename, chapterid, chaptername, reason, remark, ip, status, addtime) VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?)")
    ->execute([$aid, $bname, $cid, $cname, $reason, $remark, $ip, time()]);
echo json_encode(['ok' => true, 'msg' => '感谢反馈！报错已提交，管理员将尽快修复。']);

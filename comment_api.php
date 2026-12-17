<?php
require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');
if ((SITE_CFG['review_on'] ?? '1') !== '1') { echo json_encode(['ok' => false, 'msg' => '站长已关闭书评功能']); exit; }
$aid = (int)($_POST['aid'] ?? 0);
$content = mb_substr(trim(strip_tags($_POST['content'] ?? '')), 0, 500, 'UTF-8');
if ($aid <= 0 || mb_strlen($content, 'UTF-8') < 2) { echo json_encode(['ok' => false, 'msg' => '评论内容至少需要 2 个字']); exit; }
$ip = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
$chk = $pdo->prepare("SELECT id FROM jieqi_article_review WHERE ip = ? AND addtime > ? LIMIT 1");
$chk->execute([$ip, time() - 15]);
if ($chk->fetch()) { echo json_encode(['ok' => false, 'msg' => '发表太快了，请 15 秒后再试']); exit; }
$bname = (string)$pdo->query("SELECT articlename FROM jieqi_article_article WHERE articleid = {$aid} LIMIT 1")->fetchColumn();
$uid = (int)($_SESSION['uid'] ?? 0);
$uname = $uid > 0 ? ($_SESSION['unick'] ?? $_SESSION['uname'] ?? '书友') : ('书友_' . substr(md5($ip), 0, 5));
$pdo->prepare("INSERT INTO jieqi_article_review (articleid, articlename, userid, username, content, ip, addtime) VALUES (?, ?, ?, ?, ?, ?, ?)")
    ->execute([$aid, $bname, $uid, $uname, $content, $ip, time()]);
echo json_encode(['ok' => true, 'msg' => '书评发表成功！', 'user' => $uname, 'time' => date('m-d H:i'), 'content' => htmlspecialchars($content, ENT_QUOTES, 'UTF-8')]);

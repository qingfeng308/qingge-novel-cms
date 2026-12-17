<?php
while (ob_get_level() > 0) { @ob_end_clean(); }
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require_once __DIR__ . '/config.php';
$uAct = $_GET['act'] ?? $_GET['u'] ?? '';
if ($uAct === 'status') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['logged' => !empty($_SESSION['uid']), 'uid' => (int)($_SESSION['uid'] ?? 0), 'uname' => $_SESSION['unick'] ?? ($_SESSION['uname'] ?? '')], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($uAct === 'list' || $uAct === 'shelf') {
    require __DIR__ . '/shelf.php';
    exit;
}
$uAct = $_GET['act'] ?? $_GET['u'] ?? '';
if ($uAct === 'status') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['logged' => !empty($_SESSION['uid']), 'uid' => (int)($_SESSION['uid'] ?? 0), 'uname' => $_SESSION['unick'] ?? ($_SESSION['uname'] ?? '')], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($uAct === 'list' || $uAct === 'shelf') {
    require __DIR__ . '/shelf.php';
    exit;
}

if (isset($_GET['logout']) || in_array($uAct, ['logout', 'quit'], true)) {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p["path"], $p["domain"], $p["secure"], $p["httponly"]);
    }
    @session_destroy();
    echo "<script>location.replace('/?u=user&out=" . time() . "');</script>";
    exit;
}

if (isset($_GET['ajax_auth'])) {
    header('Content-Type: application/json; charset=utf-8');
    $raw = json_decode((string)file_get_contents('php://input'), true) ?: [];
    $mode = $raw['m'] ?? 'login'; $un = trim($raw['u'] ?? ''); $pw = (string)($raw['p'] ?? '');
    if ($un === '' || strlen($pw) < 4) { echo json_encode(['ok'=>0,'msg'=>'请输入账号（密码至少4位）']); exit; }
    if ($mode === 'reg') {
        $st = $pdo->prepare("SELECT uid FROM jieqi_system_users WHERE uname = ? LIMIT 1"); $st->execute([$un]);
        if ($st->fetch()) { echo json_encode(['ok'=>0,'msg'=>'该账号已被注册！']); exit; }
        $pdo->prepare("INSERT INTO jieqi_system_users (uname, name, pass, regdate) VALUES (?, ?, ?, ?)")->execute([$un, $un, password_hash($pw, PASSWORD_DEFAULT), time()]);
        $_SESSION['uid'] = (int)$pdo->lastInsertId(); $_SESSION['uname'] = $_SESSION['unick'] = $un;
        echo json_encode(['ok'=>1]); exit;
    } else {
        $st = $pdo->prepare("SELECT uid, uname, name, pass FROM jieqi_system_users WHERE uname = ? LIMIT 1"); $st->execute([$un]); $r = $st->fetch();
        if (!$r || !(password_verify($pw, $r['pass']) || hash_equals($r['pass'], md5($pw)))) { echo json_encode(['ok'=>0,'msg'=>'账号或密码错误！']); exit; }
        $_SESSION['uid'] = (int)$r['uid']; $_SESSION['uname'] = $r['uname']; $_SESSION['unick'] = $r['name'] ?: $r['uname'];
        echo json_encode(['ok'=>1]); exit;
    }
}
$uid = (int)($_SESSION['uid'] ?? 0);
$err = ''; $okMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($uid > 0 && ($_POST['do'] ?? '') === 'chgpwd') {
        $p1 = (string)($_POST['newpass'] ?? ''); $p2 = (string)($_POST['repass'] ?? '');
        if (strlen($p1) < 6) { $err = '新密码长度至少需要 6 位！'; }
        elseif ($p1 !== $p2) { $err = '两次输入的新密码不一致！'; }
        else { $pdo->prepare("UPDATE jieqi_system_users SET pass = ? WHERE uid = ?")->execute([password_hash($p1, PASSWORD_DEFAULT), $uid]); $okMsg = '✅ 登录密码已成功修改！'; }
    } elseif ($uid === 0) {
        $mode = $_POST['mode'] ?? 'login'; $uname = trim($_POST['uname'] ?? ''); $pass = (string)($_POST['pass'] ?? '');
        if ($uname === '' || strlen($pass) < 4) { $err = '请输入账号（密码至少4位）'; }
        elseif ($mode === 'reg') {
            $st = $pdo->prepare("SELECT uid FROM jieqi_system_users WHERE uname = ? LIMIT 1"); $st->execute([$uname]);
            if ($st->fetch()) { $err = '该账号已被注册！'; }
            else {
                $pdo->prepare("INSERT INTO jieqi_system_users (uname, name, pass, regdate) VALUES (?, ?, ?, ?)")->execute([$uname, $uname, password_hash($pass, PASSWORD_DEFAULT), time()]);
                $_SESSION['uid'] = (int)$pdo->lastInsertId(); $_SESSION['uname'] = $_SESSION['unick'] = $uname;
                echo "<!DOCTYPE html><script>location.replace('/?u=user&_=" + Date.now() + "');</script>"; exit;
            }
        } else {
            $st = $pdo->prepare("SELECT uid, uname, name, pass FROM jieqi_system_users WHERE uname = ? LIMIT 1"); $st->execute([$uname]); $u = $st->fetch();
            if (!$u || !(password_verify($pass, $u['pass']) || hash_equals($u['pass'], md5($pass)))) { $err = '账号或密码错误！'; }
            else { $_SESSION['uid'] = (int)$u['uid']; $_SESSION['uname'] = $u['uname']; $_SESSION['unick'] = $u['name'] ?: $u['uname']; echo "<!DOCTYPE html><script>location.replace('/?u=user&_=" + Date.now() + "');</script>"; exit; }
        }
    }
}

$shelfCount = 0; $recentShelf = [];
if ($uid > 0) {
    try {
        $cSt = $pdo->prepare("SELECT COUNT(*) FROM jieqi_article_bookcase WHERE userid = ?"); $cSt->execute([$uid]); $shelfCount = (int)$cSt->fetchColumn();
        $rSt = $pdo->prepare("SELECT b.articleid, b.articlename, a.lastchapterid, a.lastchapter FROM jieqi_article_bookcase b LEFT JOIN jieqi_article_article a ON b.articleid = a.articleid WHERE b.userid = ? ORDER BY b.caseid DESC LIMIT 5"); $rSt->execute([$uid]); $recentShelf = $rSt->fetchAll();
    } catch (Throwable $e) { $shelfCount = 0; $recentShelf = []; }
}

render_tpl('user', [
    'pageTitle' => '会员中心 - ' . SITE_NAME, 'pageKeywords' => '会员中心,' . SITE_NAME, 'pageDesc' => SITE_NAME, 'canonical' => '',
    'siteName' => SITE_NAME, 'curYear' => date('Y'), 'tongjiCode' => SITE_CFG['tongji_code'] ?? '', 'cssVer' => @filemtime(__DIR__ . '/css/style.css'),
    'uid' => $uid, 'uname' => $_SESSION['unick'] ?? ($_SESSION['uname'] ?? ''),
    'sortMap' => SORT_MAP, 'sortPyMap' => SORT_PY, 'curSort' => 0, 'showSearch' => true, 'kw' => '',
    'err' => $err, 'okMsg' => $okMsg, 'shelfCount' => $shelfCount, 'recentShelf' => $recentShelf,
]);

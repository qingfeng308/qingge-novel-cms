<?php // PARSE_U_HOOK
if (strpos($_SERVER['REQUEST_URI'] ?? '', 'sitemap.xml') !== false) { header('Cache-Control: no-store, no-cache'); require __DIR__ . '/sitemap.php'; exit; }
if (strpos($_SERVER['REQUEST_URI'] ?? '', '/manifest.json') === 0) { require __DIR__ . '/manifest.php'; exit; }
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


$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (preg_match('#^/local_cover/(\d+/\d+/[a-zA-Z0-9_.-]+\.(?:jpg|jpeg|png|webp|gif))$#i', $path, $im)) {
    $dir = rtrim(SITE_CFG['img_url'] ?? '/www/wwwroot/img.shushe.de', '/');
    $file = $dir . '/' . $im[1];
    if (@is_file($file) && @filesize($file) > 0) {
        header('Content-Type: image/jpeg');
        header('Cache-Control: public, max-age=2592000');
        @readfile($file);
        exit;
    }
    header('HTTP/1.1 404 Not Found');
    exit;
}

function match_custom_rule(string $tpl, string $path): ?array {
    $tpl = trim($tpl);
    if ($tpl === '' || $tpl === '/') return null;
    $regex = preg_quote($tpl, '#');
    $regex = str_replace(
        ['\{aid\}', '\{cid\}', '\{sortid\}', '\{pid\}', '\{py\}'],
        ['(?P<aid>\d+)', '(?P<cid>\d+)', '(?P<sortid>\d+)', '(?P<pid>\d+)', '(?P<py>[a-zA-Z0-9_-]+)'],
        $regex
    );
    // 兼容末尾可选斜杠
    if (substr($regex, -1) === '/') $regex .= '?';
    if (preg_match('#^' . $regex . '$#i', $path, $m)) {
        return $m;
    }
    return null;
}

// 1. 优先匹配后台自定义的【阅读页】规则
if ($m = match_custom_rule(SITE_CFG['url_read'] ?? '/book/{aid}/{cid}.html', $path)) {
    $_GET['aid'] = (int)$m['aid'];
    $_GET['cid'] = (int)$m['cid'];
    if (!empty($m['pid'])) $_GET['page'] = (int)$m['pid'];
    require __DIR__ . '/read.php';
    exit;
}

// 2. 匹配后台自定义的【信息页】规则
if ($m = match_custom_rule(SITE_CFG['url_book'] ?? '/book/{aid}/', $path)) {
    $_GET['aid'] = (int)$m['aid'];
    require __DIR__ . '/book.php';
    exit;
}

// 3. 匹配后台自定义的【分类页】规则
if ($m = match_custom_rule(SITE_CFG['url_sort'] ?? '/sort/{sortid}/{pid}/', $path)) {
    if (!empty($m['sortid'])) $_GET['sortid'] = (int)$m['sortid'];
    if (!empty($m['py'])) $_GET['py'] = $m['py'];
    if (!empty($m['pid'])) $_GET['page'] = (int)$m['pid'];
    require __DIR__ . '/sort.php';
    exit;
}

// 4. 兜底兼容常用固定路由（防止更换规则后旧书签失效）
if (preg_match('#^/(?:book|read)/(\d+)/(\d+)(?:_(\d+))?\.html$#', $path, $m)) {
    $_GET['aid'] = (int)$m[1]; $_GET['cid'] = (int)$m[2];
    if (!empty($m[3])) $_GET['page'] = (int)$m[3];
    require __DIR__ . '/read.php'; exit;
}
if (preg_match('#^/books?/(\d+)(?:\.html|/?)$#', $path, $m)) {
    $_GET['aid'] = (int)$m[1]; require __DIR__ . '/book.php'; exit;
}
if (preg_match('#^/member(?:/(shelf|quit|login|reg|save_profile))?/?$#i', $path, $mm)) {
    if (!empty($mm[1])) $_REQUEST['act'] = $_GET['act'] = strtolower($mm[1]);
    if (($mm[1] ?? '') === 'shelf') { require __DIR__ . '/shelf.php'; exit; }
    require __DIR__ . '/user.php'; exit;
}
if (preg_match('#^/quanben(?:/(\d+))?/?$#i', $path, $qm)) { $_GET['page'] = $qm[1] ?? 1; require __DIR__ . '/quanben.php'; exit; }
if (preg_match('#^/top/?$#i', $path)) { require __DIR__ . '/top.php'; exit; }
if (preg_match('#^/(xuanhuan|wuxia|dushi|lishi|kehuan|youxi|nvsheng|qita)(?:/(\d+))?(?:\.html|/?)$#i', $path, $m)) {
    $_GET['py'] = strtolower($m[1]); if (!empty($m[2])) $_GET['page'] = (int)$m[2];
    require __DIR__ . '/sort.php'; exit;
}
if (preg_match('#^/sort/(\d+)(?:/(\d+))?(?:\.html|/?)$#', $path, $m)) {
    $_GET['sortid'] = (int)$m[1]; if (!empty($m[2])) $_GET['page'] = (int)$m[2];
    require __DIR__ . '/sort.php'; exit;
}
if (preg_match('#^/author/([^/]+)(?:\.html|/?)$#', $path, $m)) {
    $_GET['name'] = urldecode($m[1]); require __DIR__ . '/author.php'; exit;
}

header("HTTP/1.1 404 Not Found");
echo "404 Not Found";

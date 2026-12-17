<?php
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(403); exit('Forbidden'); }

require_once __DIR__ . '/../config.php';
$cfg = SITE_CFG;

if (empty($_SESSION['is_admin'])) {
    echo "<script>location.replace('/admin/index.php');</script>";
    exit;
}

function save_site_config(array $newCfg): bool {
    $target = __DIR__ . '/../config.php';
    $raw = file_get_contents($target);
    if ($raw === false) return false;
    $export = var_export($newCfg, true);
    $updated = preg_replace('/\$siteCfg\s*=\s*array\s*\(.*?\);\s*\n/s', "\$siteCfg = {$export};\n\n", $raw, 1, $cnt);
    if ($cnt === 0) {
        $updated = preg_replace('/\$siteCfg\s*=\s*\[.*?\];\s*\n/s', "\$siteCfg = {$export};\n\n", $raw, 1, $cnt);
    }
    $ok = $cnt > 0 && @file_put_contents($target, $updated) !== false;
    if ($ok && function_exists('opcache_invalidate')) { @opcache_invalidate($target, true); }
    return $ok;
}

function render_admin_header(string $activeTab, string $title = '后台管理') {
    $menus = [
        'overview' => ['概述', '/admin/index.php?tab=overview'],
        'params'   => ['参数设置', '/admin/params.php'],
        'home_rec' => ['首页/推荐控制', '/admin/home_rec.php'],
        'sort_rec' => ['分类封推', '/admin/sort_rec.php'],
        'books'    => ['小说管理', '/admin/index.php?tab=books'],
        'clean'    => ['清理空章节', '/admin/clean_empty.php'],
        'reports'  => ['报错管理', '/admin/reports.php'],
        'reviews'  => ['书评管理', '/admin/reviews.php'],
        'seo_push' => ['SEO推送', '/admin/seo_push.php'],
        'seo_push' => ['SEO推送', '/admin/seo_push.php'],
        'ads'      => ['广告管理', '/admin/ads.php'],
        'requests' => ['求书管理', '/admin/requests.php'],
        'filter'   => ['过滤替换', '/admin/index.php?tab=filter'],
        'links'    => ['友情链接', '/admin/index.php?tab=links'],
        'tongji'   => ['统计代码', '/admin/index.php?tab=tongji'],
        'users'    => ['账号安全', '/admin/users.php'],
    ];
    ?>
    <!DOCTYPE html>
    <html lang="zh-CN">
    <head>
        <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="icon" type="image/png" href="/favicon.png?v=6">
    <link rel="shortcut icon" href="/favicon.ico?v=6">
    <title><?= h($title) ?></title>
        <link rel="stylesheet" href="/css/admin.css?v=<?= @filemtime(__DIR__ . '/../css/admin.css') ?>">
    

<style id="admin-mobile-fix">
@media (max-width: 768px) {
    html, body { max-width: 100%; overflow-x: hidden; }
    .panel { padding: 12px 10px !important; width: 100% !important; box-sizing: border-box !important; overflow-x: auto !important; -webkit-overflow-scrolling: touch; }
    .panel table:not(.cfg-table) { min-width: 640px !important; }
    .panel table:not(.cfg-table) th, .panel table:not(.cfg-table) td { white-space: nowrap !important; padding: 8px 6px !important; }
    .panel table:not(.cfg-table) td:nth-child(3) { white-space: normal !important; min-width: 160px !important; }
    .cfg-table, .cfg-table tbody, .cfg-table tr, .cfg-table th, .cfg-table td { display: block !important; width: 100% !important; box-sizing: border-box !important; white-space: normal !important; }
    .cfg-table tr { padding: 10px 0 !important; border-bottom: 1px solid #e2e8f0 !important; }
    .cfg-table th { text-align: left !important; padding: 0 0 6px 0 !important; background: none !important; border: none !important; color: #334155 !important; }
    .cfg-table td { padding: 0 !important; border: none !important; }
    .cfg-table input[type="text"], .cfg-table input[type="password"], .cfg-table select, .cfg-table textarea, .cfg-inline, .cfg-textarea { width: 100% !important; max-width: 100% !important; box-sizing: border-box !important; }
}
</style>
</head>
    <body>
    <header class="ss-header">
        <div class="ss-logo">后台管理</div>
        <div class="ss-nav-right">
            <span>管理员：<?= h($_SESSION['admin_name'] ?? 'admin') ?></span>
            <a href="/" target="_blank">网站首页</a>
            <a href="/admin/index.php?act=logout" style="color:#fde68a;">退出</a>
        </div>
    </header>
    <aside class="ss-side">
        <?php foreach ($menus as $k => [$label, $url]): ?>
            <a href="<?= $url ?>" class="<?= $activeTab === $k ? 'active' : '' ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </aside>
    <main class="ss-body">
    <?php
}

function render_admin_footer() {
    ?>
    </main>
    <div id="save-ok-modal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(15,23,42,.38);backdrop-filter:blur(2px);align-items:center;justify-content:center;">
        <div style="background:#fff;border-radius:12px;padding:28px 36px;text-align:center;box-shadow:0 12px 32px rgba(0,0,0,.18);max-width:320px;width:88%;animation:popScale .22s ease;">
            <div style="width:52px;height:52px;margin:0 auto 14px;border-radius:50%;background:linear-gradient(135deg,#10b981,#059669);color:#fff;font-size:28px;line-height:52px;font-weight:bold;box-shadow:0 4px 12px rgba(16,185,129,.35);">✓</div>
            <div id="save-ok-text" style="font-size:16px;font-weight:700;color:#1e293b;margin-bottom:6px;">保存成功！</div>
            <div style="font-size:12px;color:#64748b;margin-bottom:18px;">最新配置已实时写入并生效</div>
            <button type="button" class="btn" style="width:100%;border-radius:20px;" onclick="closeOkModal()">确定 (1.5s)</button>
        </div>
    </div>
    <style>@keyframes popScale{from{opacity:0;transform:scale(.88)}to{opacity:1;transform:scale(1)}}</style>
    <script>
    function closeOkModal(){ document.getElementById("save-ok-modal").style.display="none"; }
    document.addEventListener("DOMContentLoaded", function(){
        const al = document.querySelector(".alert");
        if (al && al.textContent.trim() !== "") {
            document.getElementById("save-ok-text").textContent = al.textContent.trim().replace(/^[✅✔]\s*/, "");
            document.getElementById("save-ok-modal").style.display = "flex";
            if (window.history && window.history.replaceState) {
                window.history.replaceState(null, null, window.location.href);
            }
            setTimeout(closeOkModal, 1600);
        }
    });
    </script>
    </body></html>
    <?php
}

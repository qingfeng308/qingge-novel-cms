<?php
require_once __DIR__ . '/_layout.php';
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['run'])) {
    $del = 0;
    $dir = __DIR__ . '/../runtime/cache';
    if (is_dir($dir)) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($it as $f) {
            if ($f->isDir()) { @rmdir($f->getPathname()); }
            elseif (@unlink($f->getPathname())) { $del++; }
        }
    }
    if (function_exists('opcache_reset')) { @opcache_reset(); }
    $smNote = '';
    if (!empty($_POST['refresh_sitemap']) && is_file(__DIR__ . '/../sitemap.php')) {
        ob_start();
        include __DIR__ . '/../sitemap.php';
        $xml = (string)ob_get_clean();
        if (strpos($xml, '<urlset') !== false && @file_put_contents(__DIR__ . '/../sitemap.xml', $xml) !== false) {
            $smNote = '，并已同步刷新 sitemap.xml';
        }
    }
    $msg = "✅ 已清理 {$del} 个缓存文件并重置 OPcache{$smNote}！（SEO 密钥与登录状态均已保留）";
}
render_admin_header('clear_cache', '一键清理缓存 - 后台管理');
?>
<?php if ($msg): ?><div class="alert"><?= h($msg) ?></div><?php endif; ?>
<div class="panel">
    <div class="panel-title"><span>🧹 全站缓存清理与站点地图刷新</span></div>
    <p style="font-size:13px;color:#475569;line-height:1.8;margin:0 0 14px;">清理范围：<code>runtime/cache/</code> 模板编译与数据缓存、PHP OPcache 字节码缓存；不会删除数据库内容、会员会话及 <code>runtime/seo_keys.json</code>。</p>
    <form method="post" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
        <label style="font-size:13px;color:#334155;"><input type="checkbox" name="refresh_sitemap" value="1" checked> 同时重新生成 sitemap.xml</label>
        <button type="submit" class="btn">🧹 立即一键清理缓存</button>
    </form>
</div>
<?php render_admin_footer(); ?>

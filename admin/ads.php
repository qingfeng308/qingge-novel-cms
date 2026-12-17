<?php
require_once __DIR__ . '/_layout.php';
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newCfg = $cfg;
    $newCfg['ad_on']      = (string)($_POST['ad_on'] ?? '1');
    $newCfg['ad_top']     = trim($_POST['ad_top'] ?? '');
    $newCfg['ad_info']    = trim($_POST['ad_info'] ?? '');
    $newCfg['ad_read_t']  = trim($_POST['ad_read_t'] ?? '');
    $newCfg['ad_read_b']  = trim($_POST['ad_read_b'] ?? '');
    $newCfg['ad_m_float'] = trim($_POST['ad_m_float'] ?? '');
    if (save_site_config($newCfg)) { $cfg = $newCfg; $msg = '全站广告位投放设置已保存并生效！'; }
}
render_admin_header('ads', '广告管理 - 后台管理');
?>
<?php if ($msg): ?><div class="alert"><?= h($msg) ?></div><?php endif; ?>
<div class="panel">
    <div class="panel-title"><span>💰 全站黄金广告位变现管理</span></div>
    <form method="post">
        <table class="cfg-table">
            <tr><th>广告总开关</th><td><select name="ad_on" class="cfg-inline"><option value="1" <?= ($cfg['ad_on'] ?? '1') === '1' ? 'selected' : '' ?>>开启全站广告</option><option value="0" <?= ($cfg['ad_on'] ?? '1') === '0' ? 'selected' : '' ?>>关闭全站广告</option></select></td></tr>
            <tr><th>全站顶部通栏</th><td><textarea name="ad_top" rows="2" class="cfg-textarea" placeholder="支持联盟 JS 代码或图片链接"><?= h($cfg['ad_top'] ?? '') ?></textarea></td></tr>
            <tr><th>书籍详情页中部</th><td><textarea name="ad_info" rows="2" class="cfg-textarea"><?= h($cfg['ad_info'] ?? '') ?></textarea></td></tr>
            <tr><th>阅读页正上方</th><td><textarea name="ad_read_t" rows="2" class="cfg-textarea"><?= h($cfg['ad_read_t'] ?? '') ?></textarea></td></tr>
            <tr><th>阅读页正下方</th><td><textarea name="ad_read_b" rows="2" class="cfg-textarea"><?= h($cfg['ad_read_b'] ?? '') ?></textarea></td></tr>
            <tr><th>手机端底部悬浮</th><td><textarea name="ad_m_float" rows="2" class="cfg-textarea" placeholder="仅在手机端屏幕底部悬浮展示"><?= h($cfg['ad_m_float'] ?? '') ?></textarea></td></tr>
        </table>
        <button type="submit" class="btn">💾 保存广告设置</button>
    </form>
</div>
<?php render_admin_footer(); ?>

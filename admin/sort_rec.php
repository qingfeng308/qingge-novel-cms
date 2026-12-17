<?php
require_once __DIR__ . '/_layout.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newCfg = $cfg;
    $sortRecIds = [];
    $sortHotIds = [];
    foreach (SORT_MAP as $sid => $sname) {
        $sortRecIds[$sid] = trim($_POST['sort_rec'][$sid] ?? '');
        $sortHotIds[$sid] = trim($_POST['sort_hot'][$sid] ?? '');
    }
    $newCfg['sort_rec_ids'] = $sortRecIds;
    $newCfg['sort_hot_ids'] = $sortHotIds;
    if (save_site_config($newCfg)) {
        $cfg = $newCfg;
        array_map('unlink', glob(__DIR__ . '/../runtime/cache/*.php') ?: []);
        $msg = "分类封推与人气指定配置已保存并立即生效！";
    } else {
        $msg = "保存失败，请检查 config.php 写入权限！";
    }
}

$curRec = $cfg['sort_rec_ids'] ?? [];
$curHot = $cfg['sort_hot_ids'] ?? [];
render_admin_header('sort_rec', '分类封推管理 - 后台管理');
?>
<?php if ($msg): ?><div class="alert"><?= h($msg) ?></div><?php endif; ?>

<div class="panel">
    <div class="panel-title">
        <span>🎯 分类频道封推设置（各分类独立设置 6 本封推小说）</span>
        <span style="font-size:12px;color:#64748b;font-weight:normal;">填写小说书号（如 <code>2,7,72,533,5,190</code>），留空则该分类自动随机抽取 6 本</span>
    </div>
    <form method="post">
        <table>
            <thead>
                <tr>
                    <th style="width:110px;">分类名称</th>
                    <th>顶部封推 6 本书号（英文逗号分隔，建议填 6 个书号）</th>
                    <th>右侧本类人气指定书号（选填，留空按点击排行）</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (SORT_MAP as $sid => $sname): ?>
                <tr>
                    <td><b><?= h($sname) ?></b> <span style="color:#94a3b8;font-size:12px;">(ID:<?= $sid ?>)</span></td>
                    <td><input type="text" name="sort_rec[<?= $sid ?>]" class="cfg-inline" style="width:100%;" value="<?= h($curRec[$sid] ?? '') ?>" placeholder="留空自动随机推荐，填书号如：1,2,3,4,5,6"></td>
                    <td><input type="text" name="sort_hot[<?= $sid ?>]" class="cfg-inline" style="width:100%;" value="<?= h($curHot[$sid] ?? '') ?>" placeholder="留空自动按人气点击排序"></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <button type="submit" class="btn">💾 保存分类封推设置</button>
    </form>
</div>
<?php render_admin_footer(); ?>

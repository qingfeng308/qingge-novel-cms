<?php
require_once __DIR__ . '/_layout.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newCfg = $cfg;
    $newCfg['rec_ids']         = trim($_POST['rec_ids'] ?? '');
    $newCfg['hot_ids']         = trim($_POST['hot_ids'] ?? '');
    $newCfg['hot_num']         = max(1, min(100, (int)($_POST['hot_num'] ?? 10)));
    $newCfg['home_sort_ids']   = trim($_POST['home_sort_ids'] ?? '');
    $newCfg['home_sort_num']   = max(1, min(30, (int)($_POST['home_sort_num'] ?? 6)));
    $newCfg['home_new_num']    = max(5, min(100, (int)($_POST['home_new_num'] ?? 30)));
    $newCfg['sort_page_num']   = max(5, min(100, (int)($_POST['sort_page_num'] ?? 30)));
    $newCfg['home_in_num']     = max(5, min(100, (int)($_POST['home_in_num'] ?? 30)));
    $newCfg['sort_in_num']     = max(5, min(100, (int)($_POST['sort_in_num'] ?? 20)));
    $newCfg['list_num']        = max(5, min(100, (int)($_POST['list_num'] ?? 36)));
    $newCfg['chap_page_num']   = max(0, (int)($_POST['chap_page_num'] ?? 90));
    $newCfg['read_page_mode']  = (string)($_POST['read_page_mode'] ?? '1');
    $newCfg['tts_on'] = (string)($_POST['tts_on'] ?? '1');
    $newCfg['read_page_words'] = max(200, (int)($_POST['read_page_words'] ?? 1500));

    if (save_site_config($newCfg)) {
        $cfg = $newCfg;
        array_map('unlink', glob(__DIR__ . '/../runtime/cache/*.php') ?: []);
        $msg = "首页推荐、榜单条数与分页配置已保存并立即生效！";
    } else {
        $msg = "保存失败，请检查 config.php 写入权限！";
    }
}

$homeSortVal = array_key_exists('home_sort_ids', $cfg) ? $cfg['home_sort_ids'] : '1,2,3,4,6,5';
$mode = (string)($cfg['read_page_mode'] ?? '1');

render_admin_header('home_rec', '首页/推荐控制 - 后台管理');
?>
<?php if ($msg): ?><div class="alert"><?= h($msg) ?></div><?php endif; ?>

<div class="panel">
    <div class="panel-title"><span>🎯 首页推荐、榜单数量与分页控制</span></div>
    <form method="post">
        <table class="cfg-table">
            <tr><th>封推 ID</th><td><input type="text" name="rec_ids" class="cfg-inline" value="<?= h($cfg['rec_ids'] ?? '2,7,72,533,5,190') ?>"> <span class="cfg-tip">首页左上角 6 本图文推荐书号（英文逗号隔开）</span></td></tr>
            <tr><th>人气榜 ID</th><td><input type="text" name="hot_ids" class="cfg-inline" value="<?= h($cfg['hot_ids'] ?? '') ?>"> <span class="cfg-tip">英文逗号隔开，留空自动按点击排行</span></td></tr>
            <tr><th>人气榜条数</th><td><input type="number" name="hot_num" class="cfg-inline" value="<?= h($cfg['hot_num'] ?? '10') ?>"> <span class="cfg-tip">默认显示 10 条</span></td></tr>
            <tr><th>首页分类ID</th><td><input type="text" name="home_sort_ids" class="cfg-inline" value="<?= h($homeSortVal) ?>"> <span class="cfg-tip">首页中间展示的分类ID及顺序（1玄幻 2武侠 3都市 4历史 5游戏 6科幻 7女生 8其他，留空则隐藏）</span></td></tr>
            <tr><th>每分类展示数</th><td><input type="number" name="home_sort_num" class="cfg-inline" value="<?= h($cfg['home_sort_num'] ?? '6') ?>"> <span class="cfg-tip">首页每个分类推荐块显示几本小说（默认 6）</span></td></tr>
            <tr><th>首页最近更新</th><td><input type="number" name="home_new_num" class="cfg-inline" value="<?= h($cfg['home_new_num'] ?? '30') ?>"> <span class="cfg-tip">首页底部“最近更新小说”显示条数（默认 30）</span></td></tr>
            <tr><th>分类每页书数</th><td><input type="number" name="sort_page_num" class="cfg-inline" value="<?= h($cfg['sort_page_num'] ?? '30') ?>"> <span class="cfg-tip">分类频道页每页显示小说数量（默认 30）</span></td></tr>
            <tr><th>首页最新入库</th><td><input type="number" name="home_in_num" class="cfg-inline" value="<?= h($cfg['home_in_num'] ?? '30') ?>"> <span class="cfg-tip">首页底部右侧“最新入库小说”显示条数（默认 30）</span></td></tr>
            <tr><th>分类最新入库</th><td><input type="number" name="sort_in_num" class="cfg-inline" value="<?= h($cfg['sort_in_num'] ?? '30') ?>"> <span class="cfg-tip">分类频道页右侧“最新入库”显示条数（默认 20）</span></td></tr>
            <tr><th>列表数量</th><td><input type="number" name="list_num" class="cfg-inline" value="<?= h($cfg['list_num'] ?? '36') ?>"> <span class="cfg-tip">控制全站搜索结果列表及默认列表的最大显示条数（默认 36）</span></td></tr>
            <tr><th>目录每页章数</th><td><input type="number" name="chap_page_num" class="cfg-inline" value="<?= h($cfg['chap_page_num'] ?? '90') ?>"> <span class="cfg-tip">目录页每页显示章节数，填 0 为全部显示</span></td></tr>
            <tr><th>阅读页听书功能</th><td><select name="tts_on" class="cfg-inline"><option value="1" <?= ($cfg['tts_on'] ?? '1') === '1' ? 'selected' : '' ?>>开启（阅读页显示🎧听书按钮）</option><option value="0" <?= ($cfg['tts_on'] ?? '1') === '0' ? 'selected' : '' ?>>关闭（隐藏听书功能）</option></select></td></tr>
            <tr><th>阅读分页模式</th><td>
                <select name="read_page_mode" class="cfg-inline">
                    <option value="1" <?= $mode === '1' ? 'selected' : '' ?>>模式1：按章节总字数平均分二分之一（1/2 + 2/2）</option>
                    <option value="2" <?= $mode === '2' ? 'selected' : '' ?>>模式2：按下方“每页固定字数”切分多页</option>
                    <option value="0" <?= $mode === '0' ? 'selected' : '' ?>>关闭分页（整章单页显示）</option>
                </select>
            </td></tr>
            <tr><th>每页固定字数</th><td><input type="number" name="read_page_words" class="cfg-inline" value="<?= h($cfg['read_page_words'] ?? '1500') ?>"> <span class="cfg-tip">仅在上方选“模式2”时生效（例如填 1500）</span></td></tr>
        </table>
        <button type="submit" class="btn">💾 保存设置</button>
    </form>
</div>
<?php render_admin_footer(); ?>

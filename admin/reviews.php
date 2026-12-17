<?php
require_once __DIR__ . '/_layout.php';

$msg = '';
if (isset($_GET['toggle_on'])) {
    $newCfg = $cfg;
    $newCfg['review_on'] = $_GET['toggle_on'] === '1' ? '1' : '0';
    if (function_exists('save_site_config') && save_site_config($newCfg)) {
        $cfg = $newCfg;
        array_map('unlink', glob(__DIR__ . '/../runtime/cache/*.php') ?: []);
        $msg = $cfg['review_on'] === '1' ? '已开启全站书评功能！' : '已关闭全站书评功能（前台书评区已隐藏）！';
    } else {
        $msg = '保存失败，请检查 config.php 写入权限！';
    }
}

$id = (int)($_GET['del'] ?? 0);
if ($id > 0) {
    $pdo->prepare("DELETE FROM jieqi_article_review WHERE id = ?")->execute([$id]);
    $msg = '该条书评已删除！';
}

$rvOn = ($cfg['review_on'] ?? '1') === '1';
$list = $pdo->query("SELECT * FROM jieqi_article_review ORDER BY id DESC LIMIT 100")->fetchAll();
render_admin_header('reviews', '书评管理 - 后台管理');
?>
<?php if ($msg): ?><div class="alert"><?= h($msg) ?></div><?php endif; ?>
<div class="panel">
    <div class="panel-title">
        <span>💬 小说书评管理（最新 100 条）</span>
        <?php if ($rvOn): ?>
            <a href="/admin/reviews.php?toggle_on=0" class="btn btn-sm btn-danger" onclick="return confirm('确定关闭全站书评功能吗？')">🔴 当前已开启（点击关闭）</a>
        <?php else: ?>
            <a href="/admin/reviews.php?toggle_on=1" class="btn btn-sm">🟢 当前已关闭（点击开启）</a>
        <?php endif; ?>
    </div>
    <?php if (empty($list)): ?><p style="color:#94a3b8;padding:20px;">暂无读者书评</p><?php else: ?>
    <table>
        <thead><tr><th style="width:160px;">所属小说</th><th style="width:120px;">书友昵称</th><th>书评内容</th><th style="width:110px;">时间</th><th style="width:80px;">操作</th></tr></thead>
        <tbody>
            <?php foreach ($list as $r): ?>
            <tr>
                <td><a href="<?= h(build_book_url((int)$r['articleid'])) ?>" target="_blank" style="color:#0d9488;font-weight:bold;"><?= h($r['articlename']) ?></a></td>
                <td><?= h($r['username']) ?></td>
                <td style="line-height:1.5;"><?= h($r['content']) ?></td>
                <td style="color:#94a3b8;font-size:12px;"><?= date('m-d H:i', (int)$r['addtime']) ?></td>
                <td><a href="/admin/reviews.php?del=<?= (int)$r['id'] ?>" onclick="return confirm('确定删除该条书评？')" class="btn btn-sm btn-danger">删除</a></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
<?php render_admin_footer(); ?>

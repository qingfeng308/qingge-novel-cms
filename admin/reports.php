<?php
require_once __DIR__ . '/_layout.php';
$act = $_GET['act'] ?? ''; $id = (int)($_GET['id'] ?? 0); $msg = '';
if ($act === 'done' && $id > 0) { $pdo->prepare("UPDATE jieqi_article_report SET status = 1 WHERE id = ?")->execute([$id]); $msg = '已标记修复！'; }
if ($act === 'del' && $id > 0) { $pdo->prepare("DELETE FROM jieqi_article_report WHERE id = ?")->execute([$id]); $msg = '已删除！'; }
$list = $pdo->query("SELECT * FROM jieqi_article_report ORDER BY status ASC, id DESC LIMIT 100")->fetchAll();
render_admin_header('reports', '章节报错管理');
?>
<?php if ($msg): ?><div class="alert"><?= h($msg) ?></div><?php endif; ?>
<div class="panel">
    <div class="panel-title"><span>⚠️ 读者章节错误报告</span></div>
    <?php if (empty($list)): ?><p style="color:#94a3b8;padding:20px;">暂无报错记录</p><?php else: ?>
    <table>
        <thead><tr><th>小说与章节</th><th>错误类型</th><th>补充说明</th><th>时间</th><th>操作</th></tr></thead>
        <tbody>
            <?php foreach ($list as $r): ?>
            <tr>
                <td><b><?= h($r['articlename']) ?></b><br><a href="<?= h(build_read_url((int)$r['articleid'], (int)$r['chapterid'])) ?>" target="_blank" style="color:#0d9488;"><?= h($r['chaptername']) ?></a></td>
                <td style="color:#dc2626;font-weight:bold;"><?= h($r['reason']) ?></td>
                <td><?= h($r['remark'] ?: '-') ?></td>
                <td><?= date('m-d H:i', (int)$r['addtime']) ?></td>
                <td>
                    <a href="/admin/edit_chap.php?aid=<?= (int)$r['articleid'] ?>&cid=<?= (int)$r['chapterid'] ?>" class="btn btn-sm btn-blue">编辑正文</a>
                    <?php if ((int)$r['status'] === 0): ?><a href="/admin/reports.php?act=done&id=<?= (int)$r['id'] ?>" class="btn btn-sm">已修复</a><?php endif; ?>
                    <a href="/admin/reports.php?act=del&id=<?= (int)$r['id'] ?>" class="btn btn-sm btn-danger">删除</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
<?php render_admin_footer(); ?>

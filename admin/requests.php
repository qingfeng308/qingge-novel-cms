<?php
require_once __DIR__ . '/_layout.php';
$pdo->exec("CREATE TABLE IF NOT EXISTS jieqi_article_request (id INT AUTO_INCREMENT PRIMARY KEY, articlename VARCHAR(100) DEFAULT '', author VARCHAR(60) DEFAULT '', remark VARCHAR(255) DEFAULT '', ip VARCHAR(45) DEFAULT '', status TINYINT DEFAULT 0, addtime INT DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
if (isset($_GET['done'])) { $pdo->prepare("UPDATE jieqi_article_request SET status = 1 WHERE id = ?")->execute([(int)$_GET['done']]); }
if (isset($_GET['del']))  { $pdo->prepare("DELETE FROM jieqi_article_request WHERE id = ?")->execute([(int)$_GET['del']]); }
$rows = $pdo->query("SELECT * FROM jieqi_article_request ORDER BY status ASC, id DESC LIMIT 100")->fetchAll();
render_admin_header('requests', '读者求书管理 - 后台管理');
?>
<div class="panel">
    <div class="panel-title"><span>🙋 读者求书留言管理</span></div>
    <table class="data-table">
        <tr><th>ID</th><th>求书书名</th><th>作者</th><th>备注</th><th>状态</th><th>提交时间</th><th>操作</th></tr>
        <?php foreach ($rows as $r): ?>
        <tr>
            <td><?= (int)$r['id'] ?></td><td><b><?= h($r['articlename']) ?></b></td><td><?= h($r['author']) ?></td><td><?= h($r['remark']) ?></td>
            <td><?= $r['status'] ? '<span style="color:#10b981;">✓ 已上架</span>' : '<span style="color:#f59e0b;">待采集</span>' ?></td>
            <td><?= date('Y-m-d H:i', (int)$r['addtime']) ?></td>
            <td><?php if (!$r['status']): ?><a href="?done=<?= (int)$r['id'] ?>" class="btn btn-sm">标记已上架</a> <?php endif; ?><a href="?del=<?= (int)$r['id'] ?>" onclick="return confirm('确定删除？')" class="btn btn-sm btn-red">删除</a></td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>
<?php render_admin_footer(); ?>

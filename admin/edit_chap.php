<?php
require_once __DIR__ . '/_layout.php';

$aid = (int)($_REQUEST['aid'] ?? 0);
$cid = (int)($_REQUEST['cid'] ?? $_REQUEST['chapid'] ?? $_REQUEST['id'] ?? 0);
$act = $_REQUEST['act'] ?? '';

$st = $pdo->prepare("SELECT articleid, articlename FROM jieqi_article_article WHERE articleid = ? LIMIT 1");
$st->execute([$aid]);
$book = $st->fetch();
if (!$book) die("小说不存在");

$sub = floor($aid / 1000);
$txtDir = rtrim(LOCAL_TXT_DIR, '/') . "/{$sub}/{$aid}";

if ($act === 'del' && $cid > 0) {
    $pdo->prepare("DELETE FROM jieqi_article_chapter WHERE chapterid = ? AND articleid = ?")->execute([$cid, $aid]);
    @unlink("{$txtDir}/{$cid}.txt");
    header("Location: /admin/edit_chap.php?aid={$aid}");
    exit;
}

$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cname = trim($_POST['chaptername'] ?? '');
    $corder = (int)($_POST['chapterorder'] ?? 1);
    $ctxt = str_replace("\r\n", "\n", trim($_POST['content'] ?? ''));
    if ($cname !== '') {
        if ($cid > 0) {
            $pdo->prepare("UPDATE jieqi_article_chapter SET chaptername = ?, chapterorder = ? WHERE chapterid = ?")->execute([$cname, $corder, $cid]);
            $notice = '章节标题与正文TXT已保存生效！';
        } else {
            $ins = $pdo->prepare("INSERT INTO jieqi_article_chapter (articleid, articlename, chaptername, chapterorder, chaptertype, size, postdate, lastupdate) VALUES (?, ?, ?, ?, 0, ?, ?, ?)");
            $now = time();
            $ins->execute([$aid, $book['articlename'], $cname, $corder, mb_strlen($ctxt, 'UTF-8'), $now, $now]);
            $cid = (int)$pdo->lastInsertId();
            $pdo->prepare("UPDATE jieqi_article_article SET lastchapterid = ?, lastchapter = ?, lastupdate = ?, chapters = chapters + 1 WHERE articleid = ?")->execute([$cid, $cname, $now, $aid]);
            $notice = '新章节发布成功！';
        }
        if (!is_dir($txtDir)) @mkdir($txtDir, 0755, true);
        @file_put_contents("{$txtDir}/{$cid}.txt", $ctxt);
    }
}

render_admin_header('books', '章节管理 - ' . $book['articlename']);
?>
<?php if ($notice): ?><div class="alert"><?= h($notice) ?></div><?php endif; ?>

<?php if ($cid === 0 && $act !== 'add'):
    $orderDir = ($_GET['order'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
    $sqlOrder = $orderDir === 'desc' ? 'DESC' : 'ASC';
    $perPage  = 90;
    $totSt = $pdo->prepare("SELECT COUNT(*) FROM jieqi_article_chapter WHERE articleid = ? AND (chaptertype = 0 OR chaptertype IS NULL)");
    $totSt->execute([$aid]);
    $total = (int)$totSt->fetchColumn();
    $totalPages = max(1, (int)ceil($total / $perPage));
    $page = max(1, min($totalPages, (int)($_GET['page'] ?? 1)));
    $offset = ($page - 1) * $perPage;
    $cst = $pdo->prepare("SELECT chapterid, chaptername, chapterorder FROM jieqi_article_chapter WHERE articleid = ? AND (chaptertype = 0 OR chaptertype IS NULL) ORDER BY chapterorder {$sqlOrder}, chapterid {$sqlOrder} LIMIT {$offset}, {$perPage}");
    $cst->execute([$aid]);
    $list = $cst->fetchAll();
?>
<style>
.adm-chap-grid { display: grid; grid-template-columns: 1fr; gap: 8px; }
@media (min-width: 768px) { .adm-chap-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (min-width: 1024px) { .adm-chap-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
.adm-chap-cell { display: flex; align-items: center; justify-content: space-between; padding: 8px 12px; border: 1px solid #e2e8f0; border-radius: 6px; background: #f8fafc; transition: all .15s; gap: 8px; }
.adm-chap-cell:hover { border-color: #0d9488; background: #f0fdfa; }
.adm-chap-link { flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 13px; color: #1e293b; font-weight: 500; }
.adm-chap-link:hover { color: #0d9488; }
.adm-chap-del { color: #94a3b8; font-size: 12px; padding: 2px 6px; border-radius: 4px; flex-shrink: 0; }
.adm-chap-del:hover { background: #fee2e2; color: #dc2626; }
</style>
<div class="panel">
    <div class="panel-title">
        <span>📖 《<?= h($book['articlename']) ?>》章节目录管理（共 <?= $total ?> 章，点击章节即编辑）</span>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="/admin/edit_chap.php?aid=<?= $aid ?>&order=<?= $orderDir === 'asc' ? 'desc' : 'asc' ?>&page=1" class="btn btn-sm" style="background:#0f766e;"><?= $orderDir === 'asc' ? '⇅ 切换倒序' : '⇅ 切换正序' ?></a>
            <a href="/admin/edit_chap.php?aid=<?= $aid ?>&act=add" class="btn btn-sm btn-blue">+ 发布新章节</a>
            <a href="/admin/index.php?tab=books" class="btn btn-sm" style="background:#64748b;">← 返回小说列表</a>
        </div>
    </div>
    <div class="adm-chap-grid">
        <?php foreach ($list as $c): ?>
        <div class="adm-chap-cell">
            <a class="adm-chap-link" href="/admin/edit_chap.php?aid=<?= $aid ?>&cid=<?= (int)$c['chapterid'] ?>" title="点击编辑：<?= h($c['chaptername']) ?>">
                <span style="color:#94a3b8;font-size:12px;">#<?= (int)$c['chapterorder'] ?></span> <?= h($c['chaptername']) ?>
            </a>
            <a class="adm-chap-del" href="/admin/edit_chap.php?aid=<?= $aid ?>&cid=<?= (int)$c['chapterid'] ?>&act=del" onclick="return confirm('确定删除《<?= h($c['chaptername']) ?>》？')" title="删除该章">✕</a>
        </div>
        <?php endforeach; ?>
    </div>
    <?php if ($totalPages > 1): ?>
    <div style="display:flex;gap:10px;justify-content:center;align-items:center;margin-top:18px;padding-top:14px;border-top:1px dashed #e2e8f0;">
        <?php if ($page > 1): ?><a class="btn btn-sm" href="/admin/edit_chap.php?aid=<?= $aid ?>&order=<?= $orderDir ?>&page=<?= $page - 1 ?>">← 上一页</a><?php endif; ?>
        <select onchange="location.href='/admin/edit_chap.php?aid=<?= $aid ?>&order=<?= $orderDir ?>&page='+this.value" style="height:30px;padding:0 10px;border:1px solid #0d9488;border-radius:5px;color:#0f766e;font-weight:600;font-size:13px;">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <option value="<?= $i ?>" <?= $i === $page ? 'selected' : '' ?>>第 <?= $i ?> 页（<?= ($i-1)*$perPage+1 ?>-<?= min($total, $i*$perPage) ?>章）</option>
            <?php endfor; ?>
        </select>
        <?php if ($page < $totalPages): ?><a class="btn btn-sm" href="/admin/edit_chap.php?aid=<?= $aid ?>&order=<?= $orderDir ?>&page=<?= $page + 1 ?>">下一页 →</a><?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php else:
    $chap = ['chaptername' => '', 'chapterorder' => 1];
    $content = '';
    if ($cid > 0) {
        $cst = $pdo->prepare("SELECT * FROM jieqi_article_chapter WHERE chapterid = ? AND articleid = ? LIMIT 1");
        $cst->execute([$cid, $aid]);
        if ($row = $cst->fetch()) $chap = $row;
        $f = "{$txtDir}/{$cid}.txt";
        if (@is_file($f)) {
            $content = (string)file_get_contents($f);
            if ($content !== '' && !mb_check_encoding($content, 'UTF-8')) $content = mb_convert_encoding($content, 'UTF-8', 'GBK');
        }
    } else {
        $maxOrd = (int)$pdo->query("SELECT MAX(chapterorder) FROM jieqi_article_chapter WHERE articleid = {$aid}")->fetchColumn();
        $chap['chapterorder'] = $maxOrd + 1;
    }
?>
<div class="panel">
    <div class="panel-title">
        <span>📝 <?= $cid > 0 ? "编辑章节 (ID:{$cid})" : "发布新章节" ?> - 《<?= h($book['articlename']) ?>》</span>
        <a href="/admin/edit_chap.php?aid=<?= $aid ?>" class="btn btn-sm" style="background:#64748b;">← 返回章节目录</a>
    </div>
    <form method="post">
        <input type="hidden" name="cid" value="<?= $cid ?>">
        <table class="cfg-table">
            <tr><th>章节标题</th><td><input type="text" name="chaptername" class="cfg-inline" style="width:460px;" value="<?= h($chap['chaptername']) ?>" required></td></tr>
            <tr><th>章节排序</th><td><input type="number" name="chapterorder" class="cfg-inline" style="width:140px;" value="<?= (int)$chap['chapterorder'] ?>"> <span class="cfg-tip">数字越小越靠前</span></td></tr>
            <tr><th>章节正文</th><td><textarea name="content" rows="18" style="width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:6px;font-size:14px;line-height:1.75;"><?= h($content) ?></textarea></td></tr>
        </table>
        <button type="submit" class="btn">💾 保存章节正文</button>
    </form>
</div>
<?php endif; ?>
<?php render_admin_footer(); ?>

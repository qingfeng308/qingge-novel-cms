<?php
require_once __DIR__ . '/_layout.php';

$aid = (int)($_GET['aid'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM jieqi_article_article WHERE articleid = ? LIMIT 1");
$stmt->execute([$aid]);
$book = $stmt->fetch();
if (!$book) die("小说不存在");

$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name   = trim($_POST['articlename'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $sortid = (int)($_POST['sortid'] ?? 1);
    $full   = (int)($_POST['fullflag'] ?? 0);
    $intro  = trim($_POST['intro'] ?? '');
    if ($name !== '') {
        $up = $pdo->prepare("UPDATE jieqi_article_article SET articlename = ?, author = ?, sortid = ?, fullflag = ?, intro = ? WHERE articleid = ?");
        $up->execute([$name, $author, $sortid, $full, $intro, $aid]);
        $notice = '小说资料已保存！';
    }
    if (!empty($_FILES['cover']['tmp_name']) && is_uploaded_file($_FILES['cover']['tmp_name'])) {
        $sub = floor($aid / 1000);
        $imgBase = (strpos(SITE_CFG['img_url'] ?? '', '/') === 0) ? rtrim(SITE_CFG['img_url'], '/') : LOCAL_IMG_DIR;
        $dir = "{$imgBase}/{$sub}/{$aid}";
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        if (@move_uploaded_file($_FILES['cover']['tmp_name'], "{$dir}/{$aid}s.jpg")) {
            $notice = '小说资料及新封面已保存生效！';
        }
    }
    $stmt->execute([$aid]);
    $book = $stmt->fetch();
}

render_admin_header('books', '编辑小说与封面 - ' . $book['articlename']);
?>
<?php if ($notice): ?><div class="alert"><?= h($notice) ?></div><?php endif; ?>

<div class="panel">
    <div class="panel-title">
        <span>✏️ 编辑小说资料与封面（书号：<?= $aid ?>）</span>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="/admin/edit_chap.php?aid=<?= $aid ?>" class="btn btn-sm" style="background:#0f766e;">📖 管理章节</a>
            <a href="<?= h(build_book_url($aid)) ?>" target="_blank" class="btn btn-sm btn-blue">前台查看</a>
            <a href="/admin/index.php?tab=books" class="btn btn-sm" style="background:#64748b;">← 返回列表</a>
        </div>
    </div>
    <form method="post" enctype="multipart/form-data">
        <table class="cfg-table">
            <tr><th>当前封面</th><td><img src="<?= h(get_cover_url($aid)) ?>?t=<?= time() ?>" style="width:76px;height:102px;object-fit:cover;border-radius:6px;border:1px solid #e2e8f0;"></td></tr>
            <tr><th>上传新封面</th><td><input type="file" name="cover" accept="image/jpeg,image/png,image/webp"> <span class="cfg-tip">支持 JPG/PNG/WEBP 格式，自动覆盖更新</span></td></tr>
            <tr><th>小说书名</th><td><input type="text" name="articlename" class="cfg-inline" value="<?= h($book['articlename']) ?>" required></td></tr>
            <tr><th>作者笔名</th><td><input type="text" name="author" class="cfg-inline" value="<?= h($book['author']) ?>"></td></tr>
            <tr><th>所属分类</th><td>
                <select name="sortid" class="cfg-inline">
                    <?php foreach (SORT_MAP as $sid => $sname): ?>
                        <option value="<?= $sid ?>" <?= (int)$book['sortid'] === $sid ? 'selected' : '' ?>><?= h($sname) ?></option>
                    <?php endforeach; ?>
                </select>
            </td></tr>
            <tr><th>连载状态</th><td>
                <select name="fullflag" class="cfg-inline">
                    <option value="0" <?= (int)$book['fullflag'] === 0 ? 'selected' : '' ?>>连载中</option>
                    <option value="1" <?= (int)$book['fullflag'] === 1 ? 'selected' : '' ?>>已完结</option>
                </select>
            </td></tr>
            <tr><th>作品简介</th><td><textarea name="intro" rows="6" style="width:100%;max-width:650px;padding:10px;border:1px solid #cbd5e1;border-radius:6px;line-height:1.6;"><?= h($book['intro']) ?></textarea></td></tr>
        </table>
        <button type="submit" class="btn">💾 保存小说与封面</button>
    </form>
</div>
<?php render_admin_footer(); ?>
